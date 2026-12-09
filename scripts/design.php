<?php
/**
 * `composer design`: land a site's design once, in design.json and
 * theme.json, and set the theme up for it.
 *
 *     composer design -- --roll --brief=brief.md      start a studio: a folder outside the theme, with a random roll for each of four first screens
 *     composer design -- --more --studio=DIR          roll four more candidates into that studio, once
 *     composer design -- --pick=t2 --studio=DIR       record the owner's pick and keep the run in docs/design/studio.json
 *     composer design -- --answers=a.json --sketch=a  write docs/design/a.css, a proposal's tokens, and change nothing else
 *     composer design -- --answers=answers.json     write the seed (and the proposal's tokens) and apply it
 *     composer design -- --apply                    re-apply design.json after editing it by hand
 *     composer design -- --adopt                    write a seed for an existing theme, changing nothing
 *     composer design -- --prune                    delete font files theme.json no longer names
 *     composer design -- --baseline                 freeze the boilerplate's fingerprint (boilerplate only)
 *
 * The tool has no opinion on what a site looks like. It offers no
 * directions, palettes, fonts or page outlines to pick from: the agent
 * decides each value for the site in front of it (docs/playbook.md says
 * how), and the tool says what is missing and what fails contrast.
 *
 * An answers file is one proposal. Its `tokens` are the design's values in
 * theme.json's own shape (`settings`: the palette, the dark palette, font
 * families, sizes, spacing, corners, shadows; `styles`: the button, the
 * body text). Everything else in it is the seed: the site, the concept,
 * the header and footer blocks, the inner pages' frame, the home page's
 * sections, the pages. --answers lays the tokens over theme.json and writes
 * the rest to design.json; from then on theme.json is where a value is
 * changed. A relative --answers path is read from the folder the command
 * was typed in, symlinks included.
 *
 * A sketch is how a proposal is shown before anything is built: one static
 * HTML file per proposal in docs/design/, styled by the stylesheet --sketch
 * writes from that proposal's tokens. --apply never touches docs/design/.
 *
 * --apply places the header and footer blocks the seed names; it brings
 * back from reference/ the reference blocks the seed's `reuse` names; it
 * writes a stub for each block the seed names that does not exist yet, the
 * two that frame every inner page (`inner.title`, `inner.body`) included;
 * it creates missing pages, and scaffolds the home page only in a new
 * project whose home page is still, byte for byte, the file
 * scripts/new-project.php left (design.json `scaffold.home` holds its hash
 * until then). It never writes over a page anyone has edited; it lists the
 * site's blocks on the stylebook page, once. It writes scripts/deploy.json,
 * the one value the deploy takes from the seed (the site's title), because
 * design.json is not in the release zip, and regenerates tailwind.css.
 *
 * A studio is where first screens are drawn before anything is decided,
 * by agents that are told nothing about how this theme is built. --roll
 * draws a seed and, from it, three numeric constraints for each candidate
 * (where the headline starts, how much of the screen is a colour field,
 * how large the largest type is); it offers no style to pick. It writes a
 * folder outside the theme (--studio=DIR, or one in the system's temp
 * folder; --seed=N repeats a draw) holding the site's brief, the one page
 * docs/design/brief.md, and a folder per process: t1 to t4, `control` (the
 * page anyone would make, to be measured against) and `critic`. Each holds
 * a PROMPT.md this tool wrote. Start one agent process per folder, with
 * that folder as its working directory, so that AGENTS.md is never loaded:
 * DESIGN_AGENT is the command that does it on this machine (with the flags
 * that let it write a file without asking), and the tool prints each line.
 * Without it the run is marked `isolation: "prompt-only"`. `npm run studio`
 * (scripts/design/studio.mjs) takes the reference screenshots, renders and
 * measures the candidates and makes the contact sheet. The picked
 * candidate's seed is kept in design.json as `roll`.
 *
 * --sketch and --answers first print the release the project started from
 * (design.json `origin`) and, when GitHub has a newer one, say so: one
 * request, 3 s at most, silent on failure. DESIGN_OFFLINE=1 skips it.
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
$opts = getopt( '', [ 'answers:', 'sketch:', 'apply', 'adopt', 'prune', 'baseline', 'help', 'roll', 'more', 'brief:', 'seed:', 'studio:', 'pick:' ] );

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

// The block namespace. scripts/new-project.php rewrites this word with the project's.
$ns = 'starter';

// --- --prune ----------------------------------------------------------------

if ( isset( $opts['prune'] ) ) {
	$theme = Starter\Tokens\read( "$root/theme.json" );
	$keep  = array_map( static fn ( array $f ): string => basename( $f['path'] ), Starter\Tokens\font_files( $theme ) );
	foreach ( glob( "$root/assets/fonts/*" ) ?: [] as $file ) {
		$name = basename( $file );
		// A licence stays while a font file whose name starts the same way is kept.
		$stem = (string) preg_replace( '/[-.](OFL|LICEN[CS]E)?(\.txt|\.md)?$/i', '', $name );
		$used = in_array( $name, $keep, true ) || ( ! str_ends_with( $name, '.woff2' ) && [] !== array_filter( $keep, static fn ( string $k ): bool => '' !== $stem && str_starts_with( $k, $stem ) ) );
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
	$seed = [
		// An adopted theme keeps the look it has: the rules for a site designed
		// from a concept (status "set") do not apply to it. Its colours, fonts
		// and sizes are in theme.json and stay there.
		'status'      => 'adopted',
		'site'        => [ 'name' => '', 'business' => '', 'action' => [ 'label' => '', 'url' => '' ] ],
		'voice'       => '',
		'header'      => [ 'layout' => Design\part_layout( (string) @file_get_contents( "$root/parts/header/index.php" ), "bs:$ns-site-header", 'bar' ) ],
		'footer'      => [ 'layout' => Design\part_layout( (string) @file_get_contents( "$root/parts/footer/index.php" ), "bs:$ns-site-footer", 'compact' ) ],
		'home'        => [
			'entries' => array_map(
				static fn ( array $e ): array => array_filter( [ 'block' => $e['block'], 'layout' => $e['layout'], 'job' => '' ] ),
				Design\story( (string) @file_get_contents( "$root/pages/home/index.php" ), $ns, "$root/bs-patterns" )
			),
		],
		'pages'       => [],
		'imagery'     => [ 'kind' => 'none', 'owed' => [] ],
		'assumptions' => [ 'Adopted from the existing theme: nothing changed. Fill in site, voice and each home section\'s job.' ],
	];
	file_put_contents( "$root/design.json", Design\json( $seed ) . "\n" );
	echo "Wrote design.json from the theme as it is. theme.json is untouched.\n";
	echo "Next: fill in site, voice and each home section's job, then run `composer check`.\n";
	exit( 0 );
}

// --- The studio: --roll, --more, --pick -----------------------------------------

/**
 * One process's folder in a studio: its prompt, the site's brief, the one
 * page, and its roll when it has one.
 *
 * @param string            $studio The studio folder.
 * @param string            $id     t1, control, critic.
 * @param string            $role   designer, control or critic.
 * @param array<mixed>|null $roll   The candidate's constraints.
 */
function starter_design_studio_folder( string $studio, string $id, string $role, ?array $roll = null ): void {
	if ( ! is_dir( "$studio/$id" ) && ! mkdir( "$studio/$id", 0755, true ) ) {
		starter_design_fail( "Could not create $studio/$id." );
	}
	file_put_contents( "$studio/$id/PROMPT.md", Design\studio_prompt( $role ) );
	copy( "$studio/site.md", "$studio/$id/site.md" );
	copy( "$studio/brief.md", "$studio/$id/brief.md" );
	if ( null !== $roll ) {
		file_put_contents( "$studio/$id/roll.json", Design\json( $roll ) . "\n" );
	}
	if ( 'designer' === $role && is_file( "$studio/refs.json" ) ) {
		copy( "$studio/refs.json", "$studio/$id/refs.json" );
		foreach ( glob( "$studio/refs/*.png" ) ?: [] as $shot ) {
			if ( ! is_dir( "$studio/$id/refs" ) ) {
				mkdir( "$studio/$id/refs", 0755, true );
			}
			copy( $shot, "$studio/$id/refs/" . basename( $shot ) );
		}
	}
}

/**
 * How to start each process, printed for whoever runs the studio.
 *
 * @param string       $studio The studio folder.
 * @param list<string> $ids    The folders to start.
 */
function starter_design_studio_lines( string $studio, array $ids ): string {
	$agent = getenv( 'DESIGN_AGENT' );
	$out   = '';
	foreach ( $ids as $id ) {
		$out .= is_string( $agent ) && '' !== trim( $agent )
			? "  ( cd '" . str_replace( "'", "'\\''", "$studio/$id" ) . "' && $agent \"Read PROMPT.md and do what it says.\" )\n"
			: "  $studio/$id: a fresh agent told only \"Read PROMPT.md in $studio/$id and do what it says. Read nothing else.\"\n";
	}
	return $out;
}

if ( isset( $opts['roll'] ) ) {
	$brief = starter_design_path( isset( $opts['brief'] ) && is_string( $opts['brief'] ) ? $opts['brief'] : '' );
	if ( '' === $brief || ! is_readable( $brief ) || ! is_file( "$root/docs/design/brief.md" ) ) {
		starter_design_fail( 'Usage: composer design -- --roll --brief=FILE [--seed=N] [--studio=DIR]. FILE is the site\'s brief as the owner gave it, with the real name, headline and facts; docs/design/brief.md is the one page every designer is given.' );
	}
	$seed   = isset( $opts['seed'] ) && is_numeric( $opts['seed'] ) ? (int) $opts['seed'] : random_int( 1, 999999 );
	$studio = rtrim( isset( $opts['studio'] ) && is_string( $opts['studio'] ) ? $opts['studio'] : sys_get_temp_dir() . "/design-studio-$seed", '/' );
	if ( ! is_dir( $studio ) && ! mkdir( $studio, 0755, true ) ) {
		starter_design_fail( "Could not create the studio folder $studio." );
	}
	$studio = (string) realpath( $studio );
	if ( str_starts_with( $studio . '/', (string) realpath( $root ) . '/' ) ) {
		starter_design_fail( "The studio folder $studio is inside the theme. An agent started there is given AGENTS.md before it draws anything; choose a folder outside the theme." );
	}
	if ( is_file( "$studio/studio.json" ) ) {
		starter_design_fail( "$studio already holds a run. `--more --studio=$studio` adds a round to it; another --studio starts a new one." );
	}

	copy( $brief, "$studio/site.md" );
	copy( "$root/docs/design/brief.md", "$studio/brief.md" );
	file_put_contents( "$studio/refs.json", "[]\n" );
	$isolation  = is_string( getenv( 'DESIGN_AGENT' ) ) && '' !== trim( (string) getenv( 'DESIGN_AGENT' ) ) ? 'process' : 'prompt-only';
	$candidates = [];
	foreach ( Design\roll( $seed ) as $i => $roll ) {
		$id = 't' . ( $i + 1 );
		starter_design_studio_folder( $studio, $id, 'designer', $roll );
		$candidates[] = [
			'id'      => $id,
			'round'   => 1,
			'control' => false,
			'roll'    => $roll,
		];
	}
	starter_design_studio_folder( $studio, 'control', 'control' );
	starter_design_studio_folder( $studio, 'critic', 'critic' );
	$candidates[] = [
		'id'      => 'control',
		'round'   => 1,
		'control' => true,
	];
	file_put_contents(
		"$studio/studio.json",
		Design\json(
			[
				'seed'       => $seed,
				'isolation'  => $isolation,
				'references' => [
					'asked'  => 0,
					'loaded' => 0,
				],
				'candidates' => $candidates,
				'picked'     => null,
			]
		) . "\n"
	);

	echo "Studio: $studio (seed $seed, isolation: $isolation)\n\n";
	echo "1. References, before anyone draws. Find five real ones (at most two from the trade that are not a business's own site, such as a manual, a standard or a supplier's catalogue; two from unrelated fields; one purely typographic or abstract). Never another business in this trade: a competitor's site is not a reference. List them in $studio/refs.json as\n   [ { \"id\": \"r1\", \"url\": \"a specific page or image\", \"offers\": \"...\", \"take\": \"...\", \"leave\": \"...\" } ]\n   then: npm run studio -- refs $studio\n   Each designer is handed a different two, so one reference cannot become every candidate's picture, and the critic is handed all of them.\n\n";
	echo "2. Draw. One process per folder, none seeing another:\n" . starter_design_studio_lines( $studio, [ 't1', 't2', 't3', 't4', 'control' ] ) . "\n";
	echo "3. Measure: npm run studio -- render $studio\n   It cuts what fails contrast, scrolls sideways on a phone or hides the action, writes $studio/contact-sheet.png for the owner and the pairs the critic sees.\n\n";
	echo "4. Judge:\n" . starter_design_studio_lines( $studio, [ 'critic' ] ) . "   then `npm run studio -- render $studio` again to put the verdicts on the contact sheet. A candidate the critic sends to `refine` goes back to its designer (step 5) and then to the critic once more.\n\n";
	echo "5. Refine each survivor, and each candidate sent to refine, in its own folder (render writes REFINE.md there), at most two rounds, rendering after each.\n";
	if ( 'prompt-only' === $isolation ) {
		echo "\nDESIGN_AGENT is not set, so the designers are kept apart by instruction only and the record says so. Set it to the command that starts a headless agent here (with the flags that let it write files without asking) for a blind run.\n";
	}
	exit( 0 );
}

if ( isset( $opts['more'] ) || isset( $opts['pick'] ) ) {
	$studio = rtrim( isset( $opts['studio'] ) && is_string( $opts['studio'] ) ? $opts['studio'] : '', '/' );
	if ( '' === $studio || ! is_file( "$studio/studio.json" ) ) {
		starter_design_fail( 'Give the studio folder `composer design -- --roll` printed: --studio=DIR. No studio.json at ' . ( '' === $studio ? '(none given)' : $studio ) . '.' );
	}
	$run = starter_design_read( "$studio/studio.json" );

	// The candidates drawn so far, by id, with the round each came in.
	$drawn = [];
	foreach ( (array) Design\get( $run, 'candidates' ) as $candidate ) {
		if ( is_array( $candidate ) && '' !== Design\str( $candidate, 'id' ) && true !== ( $candidate['control'] ?? false ) ) {
			$drawn[ Design\str( $candidate, 'id' ) ] = is_int( $candidate['round'] ?? null ) ? $candidate['round'] : 1;
		}
	}
	$run_seed = Design\get( $run, 'seed' );
	if ( ! is_int( $run_seed ) || ! $drawn ) {
		starter_design_fail( "$studio/studio.json holds no seed or no candidates. Start again with `composer design -- --roll`." );
	}

	if ( isset( $opts['more'] ) ) {
		if ( max( $drawn ) > 1 ) {
			starter_design_fail( 'This studio has had its second round. Two rounds that give fewer than two designs worth choosing is a result: tell the owner, with the contact sheet.' );
		}
		$list = (array) Design\get( $run, 'candidates' );
		$ids  = [];
		foreach ( Design\roll( $run_seed + 1 ) as $i => $roll ) {
			$id = 't' . ( count( $drawn ) + $i + 1 );
			starter_design_studio_folder( $studio, $id, 'designer', $roll );
			$list[] = [
				'id'      => $id,
				'round'   => 2,
				'control' => false,
				'roll'    => $roll,
			];
			$ids[]  = $id;
		}
		$run['candidates'] = $list;
		file_put_contents( "$studio/studio.json", Design\json( $run ) . "\n" );
		echo "Second round, four more:\n" . starter_design_studio_lines( $studio, $ids ) . "Then render and judge again.\n";
		exit( 0 );
	}

	$pick = is_string( $opts['pick'] ) ? $opts['pick'] : '';
	if ( ! isset( $drawn[ $pick ] ) ) {
		starter_design_fail( "No candidate `$pick` in $studio/studio.json. The control cannot be picked." );
	}
	$run['picked'] = $pick;
	if ( ! is_dir( "$root/docs/design" ) ) {
		mkdir( "$root/docs/design", 0755, true );
	}
	file_put_contents( "$studio/studio.json", Design\json( $run ) . "\n" );
	file_put_contents( "$root/docs/design/studio.json", Design\json( $run ) . "\n" );
	echo "Picked $pick. The run is kept in docs/design/studio.json (not in the release zip), and the next `--answers` records the roll in design.json.\n";
	exit( 0 );
}

// --- Building a seed ------------------------------------------------------------

/**
 * The seed from one proposal's answers: everything but its tokens, which
 * go to theme.json. Nothing is filled in from a preset; the two blocks
 * that frame the inner pages get their default names, because --apply
 * must stub and place them.
 *
 * @param array<mixed> $answers One proposal.
 * @return array<mixed>
 */
function starter_design_seed( array $answers ): array {
	$seed           = $answers;
	$seed['status'] = 'set';
	unset( $seed['tokens'] );

	$inner_pages = array_filter( (array) Design\get( $seed, 'pages' ), static fn ( $page ): bool => is_array( $page ) && ! in_array( Design\str( $page, 'slug' ), Design\UNJUDGED_PAGES, true ) );
	if ( $inner_pages && ! array_key_exists( 'inner', $answers ) ) {
		$seed['inner'] = Design\FRAME;
	}

	$order = [ 'status', 'origin', 'roll', 'site', 'concept', 'voice', 'header', 'footer', 'inner', 'reuse', 'cta_tone', 'home', 'pages', 'imagery', 'assumptions' ];
	$out   = [];
	foreach ( $order as $key ) {
		if ( array_key_exists( $key, $seed ) ) {
			$out[ $key ] = $seed[ $key ];
		}
	}
	return $out + $seed;
}

/**
 * theme.json with a proposal's tokens laid over it, or the reasons it
 * cannot be: a missing name, or a pair below its contrast floor.
 *
 * @param array<mixed> $theme   theme.json.
 * @param array<mixed> $answers One proposal.
 * @param string       $root    Theme folder.
 * @return array{0: array<mixed>, 1: list<string>}
 */
function starter_design_tokens( array $theme, array $answers, string $root ): array {
	$tokens = Design\get( $answers, 'tokens' );
	if ( ! is_array( $tokens ) || [] === $tokens ) {
		return [ $theme, [ 'The answers file has no `tokens`: the design\'s colours, fonts, sizes, spacing, corners and shadows, in theme.json\'s own shape (docs/playbook.md, "Decide the tokens"). Nothing is filled in for a site.' ] ];
	}
	$unknown = array_diff( array_keys( $tokens ), [ 'settings', 'styles' ] );
	if ( $unknown ) {
		return [ $theme, [ '`tokens` takes `settings` and `styles`, as theme.json spells them; it has: ' . implode( ', ', array_map( 'strval', $unknown ) ) . '.' ] ];
	}
	$theme    = Design\overlay( $theme, $tokens );
	$problems = Design\token_problems( $theme, $root );
	foreach ( Starter\Tokens\contrast_report( $theme ) as $row ) {
		if ( ! $row['ok'] ) {
			$problems[] = sprintf( '%s scheme: %s on %s is %s:1, needs %s:1. Change one of the two colours.', $row['scheme'], $row['fg'], $row['bg'], null === $row['ratio'] ? 'not measurable' : number_format( (float) $row['ratio'], 2 ), $row['min'] );
		}
	}
	return [ $theme, $problems ];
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

/**
 * Say which release of the boilerplate this project started from, and
 * whether a newer one has been published since: design.json `origin`,
 * written by scripts/new-project.php. A proposal sketched to old rules only
 * meets the new ones at the end, so this is said before the work. Best
 * effort: one request with a short timeout, nothing said when it fails,
 * and none at all with DESIGN_OFFLINE set (the tests set it).
 */
function starter_design_origin( string $root ): void {
	$seed    = is_file( "$root/design.json" ) ? starter_design_read( "$root/design.json" ) : [];
	$repo    = Design\str( $seed, 'origin.repo' );
	$version = Design\str( $seed, 'origin.version' );
	if ( '' === $repo || '' === $version || ! preg_match( '#^[A-Za-z0-9-]+/[A-Za-z0-9._-]+$#', $repo ) ) {
		return;
	}
	echo "Started from $repo $version.\n";
	if ( '' !== (string) getenv( 'DESIGN_OFFLINE' ) ) {
		return;
	}
	$context = stream_context_create(
		[
			'http' => [
				'timeout'       => 3,
				'ignore_errors' => true,
				'header'        => "User-Agent: theme-design-tool\r\nAccept: application/vnd.github+json\r\n",
			],
		]
	);
	$body   = @file_get_contents( "https://api.github.com/repos/$repo/releases/latest", false, $context );
	$latest = is_string( $body ) ? ltrim( Design\str( (array) json_decode( $body, true ), 'tag_name' ), 'v' ) : '';
	if ( '' !== $latest && preg_match( '/^\d+(\.\d+)*$/', $latest ) && version_compare( $latest, $version, '>' ) ) {
		echo "A newer release is out: $latest. Its changelog may change what a proposal must hold; read it before sketching, and bring the changes into this project first (https://github.com/$repo/releases).\n";
	}
}

// --- --sketch -----------------------------------------------------------------

if ( isset( $opts['sketch'] ) ) {
	$sketch = (string) $opts['sketch'];
	if ( ! isset( $opts['answers'] ) || ! preg_match( '/^[a-z0-9][a-z0-9-]*$/', $sketch ) ) {
		starter_design_fail( 'Usage: composer design -- --answers=FILE --sketch=NAME (NAME in lowercase, e.g. a or b). It writes docs/design/NAME.css from that proposal and changes nothing else.' );
	}
	starter_design_origin( $root );
	$answers            = starter_design_read( starter_design_path( (string) $opts['answers'] ) );
	$seed               = starter_design_seed( $answers );
	[ $theme, $problems ] = starter_design_tokens( Starter\Tokens\read( "$root/theme.json" ), $answers, $root );
	if ( $problems ) {
		starter_design_fail( "The proposal's tokens are not complete yet:\n- " . implode( "\n- ", $problems ) );
	}
	@mkdir( "$root/docs/design", 0777, true );
	file_put_contents( "$root/docs/design/$sketch.css", Design\sketch_css( $theme, '../../assets/fonts' ) );
	echo "Wrote docs/design/$sketch.css (this proposal's tokens as CSS variables). theme.json and design.json are unchanged.\n";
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
			"<!doctype html>\n<html lang=\"en\">\n<head>\n<meta charset=\"utf-8\">\n<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n<title>$title</title>\n<link rel=\"stylesheet\" href=\"$sketch.css\">\n<style>\n/* This proposal's own CSS. Every value comes from $sketch.css. */\n:root {\n\t--base: var(--wp--preset--color--base);\n\t--surface: var(--wp--preset--color--surface);\n\t--ink: var(--wp--preset--color--contrast);\n\t--muted: var(--wp--preset--color--muted);\n\t--line: var(--wp--preset--color--line);\n\t--primary: var(--wp--preset--color--primary);\n\t--on-primary: var(--wp--preset--color--on-primary);\n\t--accent: var(--wp--preset--color--accent);\n\t--on-accent: var(--wp--preset--color--on-accent);\n\t--display: var(--wp--preset--font-family--display);\n\t--sans: var(--wp--preset--font-family--sans);\n\t--mono: var(--wp--preset--font-family--mono); /* code, not labels */\n\t--s: var(--wp--preset--spacing--s);\n\t--m: var(--wp--preset--spacing--m);\n\t--l: var(--wp--preset--spacing--l);\n\t--xl: var(--wp--preset--spacing--xl);\n}\n* { box-sizing: border-box; }\nhtml { overflow-x: clip; }\nbody { margin: 0; background: var(--base); color: var(--ink); font-family: var(--sans); font-size: var(--wp--preset--font-size--medium); line-height: 1.6; }\na { color: inherit; }\n</style>\n</head>\n<body>\n<!-- The header, the opening and one home section, with the art, as this proposal would build them, and below them the top of the inner page a move is on. Static HTML: none of it is the theme. Draw each move below that is in the header, on the home page or on that inner page, the layout move as the page is laid out, and the headline with what carries the concept on the first screen at both widths. -->\n$moves</body>\n</html>\n"
		);
		echo "Wrote docs/design/$sketch.html with the token names, a reset and the concept's moves as comments: draw the header, the opening, one home section and the top of the inner page a move is on, with the art, and look at it at desktop and phone width.\n";
	}
	exit( 0 );
}

// The hash of the home page a new project started with, and the release it
// started from, carried from the seed that is about to be rewritten into
// the one that replaces it.
$previous      = is_file( "$root/design.json" ) ? starter_design_read( "$root/design.json" ) : [];
$scaffold_home = Design\str( $previous, 'scaffold.home' );

$theme = Starter\Tokens\read( "$root/theme.json" );

if ( isset( $opts['answers'] ) ) {
	starter_design_origin( $root );
	$answers = starter_design_read( starter_design_path( (string) $opts['answers'] ) );
	if ( ! isset( $answers['origin'] ) && is_array( $previous['origin'] ?? null ) ) {
		$answers['origin'] = $previous['origin'];
	}
	// The roll the picked design came from: from the answers, else the seed
	// being replaced, else the studio run kept when the owner picked.
	if ( ! isset( $answers['roll'] ) ) {
		$kept = is_file( "$root/docs/design/studio.json" ) ? starter_design_read( "$root/docs/design/studio.json" ) : [];
		if ( is_array( $previous['roll'] ?? null ) ) {
			$answers['roll'] = $previous['roll'];
		} elseif ( is_int( $kept['seed'] ?? null ) && is_string( $kept['picked'] ?? null ) ) {
			$answers['roll'] = [
				'seed'      => $kept['seed'],
				'candidate' => $kept['picked'],
			];
		}
	}
	$seed = starter_design_seed( $answers );
	if ( '' !== $scaffold_home ) {
		$seed['scaffold'] = [ 'home' => $scaffold_home ];
	}
	// The whole proposal is checked before anything is written: the seed,
	// then its tokens laid over theme.json.
	$problems               = Design\problems( $seed );
	[ $theme, $token_problems ] = starter_design_tokens( $theme, $answers, $root );
	$problems               = array_merge( $problems, $token_problems );
	if ( $problems ) {
		starter_design_fail( "The answers cannot be applied yet:\n- " . implode( "\n- ", $problems ) );
	}
	file_put_contents( "$root/design.json", Design\json( $seed ) . "\n" );
	file_put_contents( "$root/theme.json", Design\json( $theme ) . "\n" );
	echo "Wrote design.json, and the proposal's tokens to theme.json. From here a value is changed in theme.json.\n";
} elseif ( isset( $opts['apply'] ) ) {
	$seed = starter_design_read( "$root/design.json" );
	// A seed from before 0.10.0 carried the look as settings to derive from.
	// The values it produced are in theme.json already, so the keys go.
	$old = array_intersect( [ 'direction', 'palette', 'type', 'rhythm', 'shape', 'motif' ], array_keys( $seed ) );
	if ( $old ) {
		$seed = array_diff_key( $seed, array_flip( $old ) );
		file_put_contents( "$root/design.json", Design\json( $seed ) . "\n" );
		echo 'Removed from design.json: ' . implode( ', ', $old ) . ". The seed no longer holds colours, fonts or sizes; theme.json keeps the ones it has.\n";
	}
} else {
	starter_design_fail( "Nothing to do. `composer design -- --help` lists the commands; docs/playbook.md says how a design is decided.\n" );
}

// --- Apply ------------------------------------------------------------------------

$problems = Design\problems( $seed );
if ( $problems ) {
	starter_design_fail( "design.json cannot be applied yet:\n- " . implode( "\n- ", $problems ) );
}
if ( 'adopted' !== Design\str( $seed, 'status' ) ) {
	$problems = Design\token_problems( $theme, $root );
	if ( $problems ) {
		starter_design_fail( "theme.json is not complete:\n- " . implode( "\n- ", $problems ) );
	}
}

$todo = [];
foreach ( Design\cautions( $seed ) as $caution ) {
	echo "  warning: $caution\n";
}

// 2b. What the deploy and the running site need from the seed, in files the
// release zip carries (design.json is the brief and stays out of it): the
// site's title for the deploy, and how people get in touch for the blocks
// (site.json, read through Starter\Site\contact()).
if ( 'set' === Design\str( $seed, 'status' ) && '' !== Design\str( $seed, 'site.name' ) ) {
	file_put_contents( "$root/scripts/deploy.json", Design\json( [ 'site_title' => Design\str( $seed, 'site.name' ) ] ) . "\n" );
}
if ( 'set' === Design\str( $seed, 'status' ) && is_array( Design\get( $seed, 'site.contact' ) ) ) {
	file_put_contents( "$root/site.json", Design\json( [ 'contact' => Design\site_contact( $seed ) ] ) . "\n" );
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
	$named[ $header_block ] = 'The site header: the brand, the way around the site' . ( ! empty( $seed['header']['action'] ) ? ', and the main action (its link carries data-header-action)' : '' ) . '. The links sit in a named <nav>; a folded menu is a <details> or a button with aria-expanded, and Escape closes it and returns focus' . ( 'light-dark' === Starter\Tokens\scheme( $theme ) ? '; the theme-toggle component goes here or in the footer' : '' ) . '.';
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
	// The blocks of the concept's moves on this page go in it; otherwise a
	// line asks for a section.
	$moved = '';
	foreach ( (array) Design\get( $seed, 'concept.moves' ) as $move ) {
		if ( Design\str( (array) $move, 'where' ) === $slug && '' !== Design\str( (array) $move, 'block' ) ) {
			$moved .= '<bs:' . $ns . '-' . Design\str( (array) $move, 'block' ) . " />\n";
		}
	}
	$framed = '' !== $inner_title && '' !== $inner_body
		? "<bs:$ns-$inner_title title=\"" . starter_design_attr( $title ) . "\" />\n<bs:$ns-$inner_body>\n  <p>[write: $purpose.]</p>\n</bs:$ns-$inner_body>\n" . ( '' !== $moved ? $moved : "<p>[write: a section designed for this page, or one shared from the home page, in place of this line; or mark the page plain in design.json and delete it.]</p>\n" )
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
