<?php
/**
 * Write languages/blockstudio-theme.pot, the template translators start from.
 *
 *     composer pot            # write it
 *     php scripts/pot.php --check   # fail when the committed file is stale (CI)
 *
 * WP-CLI's `wp i18n make-pot` finds the strings in PHP (the blocks, inc/),
 * theme.json, block.json and the style.css header. It does not know
 * Blockstudio's bs-patterns/, so their titles and descriptions are added
 * here with the contexts inc/setup.php translates them with (`Pattern
 * title`, `Pattern description`), the same ones core uses for patterns/.
 *
 * The creation date, the year, the WP-CLI version and the theme version are
 * left out, so the file only changes when a string does. `--check` compares
 * the strings themselves (context, text, plural), not the file's bytes:
 * WP-CLI versions order references and comments differently, and a check
 * that failed on the tool's version rather than a string would be noise. Needs `wp` (WP-CLI) on the PATH; no WordPress install.
 *
 * @package blockstudio-theme
 */

// A command-line tool. On a host that deploys the repository, this file is
// reachable over the web too; it must do nothing there.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$root   = dirname( __DIR__ );
$domain = 'blockstudio-theme';
$target = "$root/languages/$domain.pot";
$check  = in_array( '--check', $argv, true );

/**
 * A PO string literal.
 *
 * @param string $text Text.
 */
function starter_po_quote( string $text ): string {
	return '"' . addcslashes( $text, "\\\"\n\t" ) . '"';
}

/**
 * The strings in a .pot, as sorted "context | text | plural" lines.
 *
 * @param string $pot File contents.
 * @return list<string>
 */
function starter_pot_strings( string $pot ): array {
	$strings = [];

	foreach ( preg_split( '/\n\s*\n/', $pot ) ?: [] as $entry ) {
		$fields = [];
		$key    = null;
		foreach ( explode( "\n", $entry ) as $line ) {
			if ( preg_match( '/^(msgctxt|msgid|msgid_plural) "(.*)"$/', $line, $m ) ) {
				$key            = $m[1];
				$fields[ $key ] = $m[2];
			} elseif ( null !== $key && preg_match( '/^"(.*)"$/', $line, $m ) ) {
				$fields[ $key ] .= $m[1];
			} else {
				$key = null;
			}
		}
		if ( '' !== ( $fields['msgid'] ?? '' ) ) {
			$strings[] = ( $fields['msgctxt'] ?? '' ) . ' | ' . $fields['msgid'] . ' | ' . ( $fields['msgid_plural'] ?? '' );
		}
	}

	sort( $strings );
	return array_values( array_unique( $strings ) );
}

$extra = "msgid \"\"\nmsgstr \"\"\n\"Content-Type: text/plain; charset=UTF-8\\n\"\n\n";
foreach ( glob( "$root/bs-patterns/*/pattern.json" ) ?: [] as $file ) {
	$pattern = json_decode( (string) file_get_contents( $file ), true );
	$rel     = substr( $file, strlen( $root ) + 1 );

	foreach ( [ 'title' => 'Pattern title', 'description' => 'Pattern description' ] as $key => $context ) {
		$text = is_array( $pattern ) && is_string( $pattern[ $key ] ?? null ) ? trim( $pattern[ $key ] ) : '';
		if ( '' !== $text ) {
			$extra .= "#: $rel\nmsgctxt " . starter_po_quote( $context ) . "\nmsgid " . starter_po_quote( $text ) . "\nmsgstr \"\"\n\n";
		}
	}
}

$tmp        = sys_get_temp_dir() . '/starter-pot-' . getmypid();
$extra_file = "$tmp-patterns.pot";
$out        = $check ? "$tmp-check.pot" : $target;
file_put_contents( $extra_file, $extra );

// No version in Project-Id-Version: a version bump alone must not make the file stale.
$name    = preg_match( '/^\s*\*\s*Theme Name:\s*(.+)$/m', (string) file_get_contents( "$root/style.css" ), $m ) ? trim( $m[1] ) : $domain;
$headers = json_encode(
	[
		'Project-Id-Version'   => $name,
		'Report-Msgid-Bugs-To' => 'https://github.com/webmultipliers/blockstudio-theme/issues',
	]
);
$command = implode(
	' ',
	[
		'wp i18n make-pot',
		escapeshellarg( $root ),
		escapeshellarg( $out ),
		'--domain=' . escapeshellarg( $domain ),
		'--exclude=vendor,node_modules,tests,test-results,docs,scripts,languages',
		'--merge=' . escapeshellarg( $extra_file ),
		'--headers=' . escapeshellarg( (string) $headers ),
		function_exists( 'posix_getuid' ) && 0 === posix_getuid() ? '--allow-root' : '',
	]
);

passthru( $command, $status );
unlink( $extra_file );
if ( 0 !== $status ) {
	fwrite( STDERR, "wp i18n make-pot failed. Is WP-CLI installed (https://wp-cli.org)?\n" );
	exit( 1 );
}

// Without the date, the year and the WP-CLI version, the file changes only
// when a string does, on any machine.
$pot = (string) preg_replace(
	[ '/^"POT-Creation-Date: [^"]*"\n/m', '/^"X-Generator: [^"]*"\n/m', '/^# Copyright \(C\) \d{4} /m' ],
	[ '', '', '# Copyright (C) ' ],
	(string) file_get_contents( $out )
);

if ( ! $check ) {
	file_put_contents( $out, $pot );
	echo "Wrote languages/$domain.pot.\n";
	exit( 0 );
}

unlink( $out );
$committed = starter_pot_strings( (string) @file_get_contents( $target ) );
$current   = starter_pot_strings( $pot );
if ( $committed !== $current ) {
	$lines = array_merge(
		array_map( fn( $s ) => "  missing: $s", array_diff( $current, $committed ) ),
		array_map( fn( $s ) => "  no longer used: $s", array_diff( $committed, $current ) )
	);
	fwrite( STDERR, "languages/$domain.pot is out of date: run `composer pot` and commit it.\n" . implode( "\n", $lines ) . "\n" );
	exit( 1 );
}

echo "languages/$domain.pot is current.\n";
