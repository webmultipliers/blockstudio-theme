<?php
/**
 * Turn this boilerplate into a new project's theme. Run once, in a fresh copy:
 *
 *     php scripts/new-project.php --name="Acme" --slug=acme-theme --ns=acme
 *
 * --name  Theme name (style.css, block category, docs).
 * --slug  Theme folder, text domain and Composer package name.
 * --ns    Block namespace and PHP prefix: lowercase letters and digits only,
 *         no dash, written out in full (`acme`, never an abbreviation of it).
 *         Blocks become acme/*, tags <bs:acme-section>, PHP namespace Acme\*,
 *         constants ACME_*, hooks acme_*, CSS classes acme-*.
 *
 * It rewrites every text file except vendor/, node_modules/ and .git/, starts
 * a fresh CHANGELOG.md at 0.1.0, and prints what is left to do by hand.
 * Then run `php scripts/check.php` and `composer update --lock`.
 *
 * @package blockstudio-theme
 */

// A command-line tool. On a host that deploys the repository, this file is
// reachable over the web too; it must do nothing there.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$opts = getopt( '', [ 'name:', 'slug:', 'ns:', 'dry-run' ] );
$name = trim( (string) ( $opts['name'] ?? '' ) );
$slug = trim( (string) ( $opts['slug'] ?? '' ) );
$ns   = trim( (string) ( $opts['ns'] ?? '' ) );
$dry  = isset( $opts['dry-run'] );

if ( '' === $name || ! preg_match( '/^[a-z][a-z0-9-]*[a-z0-9]$/', $slug ) || ! preg_match( '/^[a-z][a-z0-9]*$/', $ns ) ) {
	fwrite( STDERR, "Usage: php scripts/new-project.php --name=\"Acme\" --slug=acme-theme --ns=acme [--dry-run]\n" );
	fwrite( STDERR, "--slug: lowercase, digits and dashes. --ns: lowercase letters and digits, no dash.\n" );
	exit( 2 );
}

// The name lands in a double-quoted shell argument in CI and in PHP and
// JSON strings; these characters would need escaping in one of them.
if ( preg_match( '/["$`\\\\]/', $name ) ) {
	fwrite( STDERR, "--name must not contain \", $, ` or a backslash.\n" );
	exit( 2 );
}

if ( 'starter' === $ns ) {
	fwrite( STDERR, "--ns must not be starter: that is the placeholder being replaced.\n" );
	exit( 2 );
}

$root = dirname( __DIR__ );

// Longest and most specific first, so a later pair never rewrites an earlier result.
$pairs = [
	'webmultipliers/blockstudio-theme' => 'webmultipliers/' . $slug,
	'Blockstudio Theme'                => $name,
	'blockstudio-theme'                => $slug,
];
// Whole-word only, but `_starter_source_hash` and `Starter/hero` count as words.
$words = [
	'/(?<![A-Za-z0-9])STARTER(?![A-Z])/' => strtoupper( $ns ),
	'/(?<![A-Za-z0-9])Starter(?![a-z])/' => ucfirst( $ns ),
	'/(?<![A-Za-z0-9])starter(?![a-z])/' => $ns,
];

$changed = 0;
$it      = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );

foreach ( $it as $file ) {
	$rel = ltrim( str_replace( $root, '', $file->getPathname() ), '/' );

	if ( preg_match( '#^(\.git|vendor|node_modules)/|(^|/)_dist/|composer\.lock$|\.(woff2?|png|jpe?g|gif|webp|ico|zip)$#', $rel ) || 'scripts/new-project.php' === $rel ) {
		continue;
	}

	$before = (string) file_get_contents( $file->getPathname() );
	// XML needs `&` and `<` escaped (a name like "Hearth & Vine" broke phpcs.xml.dist).
	$file_pairs = str_ends_with( $rel, '.xml' ) || str_ends_with( $rel, '.xml.dist' )
		? array_map( fn( $v ) => htmlspecialchars( $v, ENT_XML1 ), $pairs )
		: $pairs;
	$after      = preg_replace( array_keys( $words ), array_values( $words ), strtr( $before, $file_pairs ) );

	if ( null !== $after && $after !== $before ) {
		++$changed;
		echo ( $dry ? 'would change ' : 'changed ' ) . $rel . "\n";
		if ( ! $dry ) {
			file_put_contents( $file->getPathname(), $after );
		}
	}
}

if ( ! $dry ) {
	file_put_contents(
		$root . '/CHANGELOG.md',
		"# Changelog\n\nEach version: what changed for the site and why, in plain words, and how it was checked.\n\n## 0.1.0\n\n- Started from webmultipliers/blockstudio-theme.\n"
	);

	// The fresh changelog starts at 0.1.0, so the other two places a version
	// lives start there too; scripts/check.php fails when they disagree.
	$style = (string) file_get_contents( $root . '/style.css' );
	file_put_contents( $root . '/style.css', (string) preg_replace( '/^(\s*\*\s*Version:\s*).+$/m', '${1}0.1.0', $style, 1 ) );
	$functions = (string) file_get_contents( $root . '/functions.php' );
	file_put_contents( $root . '/functions.php', (string) preg_replace( "/(_VERSION',\s*')[^']+'/", "\${1}0.1.0'", $functions, 1 ) );
}

echo "\n$changed files " . ( $dry ? 'would change' : 'changed' ) . ".\n\nLeft to do by hand:\n";
echo "- Rename the theme folder to $slug and the GitHub repository.\n";
echo "- Set Author and Description in style.css, and the palette, fonts and dark palette in theme.json.\n";
echo "- Replace screenshot.png, the pages in pages/, the links in inc/nav.php, and tests/demo.spec.js (one checkPage() per page you ship). Keep tests/theme.spec.js.\n";
echo "- Run: php scripts/check.php && composer update --lock && composer agents\n";
