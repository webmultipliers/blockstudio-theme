<?php
/**
 * Tests for inc/tokens.php: how theme.json becomes the values everything else reads.
 *
 * Each test builds the smallest theme.json that shows one behaviour, so a
 * failure names the rule that broke. The last tests read the real theme.json.
 *
 * @package blockstudio-theme
 */

namespace Starter\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Starter\Tokens;

final class TokensTest extends TestCase {

	/**
	 * A theme.json with every kind of token, one or two of each.
	 *
	 * @return array<mixed>
	 */
	private static function theme(): array {
		return [
			'settings' => [
				'color'      => [
					'palette' => [
						[ 'slug' => 'base', 'name' => 'Base', 'color' => '#ffffff' ],
						[ 'slug' => 'contrast', 'name' => 'Contrast', 'color' => '#000000' ],
					],
				],
				'typography' => [
					'fontFamilies' => [
						[
							'slug'       => 'sans',
							'fontFamily' => 'Archivo, sans-serif',
							'fontFace'   => [
								[ 'src' => [ 'file:./assets/fonts/a.woff2' ] ],
								[ 'src' => 'file:./assets/fonts/a-italic.woff2', 'fontStyle' => 'italic' ],
								[ 'src' => [ 'https://example.com/remote.woff2' ] ],
							],
						],
					],
					'fontSizes'    => [
						[ 'slug' => 'small', 'name' => 'Small', 'size' => '0.875rem' ],
					],
				],
				'spacing'    => [
					'spacingSizes' => [
						[ 'slug' => 'm', 'size' => '1rem' ],
					],
				],
				'shadow'     => [
					'presets' => [
						[ 'slug' => 'soft', 'shadow' => '0 1px 2px #0002' ],
					],
				],
				'custom'     => [
					'radius'     => [ 'md' => '0.5rem' ],
					'breakpoint' => [
						'lg' => '64rem',
						'sm' => '40rem',
					],
					'dark'       => [
						'base'     => '#000000',
						'contrast' => '#ffffff',
					],
					'contrast'   => [
						[ 'contrast', 'base', 4.5 ],
					],
				],
			],
		];
	}

	public function test_setting_follows_a_path_and_gives_null_when_it_breaks(): void {
		$theme = self::theme();

		$this->assertSame( '0.5rem', Tokens\setting( $theme, 'custom', 'radius', 'md' ) );
		$this->assertNull( Tokens\setting( $theme, 'custom', 'nothing' ) );
		$this->assertNull( Tokens\setting( $theme, 'custom', 'radius', 'md', 'deeper' ) );
		$this->assertNull( Tokens\setting( [], 'color' ) );
	}

	public function test_presets_keep_order_and_drop_malformed_entries(): void {
		$theme = [
			'settings' => [
				'color' => [
					'palette' => [
						[ 'slug' => 'b', 'color' => '#222222' ],
						[ 'slug' => 'a', 'color' => '#111111' ],
						[ 'slug' => 'no-colour' ],
						[ 'color' => '#333333' ],
						'not an entry',
						[ 'slug' => 7, 'color' => '#444444' ],
					],
				],
			],
		];

		$this->assertSame(
			[
				'b' => '#222222',
				'a' => '#111111',
			],
			Tokens\palette( $theme )
		);
		$this->assertSame( [], Tokens\palette( [ 'settings' => [ 'color' => [ 'palette' => 'oops' ] ] ] ) );
	}

	public function test_each_kind_of_token_reads_its_own_list(): void {
		$theme = self::theme();

		$this->assertSame( [ 'base' => 'Base', 'contrast' => 'Contrast' ], Tokens\names( $theme, 'color', 'palette' ) );
		$this->assertSame( [ 'sans' => 'Archivo, sans-serif' ], Tokens\font_families( $theme ) );
		$this->assertSame( [ 'small' => '0.875rem' ], Tokens\font_sizes( $theme ) );
		$this->assertSame( [ 'm' => '1rem' ], Tokens\spacing( $theme ) );
		$this->assertSame( [ 'soft' => '0 1px 2px #0002' ], Tokens\shadows( $theme ) );
		$this->assertSame( [ 'md' => '0.5rem' ], Tokens\radii( $theme ) );
		$this->assertSame( [ 'base' => '#000000', 'contrast' => '#ffffff' ], Tokens\dark_palette( $theme ) );
	}

	public function test_map_keeps_only_strings(): void {
		$theme = [ 'settings' => [ 'custom' => [ 'radius' => [ 'md' => '1rem', 'bad' => [ 'x' ], 'num' => 4 ] ] ] ];

		$this->assertSame( [ 'md' => '1rem' ], Tokens\radii( $theme ) );
	}

	public function test_breakpoints_are_sorted_smallest_first(): void {
		$this->assertSame( [ 'sm' => '40rem', 'lg' => '64rem' ], Tokens\breakpoints( self::theme() ) );
	}

	public function test_a_light_only_site_has_no_dark_palette(): void {
		$theme = self::theme();
		unset( $theme['settings']['custom']['dark'] );

		$this->assertSame( [], Tokens\dark_palette( $theme ) );
	}

	public function test_font_files_are_the_local_faces_with_their_style(): void {
		$this->assertSame(
			[
				[ 'path' => 'assets/fonts/a.woff2', 'style' => 'normal' ],
				[ 'path' => 'assets/fonts/a-italic.woff2', 'style' => 'italic' ],
			],
			Tokens\font_files( self::theme() )
		);
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public static function slugs(): array {
		return [
			'already kebab'        => [ 'on-primary', 'on-primary' ],
			'letter then digit'    => [ 'x2', 'x-2' ],
			'digit then letter'    => [ '2xl', '2-xl' ],
			'camel case'           => [ 'onPrimary', 'on-primary' ],
			'underscores, spaces'  => [ 'big_text large', 'big-text-large' ],
			'single letter'        => [ 'm', 'm' ],
		];
	}

	#[DataProvider( 'slugs' )]
	public function test_kebab_matches_the_custom_property_wordpress_prints( string $slug, string $expected ): void {
		$this->assertSame( $expected, Tokens\kebab( $slug ) );
	}

	public function test_tailwind_theme_points_utilities_at_wordpress_properties(): void {
		$css = Tokens\tailwind_theme( self::theme() );

		$this->assertStringStartsWith( "@theme inline {\n", $css );
		foreach ( [ '--color-*: initial;', '--text-*: initial;', '--breakpoint-*: initial;', '--radius-*: initial;', '--shadow-*: initial;' ] as $reset ) {
			$this->assertStringContainsString( $reset, $css );
		}
		// Font families are added, not cleared, so font weights survive.
		$this->assertStringNotContainsString( '--font-*: initial;', $css );

		$this->assertStringContainsString( '--color-base: var(--wp--preset--color--base);', $css );
		$this->assertStringContainsString( '--font-sans: var(--wp--preset--font-family--sans);', $css );
		$this->assertStringContainsString( '--text-small: var(--wp--preset--font-size--small);', $css );
		$this->assertStringContainsString( '--spacing-m: var(--wp--preset--spacing--m);', $css );
		$this->assertStringContainsString( '--shadow-soft: var(--wp--preset--shadow--soft);', $css );
		$this->assertStringContainsString( '--radius-md: var(--wp--custom--radius--md);', $css );

		// Media queries cannot read custom properties, so breakpoints are literal, smallest first.
		$this->assertStringContainsString( '--breakpoint-sm: 40rem;', $css );
		$this->assertLessThan( strpos( $css, '--breakpoint-lg' ), strpos( $css, '--breakpoint-sm' ) );
	}

	public function test_scheme_needs_a_dark_palette_to_be_anything_but_light(): void {
		$theme = self::theme();
		$theme['settings']['custom']['scheme'] = 'dark';
		$this->assertSame( 'dark', Tokens\scheme( $theme ) );

		$theme['settings']['custom']['scheme'] = 'something';
		$this->assertSame( 'light-dark', Tokens\scheme( $theme ) );

		unset( $theme['settings']['custom']['dark'] );
		$theme['settings']['custom']['scheme'] = 'dark';
		$this->assertSame( 'light', Tokens\scheme( $theme ), 'Dark with no dark palette would be the light colours.' );
	}

	public function test_luminance_reads_hex_and_rejects_anything_else(): void {
		$this->assertEqualsWithDelta( 1.0, Tokens\luminance( '#ffffff' ), 1e-9 );
		$this->assertEqualsWithDelta( 0.0, Tokens\luminance( '#000' ), 1e-9 );
		$this->assertSame( Tokens\luminance( '#aabbcc' ), Tokens\luminance( ' #ABC ' ) );

		foreach ( [ 'red', '#ff', '#gggggg', 'var(--x)', '' ] as $value ) {
			$this->assertNull( Tokens\luminance( $value ), $value );
		}
	}

	public function test_contrast_is_the_wcag_ratio(): void {
		$this->assertEqualsWithDelta( 21.0, Tokens\contrast( '#000000', '#ffffff' ), 1e-9 );
		$this->assertEqualsWithDelta( 1.0, Tokens\contrast( '#777777', '#777777' ), 1e-9 );
		// Order does not matter.
		$this->assertSame( Tokens\contrast( '#123456', '#fedcba' ), Tokens\contrast( '#fedcba', '#123456' ) );
		// WCAG's own example: #777777 on white is about 4.48, just under AA.
		$this->assertEqualsWithDelta( 4.48, Tokens\contrast( '#777777', '#ffffff' ), 0.01 );
		// A darker grey exercises the curve below the sRGB knee: #595959 on white is 7:1, AAA.
		$this->assertEqualsWithDelta( 7.0, Tokens\contrast( '#595959', '#ffffff' ), 0.01 );
		$this->assertNull( Tokens\contrast( '#000000', 'white' ) );
	}

	public function test_contrast_report_checks_each_pair_in_both_schemes(): void {
		$theme = self::theme();
		// A dark scheme that only repoints `base`: `contrast` falls back to the light value.
		$theme['settings']['custom']['dark'] = [ 'base' => '#111111' ];

		$report = Tokens\contrast_report( $theme );

		$this->assertCount( 2, $report );
		$this->assertSame( [ 'light', 'dark' ], array_column( $report, 'scheme' ) );
		$this->assertTrue( $report[0]['ok'] );
		// Black text on #111111 fails.
		$this->assertFalse( $report[1]['ok'] );
		$this->assertSame( 4.5, $report[1]['min'] );
	}

	public function test_contrast_report_marks_unknown_colours_and_skips_malformed_pairs(): void {
		$theme = self::theme();
		unset( $theme['settings']['custom']['dark'] );
		$theme['settings']['custom']['contrast'] = [
			[ 'contrast', 'missing', 3 ],
			[ 'contrast', 'base' ],
			'not a pair',
			[ 'contrast', 'base', 'lots' ],
		];

		$report = Tokens\contrast_report( $theme );

		$this->assertCount( 1, $report );
		$this->assertNull( $report[0]['ratio'] );
		$this->assertFalse( $report[0]['ok'] );
	}

	public function test_read_gives_an_empty_array_for_a_missing_or_invalid_file(): void {
		$this->assertSame( [], Tokens\read( __DIR__ . '/no-such-file.json' ) );

		$invalid = tempnam( sys_get_temp_dir(), 'starter' );
		file_put_contents( $invalid, '{ not json' );
		$this->assertSame( [], Tokens\read( $invalid ) );
		unlink( $invalid );
	}

	public function test_the_real_theme_json_reads_and_matches_tailwind_css(): void {
		$theme = Tokens\theme_json();

		$this->assertNotSame( [], Tokens\palette( $theme ) );
		$this->assertNotSame( [], Tokens\font_files( $theme ) );
		foreach ( Tokens\font_files( $theme ) as $file ) {
			$this->assertFileExists( STARTER_PATH . '/' . $file['path'] );
		}
		$this->assertStringEqualsFile( STARTER_PATH . '/tailwind.css', Tokens\stylesheet( $theme ) );
	}
}
