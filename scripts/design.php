<?php
/**
 * `composer design`: land a site's look and feel once, in design.json, and
 * apply it to the theme.
 *
 *     composer design                               ask the questions (a person)
 *     composer design -- --directions               list the directions and home arcs (to propose two)
 *     composer design -- --answers=answers.json     build the seed from an answers file (an agent)
 *     composer design -- --apply                    re-apply design.json after editing it by hand
 *     composer design -- --adopt                    write a seed that matches an existing theme, changing nothing
 *     composer design -- --prune                    delete font files the theme no longer uses
 *     composer design -- --baseline                 freeze the boilerplate's fingerprint (boilerplate only)
 *
 * An answers file is the input: what the owner chose, with anything left out
 * taken from the direction. design.json is the output, the only file the
 * check reads; re-running --answers rebuilds it. A relative --answers path is
 * read from the folder the command was typed in, symlinks included.
 *
 * Colour schemes: light-dark (light, a switch to dark), light (no dark
 * palette), dark (always dark on screen, no switch, light only in print).
 *
 * The seed owns a fixed list of theme.json paths (scripts/design/lib.php,
 * OWNED), the `layout` of the header and footer parts, and the order of the
 * home page's sections. --apply overwrites the owned theme.json paths and the
 * part layouts; it scaffolds the home page and missing pages only while they
 * are still the boilerplate's, and never rewrites a page after that.
 * scripts/check.php fails when the theme and the seed disagree; the fix is to
 * change the seed and apply it again.
 *
 * @package blockstudio-theme
 */

// A command-line tool. On a host that deploys the repository, this file is
// reachable over the web too; it must do nothing there.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'STARTER_PATH', dirname( __DIR__ ) );
require STARTER_PATH . '/inc/tokens.php';
require __DIR__ . '/design/lib.php';

use Starter\Design;

$root = STARTER_PATH;
$opts = getopt( '', [ 'answers:', 'apply', 'adopt', 'prune', 'directions', 'baseline', 'help' ] );

if ( isset( $opts['help'] ) ) {
	$doc = (string) file_get_contents( __FILE__ );
	$doc = substr( $doc, 10, (int) strpos( $doc, ' * @package' ) - 10 );
	echo preg_replace( '/^ \* ?/m', '', $doc );
	exit( 0 );
}

/**
 * Read a JSON file into an array, or stop with a message.
 *
 * @return array<mixed>
 */
function starter_design_read( string $path ): array {
	$data = is_readable( $path ) ? json_decode( (string) file_get_contents( $path ), true ) : null;
	if ( ! is_array( $data ) ) {
		fwrite( STDERR, 'Could not read ' . ( str_starts_with( $path, '/' ) ? $path : getcwd() . '/' . $path ) . " as JSON.\n" );
		exit( 1 );
	}
	return $data;
}

/** Stop with a message. */
function starter_design_fail( string $message ): never {
	fwrite( STDERR, $message . "\n" );
	exit( 1 );
}

$catalogue  = starter_design_read( "$root/scripts/design/fonts.json" );
$arcs       = starter_design_read( "$root/scripts/design/arcs.json" );
$directions = [];
foreach ( glob( "$root/scripts/design/directions/*.json" ) ?: [] as $file ) {
	$directions[ basename( $file, '.json' ) ] = starter_design_read( $file );
}

// The block namespace, read from a block so it survives scripts/new-project.php.
$hero_block = starter_design_read( "$root/blockstudio/hero/block.json" );
$ns         = explode( '/', (string) ( $hero_block['name'] ?? 'starter/hero' ) )[0];

/**
 * The font library plus any families the seed adds by hand (type.manual).
 *
 * @param array<mixed> $catalogue Library.
 * @param array<mixed> $seed      Seed.
 * @return array<mixed>
 */
function starter_design_catalogue( array $catalogue, array $seed ): array {
	$manual = Design\get( $seed, 'type.manual' );
	foreach ( is_array( $manual ) ? $manual : [] as $slug => $entry ) {
		if ( is_array( $entry ) ) {
			$catalogue[ (string) $slug ] = $entry + [ 'source' => 'manual' ];
		}
	}
	return $catalogue;
}

// --- --directions -----------------------------------------------------------

if ( isset( $opts['directions'] ) ) {
	echo "# Design directions\n\nPropose two of these to the owner, each with one sentence on why it fits the brief, and wait for their pick.\n\n";
	foreach ( $directions as $name => $direction ) {
		$d = (array) ( $direction['defaults'] ?? [] );
		printf(
			"## %s (`%s`)\n\n%s\n\nSuits: %s\n\nType: %s over %s, scale %s. Rhythm: %s. Corners: %s, shadows: %s. Motif: %s. Header: %s. Footer: %s. Hero: %s. Home arc: %s.\n\n",
			Design\str( $direction, 'title', $name ),
			$name,
			Design\str( $direction, 'summary' ),
			Design\str( $direction, 'suits' ),
			Design\str( $d, 'type.display' ),
			Design\str( $d, 'type.body' ),
			Design\str( $d, 'type.scale' ),
			Design\str( $d, 'rhythm.density' ),
			Design\str( $d, 'shape.radius' ),
			Design\str( $d, 'shape.shadow' ),
			Design\str( $d, 'motif' ),
			Design\str( $d, 'header.layout' ),
			Design\str( $d, 'footer.layout' ),
			Design\str( $d, 'hero' ),
			Design\str( $d, 'home.arc' )
		);
	}
	echo "# Home arcs\n\n";
	foreach ( $arcs as $name => $arc ) {
		printf( "## %s (`%s`)\n\n%s\n\n", Design\str( (array) $arc, 'title', (string) $name ), $name, Design\str( (array) $arc, 'summary' ) );
		foreach ( (array) ( $arc['entries'] ?? [] ) as $entry ) {
			printf( "- %s%s: %s\n", Design\str( (array) $entry, 'block' ), '' !== Design\str( (array) $entry, 'layout' ) ? ' (' . Design\str( (array) $entry, 'layout' ) . ')' : '', Design\str( (array) $entry, 'job' ) );
		}
		echo "\n";
	}
	echo "# Fonts\n\n";
	foreach ( $catalogue as $slug => $font ) {
		printf( "- `%s` %s (%s): %s\n", $slug, Design\str( (array) $font, 'name' ), Design\str( (array) $font, 'kind' ), Design\str( (array) $font, 'note' ) );
	}
	exit( 0 );
}

// --- --prune ----------------------------------------------------------------

if ( isset( $opts['prune'] ) ) {
	$theme = Starter\Tokens\read( "$root/theme.json" );
	$keep  = array_map( static fn ( array $f ): string => basename( $f['path'] ), Starter\Tokens\font_files( $theme ) );
	$slugs = array_map( static fn ( string $f ): string => (string) preg_replace( '/-latin-variable-(normal|italic)\.woff2$/', '', $f ), $keep );
	foreach ( glob( "$root/assets/fonts/*" ) ?: [] as $file ) {
		$name = basename( $file );
		$used = in_array( $name, $keep, true ) || ( str_ends_with( $name, '-OFL.txt' ) && in_array( substr( $name, 0, -8 ), $slugs, true ) );
		if ( ! $used ) {
			unlink( $file );
			echo "removed assets/fonts/$name\n";
		}
	}
	exit( 0 );
}

// --- --baseline ---------------------------------------------------------------

if ( isset( $opts['baseline'] ) ) {
	$seed = starter_design_read( "$root/design.json" );
	if ( 'boilerplate' !== Design\str( $seed, 'status' ) ) {
		starter_design_fail( '--baseline freezes the boilerplate itself; this theme has its own design. Leave docs/baseline/boilerplate.json as it came.' );
	}
	$theme    = Starter\Tokens\read( "$root/theme.json" );
	$home     = Design\story( (string) file_get_contents( "$root/pages/home/index.php" ), $ns, "$root/bs-patterns" );
	$baseline = Design\fingerprint( $theme, $home ) + [
		'header' => Design\part_layout( (string) file_get_contents( "$root/parts/header/index.php" ), "bs:$ns-site-header", 'bar' ),
		'footer' => Design\part_layout( (string) file_get_contents( "$root/parts/footer/index.php" ), "bs:$ns-site-footer", 'compact' ),
	];
	@mkdir( "$root/docs/baseline", 0777, true );
	file_put_contents( "$root/docs/baseline/boilerplate.json", Design\json( $baseline ) . "\n" );
	echo "Wrote docs/baseline/boilerplate.json\n";
	exit( 0 );
}

// --- --adopt ------------------------------------------------------------------

if ( isset( $opts['adopt'] ) ) {
	if ( is_file( "$root/design.json" ) && in_array( Design\str( starter_design_read( "$root/design.json" ), 'status' ), [ 'set' ], true ) ) {
		starter_design_fail( 'design.json already holds a design. Edit it and run `composer design -- --apply` instead.' );
	}
	$theme    = Starter\Tokens\read( "$root/theme.json" );
	$families = (array) ( Starter\Tokens\setting( $theme, 'typography', 'fontFamilies' ) ?? [] );
	$manual   = [];
	$picked   = [];
	foreach ( $families as $family ) {
		$slug  = Design\str( (array) $family, 'slug' );
		$name  = Design\str( (array) $family, 'name' );
		$found = 'system';
		foreach ( $catalogue as $key => $entry ) {
			if ( Design\str( (array) $entry, 'name' ) === $name ) {
				$found = (string) $key;
			}
		}
		if ( 'system' === $found && ! empty( $family['fontFace'] ) ) {
			$found            = Starter\Tokens\kebab( $name );
			$face             = (array) $family['fontFace'][0];
			$manual[ $found ] = [
				'name'   => $name,
				'kind'   => $slug,
				'stack'  => trim( (string) preg_replace( '/^"[^"]*",\s*/', '', Design\str( (array) $family, 'fontFamily' ) ) ),
				'weight' => Design\str( $face, 'fontWeight', '400' ),
				'italic' => count( (array) $family['fontFace'] ) > 1,
			];
		}
		$picked[ $slug ] = $found;
	}

	$light  = Starter\Tokens\palette( $theme );
	$dark   = Starter\Tokens\dark_palette( $theme );
	$extra  = [];
	foreach ( $light as $slug => $color ) {
		if ( ! in_array( $slug, Design\ROLES, true ) ) {
			$extra[] = [ 'slug' => $slug, 'name' => (string) ( Starter\Tokens\names( $theme, 'color', 'palette' )[ $slug ] ?? $slug ), 'color' => $color, 'dark' => $dark[ $slug ] ?? $color ];
		}
	}
	$heading = (array) ( Starter\Tokens\setting( $theme, 'custom', 'heading' ) ?? [] );
	$seed    = [
		'status'      => 'set',
		'site'        => [ 'name' => '', 'business' => '', 'action' => [ 'label' => '', 'url' => '' ] ],
		'direction'   => [ 'name' => '', 'why' => 'Adopted from the theme as it was. Pick a direction and replace the explicit values below to let it shape the site.' ],
		'voice'       => '',
		'palette'     => array_filter(
			[
				'primary'    => $light['primary'] ?? null,
				'accent'     => $light['accent'] ?? null,
				'scheme'     => [] === $dark ? 'light' : ( 'dark' === Starter\Tokens\scheme( $theme ) ? 'dark' : 'light-dark' ),
				'roles'      => array_intersect_key( $light, array_flip( Design\ROLES ) ),
				'dark_roles' => [] === $dark ? null : array_intersect_key( $dark, array_flip( Design\ROLES ) ),
				'extra'      => $extra ? $extra : null,
			]
		),
		'type'        => array_filter(
			[
				'display' => $picked['display'] ?? ( $picked['sans'] ?? 'system' ),
				'body'    => $picked['sans'] ?? 'system',
				'mono'    => $picked['mono'] ?? 'system',
				'manual'  => $manual ? $manual : null,
				'sizes'   => array_values( (array) ( Starter\Tokens\setting( $theme, 'typography', 'fontSizes' ) ?? [] ) ),
				'heading' => [
					'weight'   => Design\str( $heading, 'weight', '700' ),
					'case'     => Design\str( $heading, 'transform', 'none' ),
					'tracking' => Design\str( $heading, 'tracking', '-0.01em' ),
					'leading'  => Design\str( $heading, 'lineHeight', '1.15' ),
				],
			]
		),
		'rhythm'      => [
			'content' => (string) ( Starter\Tokens\setting( $theme, 'layout', 'contentSize' ) ?? '44rem' ),
			'wide'    => (string) ( Starter\Tokens\setting( $theme, 'layout', 'wideSize' ) ?? '72rem' ),
			'spacing' => array_values( (array) ( Starter\Tokens\setting( $theme, 'spacing', 'spacingSizes' ) ?? [] ) ),
		],
		'shape'       => [
			'radii'   => Starter\Tokens\radii( $theme ),
			'shadows' => array_values( (array) ( Starter\Tokens\setting( $theme, 'shadow', 'presets' ) ?? [] ) ),
		],
		'motif'       => Design\str( (array) ( Starter\Tokens\setting( $theme, 'custom', 'motif' ) ?? [] ), 'pattern', 'none' ),
		'header'      => [ 'layout' => Design\part_layout( (string) @file_get_contents( "$root/parts/header/index.php" ), "bs:$ns-site-header", 'bar' ) ],
		'footer'      => [ 'layout' => Design\part_layout( (string) @file_get_contents( "$root/parts/footer/index.php" ), "bs:$ns-site-footer", 'compact' ) ],
		'home'        => [
			'arc'     => 'adopted',
			'entries' => array_map(
				static fn ( array $e ): array => array_filter( [ 'block' => $e['block'], 'layout' => $e['layout'], 'job' => '' ] ),
				Design\story( (string) @file_get_contents( "$root/pages/home/index.php" ), $ns, "$root/bs-patterns" )
			),
		],
		'pages'       => [],
		'imagery'     => [ 'kind' => 'none', 'owed' => [] ],
		'assumptions' => [ 'Adopted from the existing theme: every value is explicit, so nothing changed. Fill in site, direction, voice and each home section\'s job.' ],
	];
	file_put_contents( "$root/design.json", Design\json( $seed ) . "\n" );
	$left = Design\drift( $theme, Design\tokens( $seed, starter_design_catalogue( $catalogue, $seed ) ) );
	echo "Wrote design.json from the theme as it is.\n";
	if ( $left ) {
		echo 'These theme.json paths could not be expressed exactly and will change on the next --apply: ' . implode( ', ', $left ) . "\n";
	}
	echo "Next: fill in site, direction, voice and each home section's job, then run `composer check`.\n";
	exit( 0 );
}

// --- Building a seed ------------------------------------------------------------

/**
 * Ask one question on the terminal. Enter keeps the default.
 *
 * @param string            $question  What to ask.
 * @param string            $fallback  Default shown in brackets.
 * @param list<string>|null $choices   Allowed answers, when there is a fixed set.
 * @param list<string>      $guessed   Collects the questions answered by default.
 */
function starter_design_ask( string $question, string $fallback, ?array $choices, array &$guessed ): string {
	for ( ;; ) {
		echo "\n$question" . ( $choices ? ' (' . implode( ' / ', $choices ) . ')' : '' ) . ( '' !== $fallback ? " [$fallback]" : '' ) . "\n> ";
		$line = fgets( STDIN );
		if ( false === $line ) {
			starter_design_fail( "\nNo input. For an agent, write an answers file and pass --answers=FILE." );
		}
		$answer = trim( $line );
		if ( '' === $answer ) {
			if ( '' === $fallback ) {
				echo "An answer is needed.\n";
				continue;
			}
			$guessed[] = rtrim( $question, '?.' ) . ": kept the default ($fallback).";
			return $fallback;
		}
		if ( $choices && ! in_array( $answer, $choices, true ) ) {
			echo 'Choose one of: ' . implode( ', ', $choices ) . "\n";
			continue;
		}
		return $answer;
	}
}

/**
 * A complete seed from partial answers: the direction's defaults under the
 * answers, the arc's sections when none are given, the hero layout from the
 * direction.
 *
 * @param array<mixed> $answers    Partial seed.
 * @param array<mixed> $directions Direction files.
 * @param array<mixed> $arcs       Home arcs.
 * @return array<mixed>
 */
function starter_design_seed( array $answers, array $directions, array $arcs ): array {
	$answers['status'] = 'set';
	$seed              = Design\resolve( $answers, $directions );
	$direction         = (array) ( $directions[ Design\str( $seed, 'direction.name' ) ] ?? [] );

	if ( ! is_array( Design\get( $seed, 'home.entries' ) ) || [] === Design\get( $seed, 'home.entries' ) ) {
		$arc                     = Design\str( $seed, 'home.arc', 'story' );
		$seed['home']['entries'] = (array) ( $arcs[ $arc ]['entries'] ?? [] );
	}
	foreach ( $seed['home']['entries'] as $i => $entry ) {
		if ( 'hero' === Design\str( (array) $entry, 'block' ) && '' === Design\str( (array) $answers, "home.entries.$i.layout" ) && '' !== Design\str( $seed, 'hero' ) ) {
			$seed['home']['entries'][ $i ]['layout'] = Design\str( $seed, 'hero' );
		}
	}
	$seed['cta_tone'] = Design\str( $seed, 'cta_tone', Design\str( $direction, 'cta_tone', 'contrast' ) );
	unset( $seed['hero'] );

	$order = [ 'status', 'site', 'direction', 'voice', 'palette', 'type', 'rhythm', 'shape', 'motif', 'header', 'footer', 'cta_tone', 'home', 'pages', 'imagery', 'assumptions' ];
	$out   = [];
	foreach ( $order as $key ) {
		if ( array_key_exists( $key, $seed ) ) {
			$out[ $key ] = $seed[ $key ];
		}
	}
	return $out + $seed;
}

/**
 * Where an --answers path points. A relative path is read from the folder
 * the command was typed in: the shell's PWD, which keeps a symlinked theme
 * folder's own path, where PHP's working directory has the link resolved
 * (so `../answers.json` would land beside the link's target instead).
 */
function starter_design_path( string $path ): string {
	if ( '' === $path || str_starts_with( $path, '/' ) || preg_match( '#^[A-Za-z]:[\\\\/]#', $path ) ) {
		return $path;
	}
	$typed = getenv( 'PWD' );
	if ( ! is_string( $typed ) || ! str_starts_with( $typed, '/' ) ) {
		return $path;
	}
	// `..` is taken off the typed path as text: the file system would climb
	// out of the link's target instead.
	$parts = [];
	foreach ( explode( '/', $typed . '/' . $path ) as $part ) {
		if ( '..' === $part ) {
			array_pop( $parts );
		} elseif ( '' !== $part && '.' !== $part ) {
			$parts[] = $part;
		}
	}
	$joined = '/' . implode( '/', $parts );
	return is_readable( $joined ) ? $joined : $path;
}

if ( isset( $opts['answers'] ) ) {
	$answers = starter_design_read( starter_design_path( (string) $opts['answers'] ) );
	if ( '' === Design\str( $answers, 'direction.name' ) ) {
		starter_design_fail( "The answers file names no direction.name. Run `composer design -- --directions`, propose two to the owner, and use the one they pick.\n" );
	}
	$seed = starter_design_seed( $answers, $directions, $arcs );
	file_put_contents( "$root/design.json", Design\json( $seed ) . "\n" );
	echo "Wrote design.json.\n";
} elseif ( isset( $opts['apply'] ) ) {
	$seed = starter_design_read( "$root/design.json" );
} else {
	// Interactive.
	$guessed = [];
	$style   = (string) file_get_contents( "$root/style.css" );
	$name    = preg_match( '/^\s*\*\s*Theme Name:\s*(.+)$/m', $style, $m ) ? trim( $m[1] ) : '';

	echo "Land the design. Each answer changes a token, a part or the home page.\nPress Enter to keep the value in brackets.\n";
	echo "\nDirections:\n";
	foreach ( $directions as $key => $direction ) {
		printf( "  %-10s %s\n", $key, Design\str( $direction, 'summary' ) );
	}

	$answers                        = [];
	$answers['site']['name']        = starter_design_ask( 'Business name?', $name, null, $guessed );
	$answers['site']['business']    = starter_design_ask( 'What is it, in one sentence?', '', null, $guessed );
	$answers['site']['action']      = [
		'label' => starter_design_ask( 'The one thing a visitor should do (button words)?', 'Get in touch', null, $guessed ),
		'url'   => starter_design_ask( 'Where that button goes?', '/contact/', null, $guessed ),
	];
	$dir                            = starter_design_ask( 'Direction?', '', array_keys( $directions ), $guessed );
	$answers['direction']           = [
		'name' => $dir,
		'why'  => starter_design_ask( 'Why this direction, in one sentence?', '', null, $guessed ),
	];
	$d = (array) ( $directions[ $dir ]['defaults'] ?? [] );

	do {
		$primary = starter_design_ask( 'Brand colour (#hex)?', '', null, $guessed );
	} while ( null === Design\hex( $primary ) && print( "A #hex colour, like #2f6b4f.\n" ) );
	$answers['palette']['primary'] = $primary;
	$accent                        = starter_design_ask( 'Second colour (#hex), or "auto"?', 'auto', null, $guessed );
	if ( null !== Design\hex( $accent ) ) {
		$answers['palette']['accent'] = $accent;
	}
	$answers['palette']['neutral'] = starter_design_ask( 'Neutral greys?', Design\str( $d, 'palette.neutral', 'neutral' ), Design\CHOICES['neutral'], $guessed );
	$answers['palette']['scheme']  = starter_design_ask( 'Colour scheme: light-dark (light, with a switch to dark), light (light only), dark (always dark)?', Design\str( $d, 'palette.scheme', 'light-dark' ), Design\CHOICES['scheme'], $guessed );

	$fonts                    = array_map( 'strval', array_keys( $catalogue ) );
	$answers['type']['display'] = starter_design_ask( 'Heading font?', Design\str( $d, 'type.display', 'archivo' ), $fonts, $guessed );
	$answers['type']['body']    = starter_design_ask( 'Body font?', Design\str( $d, 'type.body', 'archivo' ), $fonts, $guessed );
	$answers['type']['scale']   = (float) starter_design_ask( 'Type scale ratio (1.2 gentle, 1.25 even, 1.333 editorial, 1.414 loud)?', Design\str( $d, 'type.scale', '1.25' ), null, $guessed );
	$answers['rhythm']['density'] = starter_design_ask( 'Rhythm?', Design\str( $d, 'rhythm.density', 'even' ), Design\CHOICES['density'], $guessed );
	$answers['shape']['radius']   = starter_design_ask( 'Corners?', Design\str( $d, 'shape.radius', 'soft' ), Design\CHOICES['radius'], $guessed );
	$answers['shape']['shadow']   = starter_design_ask( 'Shadows?', Design\str( $d, 'shape.shadow', 'soft' ), Design\CHOICES['shadow'], $guessed );
	$answers['motif']             = starter_design_ask( 'Background motif (also fills image slots until real images arrive)?', Design\str( $d, 'motif', 'none' ), Design\CHOICES['motif'], $guessed );
	$answers['header']['layout']  = starter_design_ask( 'Header: bar (brand left, links right), centred (brand over links), minimal (brand and a menu button)?', Design\str( $d, 'header.layout', 'bar' ), Design\CHOICES['header'], $guessed );
	$answers['header']['action']  = 'yes' === starter_design_ask( 'Put the main action button in the header?', ! empty( $d['header']['action'] ) ? 'yes' : 'no', [ 'yes', 'no' ], $guessed );
	$answers['footer']['layout']  = starter_design_ask( 'Footer: compact, columns (brand, link groups), statement (a closing line and action)?', Design\str( $d, 'footer.layout', 'compact' ), Design\CHOICES['footer'], $guessed );
	if ( 'statement' === $answers['footer']['layout'] ) {
		$answers['footer']['statement'] = starter_design_ask( 'The closing line in the footer?', '', null, $guessed );
	}
	$answers['hero'] = starter_design_ask( 'Home opening: stack, split (image beside), cover (image behind), statement (big type)?', Design\str( $d, 'hero', 'stack' ), Design\CHOICES['hero'], $guessed );

	$arc                     = starter_design_ask( 'Home page arc?', Design\str( $d, 'home.arc', 'story' ), array_map( 'strval', array_keys( $arcs ) ), $guessed );
	$answers['home']['arc']  = $arc;
	$entries                 = (array) ( $arcs[ $arc ]['entries'] ?? [] );
	echo "\nThe $arc arc has these sections. Each \"custom\" one is a block you will write for this site.\n";
	foreach ( $entries as $i => $entry ) {
		echo '  ' . ( $i + 1 ) . '. ' . Design\str( (array) $entry, 'block' ) . ': ' . Design\str( (array) $entry, 'job' ) . "\n";
	}
	foreach ( $entries as $i => $entry ) {
		if ( 'custom' !== Design\str( (array) $entry, 'block' ) ) {
			continue;
		}
		$entries[ $i ]['job']   = starter_design_ask( 'Section ' . ( $i + 1 ) . ', in this site\'s terms (what it must make a visitor think or do)?', Design\str( (array) $entry, 'job' ), null, $guessed );
		$entries[ $i ]['block'] = starter_design_ask( 'Section ' . ( $i + 1 ) . ', the block\'s folder name (lowercase-with-dashes, e.g. menu-highlights)?', '', null, $guessed );
	}
	$answers['home']['entries'] = $entries;

	$titles           = starter_design_ask( 'Other pages, comma-separated (e.g. Menu, About, Visit)?', 'About, Contact', null, $guessed );
	$answers['pages'] = [];
	foreach ( array_filter( array_map( 'trim', explode( ',', $titles ) ) ) as $title ) {
		$answers['pages'][] = [
			'slug'    => trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $title ) ), '-' ),
			'title'   => $title,
			'purpose' => starter_design_ask( "What is the $title page for?", '', null, $guessed ),
		];
	}
	$answers['imagery']['kind'] = starter_design_ask( 'Imagery?', 'photography', Design\CHOICES['imagery'], $guessed );
	$answers['voice']           = starter_design_ask( 'How does the site speak?', Design\str( $d, 'voice' ), null, $guessed );
	$answers['assumptions']     = $guessed;

	$seed = starter_design_seed( $answers, $directions, $arcs );
	file_put_contents( "$root/design.json", Design\json( $seed ) . "\n" );
	echo "\nWrote design.json.\n";
}

// --- Apply ------------------------------------------------------------------------

$catalogue = starter_design_catalogue( $catalogue, $seed );
$problems  = Design\problems( $seed, $directions, $catalogue );
foreach ( (array) Design\get( $seed, 'home.entries' ) as $i => $entry ) {
	if ( 'custom' === Design\str( (array) $entry, 'block' ) ) {
		$problems[] = "home.entries[$i] (\"" . Design\str( (array) $entry, 'job' ) . '") is a custom section with no name yet: set its block to the folder of the block you will write, e.g. "menu-highlights".';
	}
}
if ( $problems ) {
	starter_design_fail( "design.json cannot be applied yet:\n- " . implode( "\n- ", $problems ) );
}

$todo = [];

// 1. theme.json: the owned paths only.
$theme  = Starter\Tokens\read( "$root/theme.json" );
$tokens = Design\tokens( $seed, $catalogue );
file_put_contents( "$root/theme.json", Design\json( Design\apply( $theme, $tokens ) ) . "\n" );
echo "Applied the seed to theme.json.\n";
foreach ( Design\palette( $seed )['notes'] as $note ) {
	echo "  note: $note\n";
}
foreach ( Design\cautions( $seed ) as $caution ) {
	echo "  warning: $caution\n";
}

// 2. Fonts: copy the chosen families from the library.
foreach ( array_unique( Design\fonts( $seed ) ) as $font ) {
	if ( 'system' === $font ) {
		continue;
	}
	if ( 'manual' === Design\str( (array) $catalogue[ $font ], 'source' ) ) {
		foreach ( [ 'normal', 'italic' ] as $style ) {
			if ( ( 'normal' === $style || ! empty( $catalogue[ $font ]['italic'] ) ) && ! is_file( "$root/assets/fonts/$font-latin-variable-$style.woff2" ) ) {
				$todo[] = "Add assets/fonts/$font-latin-variable-$style.woff2 (type.manual names it) and its licence.";
			}
		}
		continue;
	}
	foreach ( glob( "$root/scripts/design/fonts/$font/*.woff2" ) ?: [] as $file ) {
		copy( $file, "$root/assets/fonts/" . basename( $file ) );
	}
	if ( is_file( "$root/scripts/design/fonts/$font/OFL.txt" ) ) {
		copy( "$root/scripts/design/fonts/$font/OFL.txt", "$root/assets/fonts/$font-OFL.txt" );
	}
}
echo "Copied fonts: " . implode( ', ', array_unique( array_diff( Design\fonts( $seed ), [ 'system' ] ) ) ) . ". Run `composer design -- --prune` to delete the ones no longer used.\n";

// 3. tailwind.css follows theme.json.
file_put_contents( "$root/tailwind.css", Starter\Tokens\stylesheet( Starter\Tokens\read( "$root/theme.json" ) ) );

// 4. Header and footer parts: the layout (and the action) only.
$action      = Design\get( $seed, 'site.action' );
$action_json = is_array( $action ) && '' !== Design\str( $action, 'url' ) ? (string) json_encode(
	[
		'url'   => Design\str( $action, 'url' ),
		'title' => Design\str( $action, 'label', Design\str( $action, 'url' ) ),
	],
	JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_APOS
) : '';

$header = (string) file_get_contents( "$root/parts/header/index.php" );
$header = Design\set_attribute( $header, "bs:$ns-site-header", 'layout', Design\str( $seed, 'header.layout', 'bar' ) );
if ( ! empty( $seed['header']['action'] ) && '' !== $action_json && ! preg_match( '/\saction=/', $header ) ) {
	$header = Design\set_attribute( $header, "bs:$ns-site-header", 'action', $action_json );
}
file_put_contents( "$root/parts/header/index.php", $header );

$footer = (string) file_get_contents( "$root/parts/footer/index.php" );
$footer = Design\set_attribute( $footer, "bs:$ns-site-footer", 'layout', Design\str( $seed, 'footer.layout', 'compact' ) );
if ( 'statement' === Design\str( $seed, 'footer.layout' ) ) {
	if ( '' !== Design\str( $seed, 'footer.statement' ) && ! preg_match( '/\sstatement=/', $footer ) ) {
		$footer = Design\set_attribute( $footer, "bs:$ns-site-footer", 'statement', htmlspecialchars( Design\str( $seed, 'footer.statement' ), ENT_QUOTES ) );
	}
	if ( '' !== $action_json && ! preg_match( '/\saction=/', $footer ) ) {
		$footer = Design\set_attribute( $footer, "bs:$ns-site-footer", 'action', $action_json );
	}
}
file_put_contents( "$root/parts/footer/index.php", $footer );
echo 'Header: ' . Design\str( $seed, 'header.layout', 'bar' ) . '. Footer: ' . Design\str( $seed, 'footer.layout', 'compact' ) . ".\n";

// 5. The home page: scaffolded once, while it is still the boilerplate's.

/** Text safe inside a double-quoted attribute. */
function starter_design_attr( string $text ): string {
	return str_replace( [ '"', '<', '>' ], [ '&quot;', '&lt;', '&gt;' ], $text );
}

/**
 * JSON safe inside a single-quoted attribute.
 *
 * @param array<mixed> $value Data.
 */
function starter_design_json_attr( array $value ): string {
	return (string) json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_APOS );
}

/**
 * Markup for one home section, with [write: ...] where copy goes.
 *
 * @param array<mixed> $entry Story entry.
 * @param array<mixed> $seed  Seed.
 */
function starter_design_section( array $entry, array $seed, string $ns, string $tone ): string {
	$block  = Design\str( $entry, 'block' );
	$job    = Design\str( $entry, 'job', 'this section' );
	$layout = Design\str( $entry, 'layout' );
	$w      = static fn ( string $what ): string => starter_design_attr( "[write: $what]" );
	$action = [
		'url'   => Design\str( $seed, 'site.action.url', '#' ),
		'title' => Design\str( $seed, 'site.action.label', 'Main action' ),
	];
	$s      = "<bs:$ns-section tone=\"$tone\"";

	switch ( $block ) {
		case 'hero':
			return "$s space=\"l\">\n  <bs:$ns-hero layout=\"" . ( '' !== $layout ? $layout : 'stack' ) . '" eyebrow="' . $w( 'a short line above the heading, or delete this attribute' ) . '" heading="' . $w( $job ) . '" text="' . $w( 'one sentence that makes the heading concrete' ) . "\" primary='" . starter_design_json_attr( $action ) . "' />\n</bs:$ns-section>";
		case 'section':
			return "$s layout=\"" . ( '' !== $layout ? $layout : 'split' ) . '" rail="' . $w( $job ) . "\">\n  <p>" . $w( 'two or three short paragraphs' ) . "</p>\n</bs:$ns-section>";
		case 'media':
			return "$s>\n  <bs:$ns-media heading=\"" . $w( $job ) . "\" items='" . starter_design_json_attr(
				[
					[ 'heading' => "[write: the first thing]", 'text' => '[write: two sentences about it]', 'image' => 0 ],
					[ 'heading' => "[write: the second thing]", 'text' => '[write: two sentences about it]', 'image' => 0 ],
				]
			) . "' />\n</bs:$ns-section>";
		case 'steps':
			return "$s>\n  <bs:$ns-steps heading=\"" . $w( $job ) . "\" items='" . starter_design_json_attr(
				[
					[ 'title' => '[write: first step]', 'text' => '[write: one sentence]' ],
					[ 'title' => '[write: second step]', 'text' => '[write: one sentence]' ],
					[ 'title' => '[write: third step]', 'text' => '[write: one sentence]' ],
				]
			) . "' />\n</bs:$ns-section>";
		case 'features':
			return "$s>\n  <bs:$ns-features heading=\"" . $w( $job ) . "\" items='" . starter_design_json_attr(
				[
					[ 'title' => '[write: a fact]', 'text' => '[write: one sentence]' ],
					[ 'title' => '[write: a fact]', 'text' => '[write: one sentence]' ],
					[ 'title' => '[write: a fact]', 'text' => '[write: one sentence]' ],
				]
			) . "' />\n</bs:$ns-section>";
		case 'cards':
			$cards = [];
			foreach ( (array) Design\get( $seed, 'pages' ) as $page ) {
				$cards[] = [
					'title' => Design\str( (array) $page, 'title' ),
					'text'  => '[write: ' . Design\str( (array) $page, 'purpose', 'one sentence' ) . ']',
					'link'  => [ 'url' => '/' . Design\str( (array) $page, 'slug' ) . '/' ],
				];
			}
			$cards = $cards ? array_slice( $cards, 0, 4 ) : [ [ 'title' => '[write: a page]', 'text' => '[write: one sentence]', 'link' => [ 'url' => '/' ] ] ];
			return "$s>\n  <bs:$ns-cards heading=\"" . $w( $job ) . "\" items='" . starter_design_json_attr( $cards ) . "' />\n</bs:$ns-section>";
		case 'faq':
			return "$s width=\"content\">\n  <bs:$ns-faq heading=\"" . $w( $job ) . "\" items='" . starter_design_json_attr(
				[
					[ 'question' => '[write: a question clients ask]', 'answer' => '[write: the answer]' ],
					[ 'question' => '[write: another question]', 'answer' => '[write: the answer]' ],
				]
			) . "' />\n</bs:$ns-section>";
		case 'quote':
			return "$s width=\"content\">\n  <bs:$ns-quote quote=\"" . $w( 'a real quote, word for word, or delete this section' ) . '" name="' . $w( 'who said it' ) . '" role="' . $w( 'who they are' ) . "\" />\n</bs:$ns-section>";
		case 'gallery':
			return "$s>\n  <bs:$ns-gallery heading=\"" . $w( $job ) . "\" items='" . starter_design_json_attr(
				[
					[ 'image' => 0, 'caption' => '[write: what the image should show]' ],
					[ 'image' => 0, 'caption' => '[write: what the image should show]' ],
					[ 'image' => 0, 'caption' => '[write: what the image should show]' ],
				]
			) . "' />\n</bs:$ns-section>";
		case 'cta':
			return "<bs:$ns-section tone=\"" . Design\str( $seed, 'cta_tone', 'contrast' ) . "\" width=\"content\">\n  <bs:$ns-cta heading=\"" . $w( $job ) . '" text="' . $w( 'one sentence' ) . "\" primary='" . starter_design_json_attr( $action ) . "' />\n</bs:$ns-section>";
		default:
			return "<!-- $job -->\n$s>\n  <bs:$ns-$block />\n</bs:$ns-section>";
	}
}

$baseline   = is_file( "$root/docs/baseline/boilerplate.json" ) ? starter_design_read( "$root/docs/baseline/boilerplate.json" ) : [];
$home_file  = "$root/pages/home/index.php";
$home_story = Design\fingerprint( [], Design\story( (string) @file_get_contents( $home_file ), $ns, "$root/bs-patterns" ) )['home'];
$is_starter = 'boilerplate' === Design\str( $seed, 'status' );
if ( ! $is_starter && ( ! is_file( $home_file ) || $home_story === ( $baseline['home'] ?? null ) ) ) {
	$sections = [];
	$tones    = [ 'base', 'surface' ];
	foreach ( (array) Design\get( $seed, 'home.entries' ) as $i => $entry ) {
		$sections[] = starter_design_section( (array) $entry, $seed, $ns, $tones[ $i % 2 ] );
	}
	file_put_contents( $home_file, implode( "\n", $sections ) . "\n" );
	echo "Scaffolded pages/home/index.php from the home story. Replace every [write: ...].\n";
} elseif ( ! $is_starter ) {
	echo "pages/home/index.php is already this site's; left as it is. The check compares its sections to the seed.\n";
}

// 6. Pages the seed names that do not exist yet.
foreach ( (array) Design\get( $seed, 'pages' ) as $page ) {
	$slug = Design\str( (array) $page, 'slug' );
	if ( $is_starter || '' === $slug || is_dir( "$root/pages/$slug" ) ) {
		continue;
	}
	mkdir( "$root/pages/$slug", 0777, true );
	$title = Design\str( (array) $page, 'title', ucfirst( $slug ) );
	file_put_contents(
		"$root/pages/$slug/page.json",
		Design\json(
			[
				'name'         => $slug,
				'title'        => $title,
				'slug'         => $slug,
				'postType'     => 'page',
				'postStatus'   => 'publish',
				'templateLock' => 'all',
				'pageTemplate' => 'full-width',
				'description'  => Design\str( (array) $page, 'purpose' ),
			]
		) . "\n"
	);
	file_put_contents(
		"$root/pages/$slug/index.php",
		"<bs:$ns-section tone=\"base\" space=\"l\">\n  <bs:$ns-hero heading=\"" . starter_design_attr( $title ) . '" text="' . starter_design_attr( '[write: ' . Design\str( (array) $page, 'purpose', 'what this page is for' ) . ']' ) . "\" />\n</bs:$ns-section>\n<bs:$ns-section tone=\"surface\">\n  <p>[write: the page]</p>\n</bs:$ns-section>\n"
	);
	echo "Scaffolded pages/$slug.\n";
	$todo[] = "Link /$slug/ in inc/nav.php if it belongs in the header or footer.";
}

// 7. What is left by hand.
foreach ( (array) Design\get( $seed, 'home.entries' ) as $entry ) {
	$block = Design\str( (array) $entry, 'block' );
	if ( ! in_array( $block, Design\KIT, true ) && ! is_dir( "$root/blockstudio/$block" ) ) {
		$todo[] = "Write blockstudio/$block/ (block.json + index.php): " . Design\str( (array) $entry, 'job' );
	}
}
foreach ( (array) Design\get( $seed, 'imagery.owed' ) as $owed ) {
	$todo[] = 'Images owed by the owner: ' . ( is_string( $owed ) ? $owed : '' );
}
if ( ! $is_starter ) {
	$todo[] = 'Replace every [write: ...] in pages/ with copy in the seed\'s voice: ' . Design\str( $seed, 'voice' );
	$todo[] = 'Run `composer design -- --prune`, `composer agents`, then `composer check`.';
}
if ( $todo ) {
	echo "\nLeft to do:\n- " . implode( "\n- ", array_unique( $todo ) ) . "\n";
}
