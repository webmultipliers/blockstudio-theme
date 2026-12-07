<?php
/**
 * Turn this boilerplate into a new project's theme. Run once, in a fresh copy:
 *
 *     php scripts/new-project.php --name="Acme" --slug=acme-theme --ns=acme \
 *         --author="Acme Co." --author-uri=https://acme.test --repo=acme/acme-theme
 *
 * --name  Theme name (style.css, block category, docs).
 * --slug  Theme folder, text domain and Composer package name.
 * --ns    Block namespace and PHP prefix: lowercase letters and digits only,
 *         no dash, written out in full (`acme`, never an abbreviation of it).
 *         Blocks become acme/*, tags <bs:acme-section>, PHP namespace Acme\*,
 *         constants ACME_*, hooks acme_*, CSS classes acme-*.
 * --author, --author-uri  style.css Author and Author URI. Left out, the
 *         starter's values stay, and the summary says so.
 * --repo  GitHub owner/name of the new repository, for Theme URI and the
 *         Composer package. Left out, the owner stays the starter's.
 *
 * It rewrites every text file except vendor/, node_modules/ and .git/, starts
 * a fresh CHANGELOG.md at 0.1.0, removes the starter's .github/FUNDING.yml
 * (its sponsor link is not the new project's), and prints what is left to do
 * by hand.
 * Then run `php scripts/check.php` and `composer update --lock`.
 *
 * @package blockstudio-theme
 */

// A command-line tool. On a host that deploys the repository, this file is
// reachable over the web too; it must do nothing there.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$opts       = getopt( '', [ 'name:', 'slug:', 'ns:', 'author:', 'author-uri:', 'repo:', 'dry-run' ] );
$name       = trim( (string) ( $opts['name'] ?? '' ) );
$slug       = trim( (string) ( $opts['slug'] ?? '' ) );
$ns         = trim( (string) ( $opts['ns'] ?? '' ) );
$author     = trim( (string) ( $opts['author'] ?? '' ) );
$author_uri = trim( (string) ( $opts['author-uri'] ?? '' ) );
$repo       = strtolower( trim( (string) ( $opts['repo'] ?? '' ) ) ); // Composer package names are lowercase; GitHub URLs ignore case.
$dry        = isset( $opts['dry-run'] );

if ( '' === $name || ! preg_match( '/^[a-z][a-z0-9-]*[a-z0-9]$/', $slug ) || ! preg_match( '/^[a-z][a-z0-9]*$/', $ns ) ) {
	fwrite( STDERR, "Usage: php scripts/new-project.php --name=\"Acme\" --slug=acme-theme --ns=acme [--author=\"Acme Co.\"] [--author-uri=URL] [--repo=owner/name] [--dry-run]\n" );
	fwrite( STDERR, "--slug: lowercase, digits and dashes. --ns: lowercase letters and digits, no dash.\n" );
	exit( 2 );
}

// The name lands in a double-quoted shell argument in CI and in PHP and
// JSON strings; these characters would need escaping in one of them.
if ( preg_match( '/["$`\\\\]/', $name . $author ) ) {
	fwrite( STDERR, "--name and --author must not contain \", $, ` or a backslash.\n" );
	exit( 2 );
}

if ( '' !== $author_uri && ! preg_match( '#^https?://[^\s"]+$#', $author_uri ) ) {
	fwrite( STDERR, "--author-uri must be an http(s) URL.\n" );
	exit( 2 );
}

if ( '' !== $repo && ! preg_match( '#^[A-Za-z0-9-]+/[A-Za-z0-9._-]+$#', $repo ) ) {
	fwrite( STDERR, "--repo must be owner/name.\n" );
	exit( 2 );
}

if ( 'starter' === $ns ) {
	fwrite( STDERR, "--ns must not be starter: that is the placeholder being replaced.\n" );
	exit( 2 );
}

$root = dirname( __DIR__ );

// Longest and most specific first, so a later pair never rewrites an earlier result.
$repo  = '' !== $repo ? $repo : 'webmultipliers/' . $slug;
$pairs = [
	'webmultipliers/blockstudio-theme' => $repo,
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

// The starter's sponsor button belongs to the starter, not the new project.
$funding = $root . '/.github/FUNDING.yml';
if ( is_file( $funding ) ) {
	echo ( $dry ? 'would remove ' : 'removed ' ) . ".github/FUNDING.yml\n";
	if ( ! $dry ) {
		unlink( $funding );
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
	$style = (string) preg_replace( '/^(\s*\*\s*Version:\s*).+$/m', '${1}0.1.0', $style, 1 );
	if ( '' !== $author ) {
		$style = (string) preg_replace( '/^(\s*\*\s*Author:\s*).+$/m', '${1}' . $author, $style, 1 );
	}
	if ( '' !== $author_uri ) {
		$style = (string) preg_replace( '/^(\s*\*\s*Author URI:\s*).+$/m', '${1}' . $author_uri, $style, 1 );
	}
	file_put_contents( $root . '/style.css', $style );
	$functions = (string) file_get_contents( $root . '/functions.php' );
	file_put_contents( $root . '/functions.php', (string) preg_replace( "/(_VERSION',\s*')[^']+'/", "\${1}0.1.0'", $functions, 1 ) );

	// The seed describes the boilerplate's demo, not this site. Reset it so
	// scripts/check.php fails until the design step has been taken.
	file_put_contents( $root . '/design.json', "{\n\t\"status\": \"new\",\n\t\"brief\": \"\"\n}\n" );
}

// Say what the theme header now claims, so nothing is filled in silently.
$header = (string) file_get_contents( $root . '/style.css' );
$field  = fn( string $key ): string => preg_match( '/^\s*\*\s*' . preg_quote( $key, '/' ) . ':\s*(.+)$/m', $header, $m ) ? trim( $m[1] ) : '';
$kept   = fn( string $flag, string $value ): string => '' === $value ? "   (kept from the starter: pass --$flag to set it)" : '';

echo "\n$changed files " . ( $dry ? 'would change' : 'changed' ) . ".\n\n";
echo 'style.css ' . ( $dry ? 'would say' : 'now says' ) . ":\n";
if ( $dry ) {
	echo "  Theme Name: $name\n  Theme URI:  https://github.com/$repo" . $kept( 'repo', (string) ( $opts['repo'] ?? '' ) ) . "\n";
	echo '  Author:     ' . ( '' !== $author ? $author : $field( 'Author' ) ) . $kept( 'author', $author ) . "\n";
	echo '  Author URI: ' . ( '' !== $author_uri ? $author_uri : $field( 'Author URI' ) ) . $kept( 'author-uri', $author_uri ) . "\n";
} else {
	echo '  Theme Name: ' . $field( 'Theme Name' ) . "\n";
	echo '  Theme URI:  ' . $field( 'Theme URI' ) . $kept( 'repo', (string) ( $opts['repo'] ?? '' ) ) . "\n";
	echo '  Author:     ' . $field( 'Author' ) . $kept( 'author', $author ) . "\n";
	echo '  Author URI: ' . $field( 'Author URI' ) . $kept( 'author-uri', $author_uri ) . "\n";
}
echo "  Description: still the starter's\n";
echo "\nLeft to do by hand:\n";
echo "- Rename the theme folder to $slug and the GitHub repository.\n";
echo "- Write the Description in style.css.\n";
echo "- Take the design step (docs/playbook.md): composer design -- --directions, propose two directions to the owner, then composer design -- --answers=FILE --apply. The check fails until then.\n";
echo "- Replace screenshot.png, the pages in pages/, the links in inc/nav.php, and tests/demo.spec.js (one checkPage() per page you ship). Keep tests/theme.spec.js.\n";
echo "- Run: php scripts/check.php && composer update --lock && composer agents\n";
