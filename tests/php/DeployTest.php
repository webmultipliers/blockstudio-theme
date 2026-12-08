<?php
/**
 * Scripts/post-deploy.sh against a stand-in for WP-CLI: a result it cannot
 * read is a failure with the stage named, never "done".
 *
 * @package blockstudio-theme
 */

namespace Starter\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DeployTest extends TestCase {

	private string $dir = '';

	protected function setUp(): void {
		$this->dir = sys_get_temp_dir() . '/theme-deploy-' . bin2hex( random_bytes( 6 ) );
		mkdir( $this->dir );
		// A stand-in `wp`: answers each command from the environment and logs it.
		// Written for the bash 3.2 that macOS ships as well as a current one: no
		// braces inside a ${VAR:-default}, which the two read differently.
		file_put_contents(
			$this->dir . '/wp',
			<<<'SH'
			#!/usr/bin/env bash
			echo "$*" >> "$WP_LOG"
			case "$*" in
				"bs pages sync"*) printf '%s' "$SYNC_REPORT"; exit "${SYNC_EXIT:-0}" ;;
				"eval echo class_exists"*) [ "${PRERENDER:-off}" = "fail" ] && exit 1; printf '%s' "${PRERENDER:-off}" ;;
				"eval echo wp_specialchars_decode"*) printf '%s' "Installer's title" ;;
				"bs prerender warm"*) if [ -n "${WARM_REPORT:-}" ]; then printf '%s' "$WARM_REPORT"; else printf '%s' '{"warmed":0}'; fi ;;
			esac
			SH
		);
		chmod( $this->dir . '/wp', 0755 );
	}

	protected function tearDown(): void {
		array_map( 'unlink', glob( $this->dir . '/*' ) ?: [] );
		rmdir( $this->dir );
	}

	/**
	 * @param array<string, string> $env Answers for the stand-in.
	 * @return array{int, string, string}
	 */
	private function deploy( array $env ): array {
		$env    += [
			'WP_CLI' => $this->dir . '/wp',
			'WP_LOG' => $this->dir . '/log',
			'PATH'   => (string) getenv( 'PATH' ),
		];
		$process = proc_open( [ 'bash', STARTER_PATH . '/scripts/post-deploy.sh' ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes, $this->dir, $env );
		self::assertIsResource( $process );
		$out = stream_get_contents( $pipes[1] ) . stream_get_contents( $pipes[2] );
		return [ proc_close( $process ), $out, (string) @file_get_contents( $this->dir . '/log' ) ];
	}

	public function test_a_report_of_no_changes_is_a_success(): void {
		[ $code, $out ] = $this->deploy( [ 'SYNC_REPORT' => '{"discovered":4,"created":0,"updated":0,"unchanged":4,"removed":0}' ] );
		$this->assertSame( 0, $code, $out );
		$this->assertStringContainsString( 'unchanged=4', $out );
		$this->assertStringContainsString( 'Post-deploy done', $out );
	}

	public function test_changed_pages_with_prerendering_on_are_purged_and_warmed(): void {
		[ $code, $out, $log ] = $this->deploy(
			[
				'SYNC_REPORT' => '{"discovered":4,"created":1,"updated":0,"unchanged":3,"removed":0}',
				'PRERENDER'   => 'on',
			]
		);
		$this->assertSame( 0, $code, $out );
		$this->assertStringContainsString( 'bs prerender purge', $log );
		$this->assertStringContainsString( 'bs prerender warm', $log );
	}

	/**
	 * @return array<string, array{array<string, string>, string}>
	 */
	public static function unreadable(): array {
		$ok = '{"discovered":4,"created":0,"updated":0,"unchanged":4,"removed":0}';
		return [
			'a sync report that is not JSON'    => [ [ 'SYNC_REPORT' => 'Success: synced.' ], 'reading the page sync\'s report' ],
			'a sync report without its counts'  => [ [ 'SYNC_REPORT' => '{"discovered":4}' ], 'reading the page sync\'s report' ],
			'a sync that fails'                 => [ [ 'SYNC_REPORT' => $ok, 'SYNC_EXIT' => '1' ], 'the page sync' ],
			'a prerender lookup that fails'     => [ [ 'SYNC_REPORT' => $ok, 'PRERENDER' => 'fail' ], 'reading whether prerendering is on' ],
			'a warm report without its count'   => [ [ 'SYNC_REPORT' => $ok, 'PRERENDER' => 'on', 'WARM_REPORT' => 'ok' ], 'reading the warm report' ],
		];
	}

	/**
	 * @param array<string, string> $env   Answers for the stand-in.
	 * @param string                $stage The stage the message names.
	 */
	#[DataProvider( 'unreadable' )]
	public function test_an_unknown_result_fails_and_names_the_stage( array $env, string $stage ): void {
		[ $code, $out ] = $this->deploy( $env );
		$this->assertNotSame( 0, $code, $out );
		$this->assertStringContainsString( "post-deploy failed at: $stage", $out );
		$this->assertStringNotContainsString( 'Post-deploy done', $out );
	}
}
