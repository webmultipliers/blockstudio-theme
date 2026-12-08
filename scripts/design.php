<?php
/**
 * `composer design`: land a site's look and feel once, in design.json, and
 * apply it to the theme.
 *
 *     composer design                               ask the questions (a person)
 *     composer design -- --directions               list the type and colour directions and the home arcs
 *     composer design -- --answers=a.json --sketch=a  write docs/design/a.css, a proposal's tokens, and change nothing else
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
 * A sketch is how a proposal is shown before anything is built: one static
 * HTML file per proposal in docs/design/, styled by the stylesheet --sketch
 * writes from that proposal's answers. --apply never touches docs/design/.
 *
 * The seed owns a fixed list of theme.json paths (scripts/design/lib.php,
 * OWNED), the block the header and footer parts place, and the order of the
 * home page's sections. --apply overwrites the owned theme.json paths and
 * the parts; it brings back from reference/ the reference blocks the seed's
 * `reuse` names; it writes a stub for each block the seed names that does
 * not exist yet, the two that frame every inner page (`inner.title`,
 * `inner.body`) included; it creates missing pages, and scaffolds the home
 * page only in a new project whose home page is still, byte for byte, the
 * file scripts/new-project.php left (design.json `scaffold.home` holds its
 * hash until then). It never writes over a page anyone has edited; it lists the site's blocks on the stylebook page, once.
 * It writes scripts/deploy.json, the one value the deploy takes from the
 * seed (the site's title), because design.json is not in the release zip.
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
$opts = getopt( '', [ 'answers:', 'sketch:', 'apply', 'adopt', 'prune', 'directions', 'baseline', 'help' ] );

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

// The block namespace. scripts/new-project.php rewrites this word with the project's.
$ns = 'starter';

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
	echo "# Type and colour directions\n\nStarting points for type, colour, rhythm and shape. A direction is not the site's look: the concept is (docs/playbook.md).\n\n";
	foreach ( $directions as $name => $direction ) {
		$d = (array) ( $direction['defaults'] ?? [] );
		printf(
			"## %s (`%s`)\n\n%s\n\nSuits: %s\n\nType: %s over %s, scale %s. Rhythm: %s. Ground: %s, scheme: %s. Corners: %s, shadows: %s, buttons: %s.\n\n",
			Design\str( $direction, 'title', $name ),
			$name,
			Design\str( $direction, 'summary' ),
			Design\str( $direction, 'suits' ),
			Design\str( $d, 'type.display' ),
			Design\str( $d, 'type.body' ),
			Design\str( $d, 'type.scale' ),
			Design\str( $d, 'rhythm.density' ),
			Design\str( $d, 'palette.ground', 'crisp' ),
			Design\str( $d, 'palette.scheme', 'light-dark' ),
			Design\str( $d, 'shape.radius' ),
			Design\str( $d, 'shape.shadow' ),
			Design\str( $d, 'shape.button', 'solid' )
		);
	}
	echo "# Home arcs\n\nAn arc is the order of the story and each section's job. It names no blocks: each section is a block designed for the site.\n\n";
	foreach ( $arcs as $name => $arc ) {
		printf( "## %s (`%s`)\n\n%s\n\n", Design\str( (array) $arc, 'title', (string) $name ), $name, Design\str( (array) $arc, 'summary' ) );
		foreach ( (array) ( $arc['entries'] ?? [] ) as $entry ) {
			printf( "- %s: %s\n", Design\str( (array) $entry, 'id' ), Design\str( (array) $entry, 'job' ) );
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
	if ( is_file( "$root/design.json" ) && in_array( Design\str( starter_design_read( "$root/design.json" ), 'status' ), [ 'set', 'adopted' ], true ) ) {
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
		// An adopted theme keeps the look it has: the rules for a site designed
		// from a concept (status "set") do not apply to it.
		'status'      => 'adopted',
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
 * answers, and the arc's sections (an id and a job each, no block) when none
 * are given.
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
	// A direction's header and footer layouts and its motif belong to the
	// starter's own blocks. They stay only where the answers ask for them.
	foreach ( [ 'header', 'footer' ] as $part ) {
		if ( '' === Design\str( $answers, "$part.layout" ) ) {
			unset( $seed[ $part ]['layout'] );
		}
	}
	// Inner pages stand in two blocks of the site's own: the title and the
	// column the words sit in. Named here so --apply can stub and place them.
	$inner_pages = array_filter( (array) Design\get( $seed, 'pages' ), static fn ( $page ): bool => is_array( $page ) && ! in_array( Design\str( $page, 'slug' ), Design\UNJUDGED_PAGES, true ) );
	if ( $inner_pages && ! array_key_exists( 'inner', $answers ) ) {
		$seed['inner'] = Design\FRAME;
	}
	$seed['cta_tone'] = Design\str( $seed, 'cta_tone', Design\str( $direction, 'cta_tone', 'contrast' ) );
	unset( $seed['hero'] );

	$order = [ 'status', 'site', 'direction', 'concept', 'voice', 'palette', 'type', 'rhythm', 'shape', 'motif', 'header', 'footer', 'inner', 'reuse', 'cta_tone', 'home', 'pages', 'imagery', 'assumptions' ];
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

// --- --sketch -----------------------------------------------------------------

if ( isset( $opts['sketch'] ) ) {
	$sketch = (string) $opts['sketch'];
	if ( ! isset( $opts['answers'] ) || ! preg_match( '/^[a-z0-9][a-z0-9-]*$/', $sketch ) ) {
		starter_design_fail( 'Usage: composer design -- --answers=FILE --sketch=NAME (NAME in lowercase, e.g. a or b). It writes docs/design/NAME.css from that proposal and changes nothing else.' );
	}
	$answers = starter_design_read( starter_design_path( (string) $opts['answers'] ) );
	if ( '' === Design\str( $answers, 'direction.name' ) ) {
		starter_design_fail( 'The answers file names no direction.name: a proposal starts from one of the directions (`composer design -- --directions`).' );
	}
	$seed      = starter_design_seed( $answers, $directions, $arcs );
	$catalogue = starter_design_catalogue( $catalogue, $seed );
	// A sketch needs the tokens to be valid, not the whole seed: the blocks
	// and the concept are what the sketch is there to show.
	$tokens_only = [
		'status' => 'adopted',
		'home'   => [ 'entries' => [ [ 'block' => 'sketch', 'job' => 'sketch' ] ] ],
	] + $seed;
	$problems    = Design\problems( $tokens_only, $directions, $catalogue );
	if ( $problems ) {
		starter_design_fail( "The proposal's tokens cannot be built yet:\n- " . implode( "\n- ", $problems ) );
	}
	$theme = Design\apply( Starter\Tokens\read( "$root/theme.json" ), Design\tokens( $seed, $catalogue ) );
	@mkdir( "$root/docs/design", 0777, true );
	file_put_contents( "$root/docs/design/$sketch.css", Design\sketch_css( $theme, '../../scripts/design/fonts' ) );
	echo "Wrote docs/design/$sketch.css (this proposal's tokens as CSS variables). theme.json and design.json are unchanged.\n";
	foreach ( Design\palette( $seed )['notes'] as $note ) {
		echo "  note: $note\n";
	}
	if ( ! is_file( "$root/docs/design/$sketch.html" ) ) {
		$title = htmlspecialchars( trim( 'Proposal ' . strtoupper( $sketch ) . ': ' . Design\str( $seed, 'site.name' ) ), ENT_QUOTES );
		// The file starts with what every sketch needs and nothing that decides
		// a look: short names for the tokens, a reset, and the concept's moves
		// as comments where each is drawn.
		$moves = '';
		foreach ( (array) Design\get( $seed, 'concept.moves' ) as $move ) {
			$moves .= '<!-- Move (' . Design\str( (array) $move, 'where' ) . '): ' . str_replace( '--', '-', Design\str( (array) $move, 'what' ) ) . " -->\n";
		}
		file_put_contents(
			"$root/docs/design/$sketch.html",
			"<!doctype html>\n<html lang=\"en\">\n<head>\n<meta charset=\"utf-8\">\n<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n<title>$title</title>\n<link rel=\"stylesheet\" href=\"$sketch.css\">\n<style>\n/* This proposal's own CSS. Every value comes from $sketch.css. */\n:root {\n\t--base: var(--wp--preset--color--base);\n\t--surface: var(--wp--preset--color--surface);\n\t--ink: var(--wp--preset--color--contrast);\n\t--muted: var(--wp--preset--color--muted);\n\t--line: var(--wp--preset--color--line);\n\t--primary: var(--wp--preset--color--primary);\n\t--on-primary: var(--wp--preset--color--on-primary);\n\t--accent: var(--wp--preset--color--accent);\n\t--on-accent: var(--wp--preset--color--on-accent);\n\t--display: var(--wp--preset--font-family--display);\n\t--sans: var(--wp--preset--font-family--sans);\n\t--mono: var(--wp--preset--font-family--mono);\n\t--s: var(--wp--preset--spacing--s);\n\t--m: var(--wp--preset--spacing--m);\n\t--l: var(--wp--preset--spacing--l);\n\t--xl: var(--wp--preset--spacing--xl);\n}\n* { box-sizing: border-box; }\nhtml { overflow-x: clip; }\nbody { margin: 0; background: var(--base); color: var(--ink); font-family: var(--sans); font-size: var(--wp--preset--font-size--medium); line-height: 1.6; }\na { color: inherit; }\n</style>\n</head>\n<body>\n<!-- The header, the opening and one home section, with the art, as this proposal would build them. Static HTML: none of it is the theme. Draw each move below that is in the header or on the home page. -->\n$moves</body>\n</html>\n"
		);
		echo "Wrote docs/design/$sketch.html with the token names, a reset and the concept's moves as comments: draw the header, the opening and one home section in it, with the art, and look at it at desktop and phone width.\n";
	}
	exit( 0 );
}

// The hash of the home page a new project started with, carried from the
// seed that is about to be rewritten into the one that replaces it.
$scaffold_home = is_file( "$root/design.json" ) ? Design\str( starter_design_read( "$root/design.json" ), 'scaffold.home' ) : '';

if ( isset( $opts['answers'] ) ) {
	$answers = starter_design_read( starter_design_path( (string) $opts['answers'] ) );
	if ( '' === Design\str( $answers, 'direction.name' ) ) {
		starter_design_fail( "The answers file names no direction.name. Run `composer design -- --directions`, propose two to the owner, and use the one they pick.\n" );
	}
	$seed = starter_design_seed( $answers, $directions, $arcs );
	if ( '' !== $scaffold_home ) {
		$seed['scaffold'] = [ 'home' => $scaffold_home ];
	}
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
	$contact                        = starter_design_ask( 'How do people get in touch?', 'email', Design\CHOICES['contact'], $guessed );
	$answers['site']['contact']     = 'none' === $contact ? [ 'method' => 'none' ] : [
		'method' => $contact,
		'value'  => starter_design_ask( 'form' === $contact ? 'The page the form is on?' : "The $contact?", 'form' === $contact ? '/contact/' : '', null, $guessed ),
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
	$answers['palette']['ground']  = starter_design_ask( 'The page itself: crisp (near white), paper (a toned sheet), stark (pure white and black)?', Design\str( $d, 'palette.ground', 'crisp' ), Design\CHOICES['ground'], $guessed );
	$answers['palette']['scheme']  = starter_design_ask( 'Colour scheme: light-dark (light, with a switch to dark), light (light only), dark (always dark)?', Design\str( $d, 'palette.scheme', 'light-dark' ), Design\CHOICES['scheme'], $guessed );

	$fonts                    = array_map( 'strval', array_keys( $catalogue ) );
	$answers['type']['display'] = starter_design_ask( 'Heading font?', Design\str( $d, 'type.display', 'archivo' ), $fonts, $guessed );
	$answers['type']['body']    = starter_design_ask( 'Body font?', Design\str( $d, 'type.body', 'archivo' ), $fonts, $guessed );
	$answers['type']['scale']   = (float) starter_design_ask( 'Type scale ratio (1.2 gentle, 1.25 even, 1.333 editorial, 1.414 loud)?', Design\str( $d, 'type.scale', '1.25' ), null, $guessed );
	$answers['rhythm']['density'] = starter_design_ask( 'Rhythm?', Design\str( $d, 'rhythm.density', 'even' ), Design\CHOICES['density'], $guessed );
	$answers['shape']['radius']   = starter_design_ask( 'Corners?', Design\str( $d, 'shape.radius', 'soft' ), Design\CHOICES['radius'], $guessed );
	$answers['shape']['shadow']   = starter_design_ask( 'Shadows?', Design\str( $d, 'shape.shadow', 'soft' ), Design\CHOICES['shadow'], $guessed );
	$answers['shape']['button']   = starter_design_ask( 'Buttons?', Design\str( $d, 'shape.button', 'solid' ), Design\CHOICES['button'], $guessed );
	$answers['header']['action']  = 'yes' === starter_design_ask( 'Put the main action button in the header?', ! empty( $d['header']['action'] ) ? 'yes' : 'no', [ 'yes', 'no' ], $guessed );

	echo "\nThe concept: the site's visual idea, drawn from the trade, and the moves that carry it.\n";
	$answers['concept']['idea'] = starter_design_ask( 'The idea, in one sentence (a letterpress studio: "a printer\'s specimen sheet")?', '', null, $guessed );
	$name_of                    = static fn ( string $words ): string => trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $words ) ), '-' );
	$answers['header']['block'] = $name_of( starter_design_ask( 'The header block this site writes (folder name, e.g. masthead)?', 'masthead', null, $guessed ) );
	$answers['footer']['block'] = $name_of( starter_design_ask( 'The footer block this site writes (folder name, e.g. colophon)?', 'colophon', null, $guessed ) );

	$arc                     = starter_design_ask( 'Home page arc?', Design\str( $d, 'home.arc', 'story' ), array_map( 'strval', array_keys( $arcs ) ), $guessed );
	$answers['home']['arc']  = $arc;
	$entries                 = (array) ( $arcs[ $arc ]['entries'] ?? [] );
	echo "\nThe $arc arc has these sections. Each is a block you will write for this site.\n";
	foreach ( $entries as $i => $entry ) {
		echo '  ' . ( $i + 1 ) . '. ' . Design\str( (array) $entry, 'id' ) . ': ' . Design\str( (array) $entry, 'job' ) . "\n";
	}
	foreach ( $entries as $i => $entry ) {
		$entries[ $i ]['job']   = starter_design_ask( 'Section ' . ( $i + 1 ) . ', in this site\'s terms (what a visitor comes away with)?', '', null, $guessed );
		$entries[ $i ]['block'] = $name_of( starter_design_ask( 'Section ' . ( $i + 1 ) . ', the block\'s folder name (e.g. menu-by-course)?', '', null, $guessed ) );
	}
	$answers['home']['entries'] = $entries;

	echo "\nThree to six moves. Each is something a visitor sees, where, and the block that carries it.\nWhere is: header, footer, or home#<section id> (" . implode( ', ', array_map( static fn ( $e ): string => Design\str( (array) $e, 'id' ), $entries ) ) . ").\n";
	for ( $n = 1; $n <= 6; $n++ ) {
		$what = starter_design_ask( "Move $n: what does a visitor see?" . ( $n > 3 ? ' (Enter "done" to stop.)' : '' ), $n > 3 ? 'done' : '', null, $guessed );
		if ( 'done' === $what ) {
			array_pop( $guessed );
			break;
		}
		$answers['concept']['moves'][] = [
			'what'  => $what,
			'where' => starter_design_ask( "Move $n: where?", '', null, $guessed ),
			'block' => $name_of( starter_design_ask( "Move $n: the block that carries it?", '', null, $guessed ) ),
		];
	}

	$titles           = starter_design_ask( 'Other pages, comma-separated (e.g. Menu, About, Visit)?', 'About, Contact', null, $guessed );
	$answers['pages'] = [];
	foreach ( array_filter( array_map( 'trim', explode( ',', $titles ) ) ) as $title ) {
		$answers['pages'][] = [
			'slug'    => trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $title ) ), '-' ),
			'title'   => $title,
			'purpose' => starter_design_ask( "What is the $title page for?", '', null, $guessed ),
		];
	}
	if ( $answers['pages'] ) {
		$answers['inner'] = [
			'title' => $name_of( starter_design_ask( 'The block for the title at the top of every inner page (folder name)?', Design\FRAME['title'], null, $guessed ) ),
			'body'  => $name_of( starter_design_ask( 'The block for the column an inner page\'s words sit in (folder name)?', Design\FRAME['body'], null, $guessed ) ),
		];
	}
	$answers['imagery']['kind'] = starter_design_ask( 'Imagery?', 'photography', Design\CHOICES['imagery'], $guessed );
	$answers['voice']           = starter_design_ask( 'How does the site speak?', Design\str( $d, 'voice' ), null, $guessed );
	$answers['assumptions']     = $guessed;

	$seed = starter_design_seed( $answers, $directions, $arcs );
	if ( '' !== $scaffold_home ) {
		$seed['scaffold'] = [ 'home' => $scaffold_home ];
	}
	file_put_contents( "$root/design.json", Design\json( $seed ) . "\n" );
	echo "\nWrote design.json.\n";
}

// --- Apply ------------------------------------------------------------------------

$catalogue = starter_design_catalogue( $catalogue, $seed );
$problems  = Design\problems( $seed, $directions, $catalogue );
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

// 2b. What the deploy needs from the seed, in a file the release zip
// carries (design.json is the brief and stays out of it): the site's title.
if ( 'set' === Design\str( $seed, 'status' ) && '' !== Design\str( $seed, 'site.name' ) ) {
	file_put_contents( "$root/scripts/deploy.json", Design\json( [ 'site_title' => Design\str( $seed, 'site.name' ) ] ) . "\n" );
}

// 3. tailwind.css follows theme.json.
file_put_contents( "$root/tailwind.css", Starter\Tokens\stylesheet( Starter\Tokens\read( "$root/theme.json" ) ) );

// 4. Reference blocks the seed reuses unchanged come back from reference/,
// with the components they render.
$is_starter = 'boilerplate' === Design\str( $seed, 'status' );
$designed   = 'set' === Design\str( $seed, 'status' );
$reuse      = Design\get( $seed, 'reuse' );
$reuse      = is_array( $reuse ) ? array_map( 'strval', array_keys( $reuse ) ) : [];
if ( $designed ) {
	foreach ( $reuse as $block ) {
		foreach ( array_merge( [ $block ], Design\NEEDS[ $block ] ?? [] ) as $folder ) {
			if ( is_dir( "$root/blockstudio/$folder" ) ) {
				continue;
			}
			if ( ! is_dir( "$root/reference/blockstudio/$folder" ) ) {
				$todo[] = "reuse.$block: neither blockstudio/$folder/ nor reference/blockstudio/$folder/ exists. Restore it from the boilerplate.";
				continue;
			}
			rename( "$root/reference/blockstudio/$folder", "$root/blockstudio/$folder" );
			echo "Brought blockstudio/$folder/ back from reference/ (reuse.$block).\n";
		}
	}
}

// 5. Header and footer parts. A designed site's parts place the blocks the
// seed names; the boilerplate's (and an adopted theme's) keep the boilerplate's
// blocks and take only their layout.
$action      = Design\get( $seed, 'site.action' );
$action_json = is_array( $action ) && '' !== Design\str( $action, 'url' ) ? (string) json_encode(
	[
		'url'   => Design\str( $action, 'url' ),
		'title' => Design\str( $action, 'label', Design\str( $action, 'url' ) ),
	],
	JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_APOS
) : '';

$header_block = $designed ? Design\str( $seed, 'header.block' ) : 'site-header';
$footer_block = $designed ? Design\str( $seed, 'footer.block' ) : 'site-footer';

$header = (string) file_get_contents( "$root/parts/header/index.php" );
if ( ! in_array( $header_block, Design\placed( $header, $ns ), true ) ) {
	$header = "<bs:$ns-$header_block />\n";
}
if ( 'site-header' === $header_block ) {
	$header = Design\set_attribute( $header, "bs:$ns-site-header", 'layout', Design\str( $seed, 'header.layout', 'bar' ) );
	if ( ! empty( $seed['header']['action'] ) && '' !== $action_json && ! preg_match( '/\saction=/', $header ) ) {
		$header = Design\set_attribute( $header, "bs:$ns-site-header", 'action', $action_json );
	}
}
file_put_contents( "$root/parts/header/index.php", $header );

$footer = (string) file_get_contents( "$root/parts/footer/index.php" );
if ( ! in_array( $footer_block, Design\placed( $footer, $ns ), true ) ) {
	$footer = "<bs:$ns-$footer_block />\n";
}
if ( 'site-footer' === $footer_block ) {
	$footer = Design\set_attribute( $footer, "bs:$ns-site-footer", 'layout', Design\str( $seed, 'footer.layout', 'compact' ) );
	if ( 'statement' === Design\str( $seed, 'footer.layout' ) ) {
		if ( '' !== Design\str( $seed, 'footer.statement' ) && ! preg_match( '/\sstatement=/', $footer ) ) {
			$footer = Design\set_attribute( $footer, "bs:$ns-site-footer", 'statement', htmlspecialchars( Design\str( $seed, 'footer.statement' ), ENT_QUOTES ) );
		}
		if ( '' !== $action_json && ! preg_match( '/\saction=/', $footer ) ) {
			$footer = Design\set_attribute( $footer, "bs:$ns-site-footer", 'action', $action_json );
		}
	}
}
file_put_contents( "$root/parts/footer/index.php", $footer );
echo "Header: $header_block" . ( 'site-header' === $header_block ? ' (' . Design\str( $seed, 'header.layout', 'bar' ) . ')' : '' ) . ". Footer: $footer_block" . ( 'site-footer' === $footer_block ? ' (' . Design\str( $seed, 'footer.layout', 'compact' ) . ')' : '' ) . ".\n";

// 6. A stub for each block the seed names and nobody has written yet, so the
// theme loads and the checks can run while the site is being designed. A stub
// says what the block is for and nothing about how it looks.
$named = [];
if ( $designed ) {
	$named[ $header_block ] = 'The site header: the brand, the way around the site' . ( ! empty( $seed['header']['action'] ) ? ', and the main action (its link carries data-header-action)' : '' ) . '. The links sit in a named <nav>; a folded menu is a <details> or a button with aria-expanded, and Escape closes it and returns focus' . ( 'light-dark' === Design\str( $seed, 'palette.scheme', 'light-dark' ) ? '; the theme-toggle component goes here or in the footer' : '' ) . '.';
	$named[ $footer_block ] = 'The site footer.';
	foreach ( (array) Design\get( $seed, 'home.entries' ) as $entry ) {
		$named[ Design\str( (array) $entry, 'block' ) ] = Design\str( (array) $entry, 'job' );
	}
	foreach ( (array) Design\get( $seed, 'concept.moves' ) as $move ) {
		$block = Design\str( (array) $move, 'block' );
		$named[ $block ] = rtrim( $named[ $block ] ?? '', ' ' ) . ( isset( $named[ $block ] ) ? ' ' : '' ) . 'Carries the move: ' . Design\str( (array) $move, 'what' ) . '.';
	}
}
// The frame of the inner pages. Their stubs already do their job (print the
// title as the h1, hold the page's words), so a scaffolded page reads as a
// page from the first run.
$inner_title = $designed ? Design\str( $seed, 'inner.title' ) : '';
$inner_body  = $designed ? Design\str( $seed, 'inner.body' ) : '';
if ( '' !== $inner_title ) {
	$named[ $inner_title ] = rtrim( 'The top of every inner page: the page\'s title as its h1, set the way this site sets a title. ' . ( $named[ $inner_title ] ?? '' ) );
}
if ( '' !== $inner_body ) {
	$named[ $inner_body ] = rtrim( 'The column an inner page\'s words sit in: the measure, the margins and the type of running text on this site. ' . ( $named[ $inner_body ] ?? '' ) );
}
foreach ( $named as $block => $job ) {
	if ( in_array( $block, Design\REFERENCE, true ) || in_array( $block, Design\STRUCTURAL, true ) || is_dir( "$root/blockstudio/$block" ) ) {
		continue;
	}
	mkdir( "$root/blockstudio/$block", 0777, true );
	file_put_contents(
		"$root/blockstudio/$block/block.json",
		Design\json(
			[
				'$schema'     => 'https://blockstudio.dev/schema/block',
				'name'        => "$ns/$block",
				'title'       => ucfirst( str_replace( '-', ' ', $block ) ),
				'category'    => $ns,
				'icon'        => 'block-default',
				'description' => $job,
				'supports'    => [ 'html' => false ],
				'blockstudio' => [
					'attributes' => $block === $inner_title ? [
						[
							'id'      => 'title',
							'type'    => 'text',
							'label'   => 'Title',
							'help'    => 'Left empty, the page\'s own title.',
							'default' => '',
						],
					] : [],
				],
			]
		) . "\n"
	);
	$words = '[design: ' . str_replace( [ '*/', "'" ], [ '', '’' ], $job ) . ']';
	$body  = "\t<p><?php echo esc_html( '$words' ); ?></p>\n";
	if ( $block === $inner_title ) {
		$body = "\t<h1><?php echo esc_html( '' !== \\" . ucfirst( $ns ) . "\\Blocks\\text( \$a, 'title' ) ? \\" . ucfirst( $ns ) . "\\Blocks\\text( \$a, 'title' ) : get_the_title() ); ?></h1>\n$body";
	} elseif ( $block === $inner_body ) {
		$body .= "\t<InnerBlocks />\n";
	}
	file_put_contents(
		"$root/blockstudio/$block/index.php",
		"<?php\n/**\n * " . ucfirst( $ns ) . "/$block: a stub from `composer design`.\n *\n * " . wordwrap( str_replace( '*/', '', $job ), 72, "\n * " ) . "\n *\n * Design this block for this site, from the concept in design.json. Read\n * docs/methods.md; the blocks in reference/ show the methods at work. The\n * look is this site's own.\n * The check fails while the [design: ...] line below is still here.\n *\n * @package blockstudio-theme\n */\n\ndefined( 'ABSPATH' ) || exit;\n?>\n<div useBlockProps class=\"$ns-$block\">\n$body</div>\n"
	);
	echo "Wrote a stub: blockstudio/$block/.\n";
	$todo[] = "Design blockstudio/$block/: $job";
}

// 7. The home page: scaffolded once, in a new project, while the file is
// exactly the one the project started with. A page with the boilerplate's
// sections in the boilerplate's order can still be a page someone wrote, so
// its structure never gives leave to write over it.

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

$home_file     = "$root/pages/home/index.php";
$scaffold_home = Design\str( $seed, 'scaffold.home' );
$home_untouched = is_file( $home_file ) && '' !== $scaffold_home && hash_equals( $scaffold_home, hash( 'sha256', (string) file_get_contents( $home_file ) ) );
if ( $designed && ( ! is_file( $home_file ) || $home_untouched ) ) {
	$sections = [];
	$tones    = [ 'base', 'surface' ];
	foreach ( (array) Design\get( $seed, 'home.entries' ) as $i => $entry ) {
		$block  = Design\str( (array) $entry, 'block' );
		$markup = starter_design_section( (array) $entry, $seed, $ns, $tones[ $i % 2 ] );
		// A designed site's sections stand on their own: the boilerplate's band
		// wraps them only when the seed reuses it.
		if ( $designed && 'section' !== $block && ! in_array( 'section', $reuse, true ) ) {
			$markup = in_array( $block, Design\REFERENCE, true ) && preg_match( '#^\s*(<bs:' . preg_quote( "$ns-$block", '#' ) . '\b.*/>)\s*$#m', $markup, $inner ) ? $inner[1] : "<bs:$ns-$block />";
		}
		$sections[] = $markup;
	}
	file_put_contents( $home_file, implode( "\n", $sections ) . "\n" );
	echo "Scaffolded pages/home/index.php from the home story. Replace every [write: ...].\n";
} elseif ( ! $is_starter ) {
	echo "pages/home/index.php has been edited, or is an existing site's; left as it is. The check compares its sections to the seed: change the page and the seed together.\n";
}
if ( isset( $seed['scaffold'] ) ) {
	// Used once. From here on the home page is the site's.
	unset( $seed['scaffold'] );
	file_put_contents( "$root/design.json", Design\json( $seed ) . "\n" );
}

// 8. Pages the seed names that do not exist yet.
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
	$purpose = htmlspecialchars( rtrim( Design\str( (array) $page, 'purpose', 'what this page is for' ), '.' ), ENT_NOQUOTES );
	$framed  = '' !== $inner_title && '' !== $inner_body
		? "<bs:$ns-$inner_title title=\"" . starter_design_attr( $title ) . "\" />\n<bs:$ns-$inner_body>\n  <p>[write: $purpose.]</p>\n</bs:$ns-$inner_body>\n<p>[write: a section designed for this page, or one shared from the home page, in place of this line; or mark the page plain in design.json and delete it.]</p>\n"
		: '';
	file_put_contents(
		"$root/pages/$slug/index.php",
		'' !== $framed ? $framed : ( $designed
			? '<h1>' . htmlspecialchars( $title, ENT_NOQUOTES ) . "</h1>\n<p>[write: " . htmlspecialchars( rtrim( Design\str( (array) $page, 'purpose', 'what this page is for' ), '.' ), ENT_NOQUOTES ) . ". Open it with a block of this site's, then at least one section designed for this page or shared from the home page; or mark the page plain in design.json.]</p>\n"
			: "<bs:$ns-section tone=\"base\" space=\"l\">\n  <bs:$ns-hero heading=\"" . starter_design_attr( $title ) . '" text="' . starter_design_attr( '[write: ' . Design\str( (array) $page, 'purpose', 'what this page is for' ) . ']' ) . "\" />\n</bs:$ns-section>\n<bs:$ns-section tone=\"surface\">\n  <p>[write: the page]</p>\n</bs:$ns-section>\n" )
	);
	echo "Scaffolded pages/$slug.\n";
	$todo[] = "Link /$slug/ in inc/nav.php if it belongs in the header or footer.";
}

// 9. The stylebook shows the site's blocks under the tokens, added once: a
// section the site then keeps by hand.
$stylebook_file = "$root/pages/stylebook/index.php";
$stylebook      = $designed && is_file( $stylebook_file ) ? (string) file_get_contents( $stylebook_file ) : '';
if ( '' !== $stylebook && ! str_contains( $stylebook, "$ns-stylebook-site" ) ) {
	// The home page's opening carries that page's h1; on the stylebook it
	// would be a second one beside the page's title.
	$opening = Design\str( (array) ( array_values( (array) Design\get( $seed, 'home.entries' ) )[0] ?? [] ), 'block' );
	$shown   = [];
	foreach ( array_keys( $named ) as $block ) {
		$block = (string) $block;
		if ( ! in_array( $block, [ $header_block, $footer_block, $inner_title, $inner_body, $opening ], true ) && ! in_array( $block, Design\STRUCTURAL, true ) && ! in_array( $block, Design\REFERENCE, true ) && ! in_array( $block, $shown, true ) && is_dir( "$root/blockstudio/$block" ) ) {
			$shown[] = $block;
		}
	}
	if ( $shown ) {
		$lines = '';
		foreach ( $shown as $block ) {
			$lines .= "\n<bs:$ns-$block />";
		}
		$section = "<section class=\"$ns-stylebook-site pt-xl\" layout='{\"type\":\"constrained\"}'>\n  <h2 id=\"stylebook-site\">This site's blocks</h2>\n  <p>Each block written for this site, with the content it has when nothing is filled in.</p>\n</section>$lines\n";
		$at      = strpos( $stylebook, "<section class=\"$ns-stylebook-core" );
		file_put_contents( $stylebook_file, false === $at ? rtrim( $stylebook ) . "\n\n$section" : substr( $stylebook, 0, $at ) . "$section\n" . substr( $stylebook, $at ) );
		echo 'Added to pages/stylebook: ' . implode( ', ', $shown ) . ". Add a block written later by hand.\n";
	}
}

// 10. What is left by hand.
foreach ( (array) Design\get( $seed, 'home.entries' ) as $entry ) {
	$block = Design\str( (array) $entry, 'block' );
	if ( ! is_dir( "$root/blockstudio/$block" ) ) {
		$todo[] = "Write blockstudio/$block/ (block.json + index.php): " . Design\str( (array) $entry, 'job' );
	}
}
foreach ( (array) Design\get( $seed, 'imagery.owed' ) as $owed ) {
	$todo[] = 'Images owed by the owner: ' . ( is_string( $owed ) ? $owed : '' );
}
if ( ! $is_starter ) {
	$todo[] = 'Replace every [write: ...] in pages/ with copy in the seed\'s voice: ' . Design\str( $seed, 'voice' );
	if ( $designed ) {
		$todo[] = 'Draw the site\'s art from the concept (' . Design\str( $seed, 'concept.idea' ) . '): inline SVG that reads the palette tokens.';
	}
	$todo[] = 'Run `composer design -- --prune`, `composer agents`, then `composer check`.';
}
if ( $todo ) {
	echo "\nLeft to do:\n- " . implode( "\n- ", array_unique( $todo ) ) . "\n";
}
