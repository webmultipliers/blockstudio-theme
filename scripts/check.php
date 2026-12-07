<?php
/**
 * Theme rules that no other tool checks. Run from anywhere:
 *
 *     php scripts/check.php
 *
 * Each rule exists because breaking it once cost a production site something,
 * and nothing failed loudly at the time. docs/lessons.md has the stories.
 * Blockstudio's PHPStan covers fields, block tags and schemas; PHPCS covers
 * PHP style. This covers the rest, and needs only PHP.
 *
 * @package blockstudio-theme
 */

// A command-line tool. On a host that deploys the repository, this file is
// reachable over the web too; it must do nothing there.
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

// Not loaded by WordPress; inc/tokens.php only needs the guard satisfied.
define( 'ABSPATH', __DIR__ . '/' );
define( 'STARTER_PATH', dirname( __DIR__ ) );
require STARTER_PATH . '/inc/tokens.php';

$root   = dirname( __DIR__ );
$errors = [];
$fail   = static function ( string $file, string $message ) use ( &$errors, $root ): void {
	$errors[] = ltrim( str_replace( $root, '', $file ), '/' ) . ': ' . $message;
};

/**
 * Files under the theme matching a regex on the relative path, minus
 * dependencies, caches and build output.
 *
 * @return list<string>
 */
$files = static function ( string $pattern ) use ( $root ): array {
	$out = [];
	$it  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );

	foreach ( $it as $file ) {
		$rel = ltrim( str_replace( $root, '', $file->getPathname() ), '/' );

		if ( preg_match( '#(^|/)(\.git|vendor|node_modules|_dist|cache|test-results|playwright-report)/#', $rel ) ) {
			continue;
		}

		if ( preg_match( $pattern, $rel ) ) {
			$out[] = $file->getPathname();
		}
	}

	sort( $out );
	return $out;
};

$json = static function ( string $path ) {
	return json_decode( (string) file_get_contents( $path ), true );
};

// 1. Every JSON file parses.
foreach ( $files( '#\.json$#' ) as $path ) {
	json_decode( (string) file_get_contents( $path ) );
	if ( JSON_ERROR_NONE !== json_last_error() ) {
		$fail( $path, 'invalid JSON: ' . json_last_error_msg() );
	}
}

// 2. Blocks: a "blockstudio" object, a template, the theme namespace, and the folder name.
$ns         = 'starter';
$blocks     = [];
$components = [];

foreach ( $files( '#^blockstudio/.+/block\.json$#' ) as $path ) {
	$data = $json( $path );
	$name = is_array( $data ) ? (string) ( $data['name'] ?? '' ) : '';
	$dir  = dirname( $path );

	if ( ! is_array( $data['blockstudio'] ?? null ) ) {
		$fail( $path, 'no "blockstudio" object. Without it the block registers as static and renders nothing. Add "blockstudio": {"attributes": []}.' );
	} elseif ( ! empty( $data['blockstudio']['component'] ) ) {
		$components[ $name ] = true;
	}

	if ( ! glob( $dir . '/index.{php,twig,blade.php}', GLOB_BRACE ) ) {
		$fail( $path, 'no index.php (or .twig, .blade.php) template beside it.' );
	}

	if ( ! str_starts_with( $name, $ns . '/' ) ) {
		$fail( $path, "block name \"$name\" is outside the $ns/ namespace." );
	} elseif ( substr( $name, strlen( $ns ) + 1 ) !== basename( $dir ) ) {
		$fail( $path, "block name \"$name\" does not match its folder \"" . basename( $dir ) . '". Keep them equal so a tag finds its file.' );
	}

	$blocks[ $name ] = $path;
}

// 3. No block name is another's name plus a dash. The bs: tag parser pairs a
// tag with the first matching close tag, so </bs:x-section> would close a
// <bs:x-section-rule> and swallow the page after it.
foreach ( array_keys( $blocks ) as $a ) {
	foreach ( array_keys( $blocks ) as $b ) {
		if ( $a !== $b && str_starts_with( $b, $a . '-' ) ) {
			$fail( $blocks[ $b ], "\"$b\" starts with \"$a-\". Block tags would pair wrongly; rename one." );
		}
	}
}

// 4. A folder with global-*/admin-*/block-editor-* assets has an init*.php,
// or Blockstudio silently skips every one of them.
$asset_dirs = [];
foreach ( $files( '#^blockstudio/.*/(global|admin|block-editor)-[^/]+\.(css|scss|js)$#' ) as $path ) {
	$asset_dirs[ dirname( $path ) ] = $path;
}
foreach ( $asset_dirs as $dir => $path ) {
	if ( ! glob( $dir . '/init*.php' ) ) {
		$fail( $path, 'its folder has no init*.php, so Blockstudio will not enqueue it. Add an empty one (see blockstudio/global/init.php).' );
	}
}

// 5. Templates, parts, patterns and pages only place blocks that exist, and never a
// component: components are not registered with WordPress, so markup that is
// compiled or synced to block comments renders them as nothing.
$sources = array_merge(
	$files( '#^(templates|parts|bs-patterns)/[^/]+/index\.(php|html|twig|blade\.php)$#' ),
	$files( '#^pages/.+/index\.(php|html|twig|blade\.php)$#' )
);
foreach ( $sources as $path ) {
	$src = (string) file_get_contents( $path );
	preg_match_all( '#<bs:([a-z0-9-]+)#', $src, $tags );
	preg_match_all( '#<block\s+name=["\']([^"\']+)["\']#', $src, $named );
	$used = $named[1];

	foreach ( $tags[1] as $tag ) {
		$used[] = str_starts_with( $tag, $ns . '-' ) ? $ns . '/' . substr( $tag, strlen( $ns ) + 1 ) : 'core/' . preg_replace( '#^core-#', '', $tag );
	}

	foreach ( array_unique( $used ) as $name ) {
		if ( str_starts_with( $name, 'core/' ) ) {
			continue;
		}
		if ( ! isset( $blocks[ $name ] ) ) {
			$fail( $path, "places \"$name\", which is not a block in blockstudio/." );
		} elseif ( isset( $components[ $name ] ) ) {
			$fail( $path, "places \"$name\", a component. Components render only through bs_render_block(); here it would print nothing." );
		}
	}
}

// Templates and parts are compiled once into block markup, so words written
// in them are never translated. Text a visitor reads comes from a block.
// (Pages and patterns hold a site's own copy, so they may.)
foreach ( $files( '#^(templates|parts)/.+\.(php|html)$#' ) as $path ) {
	$words = trim( (string) preg_replace( [ '#<!--.*?-->#s', '#<[^>]*>#s' ], ' ', (string) file_get_contents( $path ) ) );
	if ( '' !== $words ) {
		$fail( $path, 'has text outside its tags ("' . mb_substr( (string) preg_replace( '/\s+/', ' ', $words ), 0, 40 ) . '"), which a translated site would still show in English. Let a block print it through __().' );
	}
}

foreach ( [ 'templates' => 'template.json', 'parts' => 'part.json', 'bs-patterns' => 'pattern.json' ] as $kind => $manifest ) {
	foreach ( glob( "$root/$kind/*", GLOB_ONLYDIR ) ?: [] as $dir ) {
		if ( ! is_file( "$dir/$manifest" ) ) {
			$fail( $dir, "no $manifest, so Blockstudio ignores this folder." );
		}
		if ( ! glob( $dir . '/index.{php,html,twig,blade.php}', GLOB_BRACE ) ) {
			$fail( $dir, 'no index source file.' );
		}
	}
}

// Pattern names are global in WordPress (Blockstudio adds `blockstudio/`),
// so they carry the theme's namespace, and the category they name is the
// theme's own (inc/setup.php registers it).
foreach ( glob( "$root/bs-patterns/*/pattern.json" ) ?: [] as $path ) {
	$pattern = (array) $json( $path );
	if ( ! str_starts_with( (string) ( $pattern['name'] ?? '' ), $ns . '-' ) ) {
		$fail( $path, "name must start with \"$ns-\"." );
	}
	if ( [ $ns ] !== ( $pattern['categories'] ?? null ) ) {
		$fail( $path, "categories must be [\"$ns\"], the theme's pattern category, so its patterns are found together." );
	}
}

// 6. templates/index.html is what makes WordPress treat this as a block theme.
if ( ! is_file( "$root/templates/index.html" ) ) {
	$fail( "$root/templates", 'templates/index.html is missing. WordPress decides wp_is_block_theme() from that file alone, before Blockstudio registers anything; without it no template in this theme is used.' );
}

// 7. One version, in three places.
preg_match( '/^\s*\*\s*Version:\s*(\S+)/m', (string) file_get_contents( "$root/style.css" ), $m_style );
preg_match( "/define\(\s*'STARTER_VERSION',\s*'([^']+)'/", (string) file_get_contents( "$root/functions.php" ), $m_const );
preg_match( '/^## (\S+)/m', (string) @file_get_contents( "$root/CHANGELOG.md" ), $m_log );
$versions = [ 'style.css' => $m_style[1] ?? '', 'STARTER_VERSION' => $m_const[1] ?? '', 'CHANGELOG.md' => $m_log[1] ?? '' ];
if ( 1 !== count( array_unique( $versions ) ) || in_array( '', $versions, true ) ) {
	$fail( "$root/style.css", 'versions disagree: ' . http_build_query( $versions, '', ', ' ) . '. Bump style.css, STARTER_VERSION and CHANGELOG.md together.' );
}

// 8. theme.json: Tailwind names that would collide, a complete dark palette,
// and every approved colour pairing at its contrast floor in both schemes.
$theme    = (array) $json( "$root/theme.json" );
$settings = (array) ( $theme['settings'] ?? [] );
$slugs    = static fn ( array $items ): array => array_map( static fn ( $i ) => (string) $i['slug'], $items );
$colors   = $slugs( (array) ( $settings['color']['palette'] ?? [] ) );
$sizes    = $slugs( (array) ( $settings['typography']['fontSizes'] ?? [] ) );
$shadows  = $slugs( (array) ( $settings['shadow']['presets'] ?? [] ) );

foreach ( [ 'font size' => $sizes, 'shadow' => $shadows ] as $kind => $list ) {
	foreach ( array_intersect( $colors, $list ) as $clash ) {
		$fail( "$root/theme.json", "\"$clash\" is both a colour and a $kind slug, so a utility like text-$clash or shadow-$clash is ambiguous. Rename one." );
	}
}

$dark = (array) ( $settings['custom']['dark'] ?? [] );
if ( [] !== $dark ) {
	foreach ( array_diff( $colors, array_keys( $dark ) ) as $missing ) {
		$fail( "$root/theme.json", "custom.dark has no \"$missing\". Give every palette colour a dark value, or the dark scheme shows the light one." );
	}
	foreach ( array_diff( array_keys( $dark ), $colors ) as $extra ) {
		$fail( "$root/theme.json", "custom.dark has \"$extra\", which is not in the palette." );
	}
}

// contrast_report() leaves out a pair it cannot read, so a typo here would
// otherwise pass without being checked.
$pairs = $settings['custom']['contrast'] ?? [];
foreach ( is_array( $pairs ) ? $pairs : [ $pairs ] as $i => $pair ) {
	if ( ! is_array( $pair ) || ! is_string( $pair[0] ?? null ) || ! is_string( $pair[1] ?? null ) || ! is_numeric( $pair[2] ?? null ) ) {
		$fail( "$root/theme.json", "custom.contrast entry $i is not [\"text-slug\", \"background-slug\", minimum ratio], so it is not checked." );
	}
}

foreach ( Starter\Tokens\contrast_report( $theme ) as $row ) {
	if ( ! $row['ok'] ) {
		$ratio = null === $row['ratio'] ? 'not measurable (unknown slug or not #hex)' : number_format( $row['ratio'], 2 ) . ':1';
		$fail( "$root/theme.json", "{$row['scheme']} scheme: {$row['fg']} on {$row['bg']} is $ratio, needs {$row['min']}:1." );
	}
}

// 9. Colour literals live only in theme.json. Everything else uses tokens, so
// a palette change and the dark scheme reach it.
foreach ( $files( '#^(blockstudio|inc|templates|parts|bs-patterns|pages)/.+\.(php|css|scss|js|html|md)$#' ) as $path ) {
	$lines = (array) file( $path );
	foreach ( $lines as $i => $line ) {
		if ( preg_match( '/(?<![&\w])#(?:[0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})\b(?![\w-])/i', (string) $line, $hit ) && ! preg_match( '/^\s*(\*|\/\/|#)/', (string) $line ) && ! str_contains( (string) $line, 'href="#' ) ) {
			$fail( $path, 'line ' . ( $i + 1 ) . ": colour literal {$hit[0]}. Use a theme.json token (var(--wp--preset--color--*) or a utility)." );
		}
	}
}

// 10. Blockstudio's scssphp blanks the whole stylesheet on @use/@forward, and
// blocks declare assets as files instead of enqueueing them.
foreach ( $files( '#\.scss$#' ) as $path ) {
	if ( preg_match( '/^\s*@(use|forward)\b/m', (string) file_get_contents( $path ) ) ) {
		$fail( $path, '@use/@forward silently produce an empty stylesheet in Blockstudio. Use @import.' );
	}
}
foreach ( $files( '#^blockstudio/.+\.php$#' ) as $path ) {
	if ( preg_match( '/\bwp_enqueue_(script|style)\s*\(/', (string) file_get_contents( $path ) ) ) {
		$fail( $path, 'enqueues an asset. Put the file beside the block (style.css, script.js) and Blockstudio loads it when the block renders.' );
	}
}

// 11. PHP that WordPress executes is guarded; markup Blockstudio parses is not PHP.
foreach ( $files( '#^(inc/.+|blockstudio/.+|functions)\.php$#' ) as $path ) {
	if ( ! str_contains( (string) file_get_contents( $path ), "defined( 'ABSPATH' ) || exit;" ) ) {
		$fail( $path, "missing defined( 'ABSPATH' ) || exit;" );
	}
}
// Tools at the top of scripts/ and tests/ sit in the theme folder, so a host
// that deploys the repository serves them over the web. Each one runs only
// from WP-CLI (the ABSPATH guard) or the command line (a PHP_SAPI check).
// tests/php/ holds PHPUnit classes and their bootstrap, which do nothing
// when requested.
foreach ( $files( '#^(scripts|tests)/[^/]+\.php$#' ) as $path ) {
	$code = (string) file_get_contents( $path );
	if ( ! str_contains( $code, "defined( 'ABSPATH' ) || exit;" ) && ! preg_match( "/'cli(-server)?' !== PHP_SAPI/", $code ) ) {
		$fail( $path, "runs when requested over the web. Start it with `if ( 'cli' !== PHP_SAPI ) { exit; }`, or `defined( 'ABSPATH' ) || exit;` for a WP-CLI eval-file script." );
	}
}
foreach ( $sources as $path ) {
	if ( str_ends_with( $path, '.php' ) && str_contains( (string) file_get_contents( $path ), '<?php' ) ) {
		$fail( $path, 'holds PHP code. Template, part, pattern and page sources are parsed as markup and never executed; put runtime logic in a block.' );
	}
}

// 12. tailwind.css is generated from theme.json. A stale file means utilities
// that compile differently from what PHPStan checked, or not at all.
if ( (string) @file_get_contents( "$root/tailwind.css" ) !== Starter\Tokens\stylesheet( $theme ) ) {
	$fail( "$root/tailwind.css", 'out of date with theme.json. Run `composer tokens` and commit tailwind.css.' );
}

// 13. Slugs WordPress would rewrite. WordPress kebab-cases preset slugs for
// custom properties (`2xl` becomes `--wp--preset--spacing--2-xl`), so the
// utility, the slug and the property would read differently.
foreach ( [ 'color.palette', 'typography.fontSizes', 'typography.fontFamilies', 'spacing.spacingSizes', 'shadow.presets' ] as $preset_path ) {
	$preset_list = Starter\Tokens\setting( $theme, ...explode( '.', $preset_path ) );
	foreach ( is_array( $preset_list ) ? $preset_list : [] as $preset ) {
		$slug = is_array( $preset ) && is_string( $preset['slug'] ?? null ) ? $preset['slug'] : '';
		if ( '' === $slug || Starter\Tokens\kebab( $slug ) !== $slug ) {
			$fail( "$root/theme.json", "$preset_path slug \"$slug\" is not lowercase words joined by dashes (WordPress would print it as \"" . Starter\Tokens\kebab( $slug ) . '"). Rename it.' );
		}
	}
}

$functions_php = (string) file_get_contents( "$root/functions.php" );

// 14. inc/ follows the bootstrap pattern: one namespace per file under the
// theme's root namespace, and nothing hooked while the file loads, so
// functions.php is the whole map of what runs.
foreach ( $files( '#^inc/.+\.php$#' ) as $path ) {
	$code = (string) file_get_contents( $path );
	if ( ! preg_match( '/^namespace Starter\\\\[A-Za-z_\\\\]+;$/m', $code ) ) {
		$fail( $path, 'declares no namespace under Starter\\. Each inc/ file is one namespace (Starter\Feature).' );
	}
	if ( preg_match( '/^(add_action|add_filter|remove_action|remove_filter)\s*\(/m', $code ) ) {
		$fail( $path, 'hooks into WordPress while loading. Add hooks inside its bootstrap() and call that from functions.php.' );
	}
	// A bootstrap() nobody calls leaves every hook in the file dead, silently.
	if ( preg_match( '/^function bootstrap\(/m', $code ) && preg_match( '/^namespace (Starter\\\\[A-Za-z_\\\\]+);$/m', $code, $namespace ) && ! str_contains( $functions_php, $namespace[1] . '\\bootstrap();' ) ) {
		$fail( $path, "has a bootstrap() that functions.php never calls. Add {$namespace[1]}\\bootstrap(); there." );
	}
}

// 15. Interactivity stores take the block's own name, so a store and the
// block that owns it can always be found from each other.
foreach ( $files( '#^blockstudio/[^/]+/script\.js$#' ) as $path ) {
	$block = $ns . '/' . basename( dirname( $path ) );
	if ( preg_match_all( '/\bstore\(\s*[\'"]([^\'"]+)[\'"]/', (string) file_get_contents( $path ), $stores ) ) {
		foreach ( $stores[1] as $store ) {
			if ( $store !== $block ) {
				$fail( $path, "store \"$store\" should be named \"$block\", after its block." );
			}
		}
	}
}

// 16. docs/playbook.md names every block and pattern, so an agent following it
// reaches for what exists. A new block or pattern without a line there fails.
$playbook = "$root/docs/playbook.md";
if ( is_file( $playbook ) ) {
	$playbook_text = (string) file_get_contents( $playbook );
	$inventory     = array_merge( glob( "$root/blockstudio/*/block.json" ) ?: [], glob( "$root/bs-patterns/*/pattern.json" ) ?: [] );
	foreach ( $inventory as $path ) {
		$item = basename( dirname( $path ) );
		if ( ! str_contains( $playbook_text, '`' . $item . '`' ) ) {
			$fail( $path, "docs/playbook.md does not mention `$item`. Add it where an agent would reach for it." );
		}
	}
}

// 17. The local site (.wp-env.json) runs the WordPress and PHP that CI's browser
// job tests, so a check that passes locally means the same thing in CI.
$wp_env = "$root/.wp-env.json";
$ci     = (string) @file_get_contents( "$root/.github/workflows/ci.yml" );
if ( is_file( $wp_env ) && '' !== $ci ) {
	$env_config = json_decode( (string) file_get_contents( $wp_env ), true );
	$env_core   = is_array( $env_config ) && is_string( $env_config['core'] ?? null ) ? $env_config['core'] : '';
	$env_php    = is_array( $env_config ) && is_string( $env_config['phpVersion'] ?? null ) ? $env_config['phpVersion'] : '';
	$browser    = (string) strstr( $ci, "\n  browser:" );
	$ci_wp      = preg_match( "/WP_VERSION: '([^']+)'/", $browser, $m ) ? $m[1] : '';
	$ci_php     = preg_match( "/php-version: '([^']+)'/", $browser, $m ) ? $m[1] : '';
	if ( '' === $ci_wp || ! str_ends_with( $env_core, "/wordpress-$ci_wp.zip" ) ) {
		$fail( $wp_env, "core is \"$env_core\"; CI's browser job tests WordPress $ci_wp (WP_VERSION). Use https://wordpress.org/wordpress-$ci_wp.zip." );
	}
	if ( '' === $ci_php || $env_php !== $ci_php ) {
		$fail( $wp_env, "phpVersion is \"$env_php\"; CI's browser job runs PHP $ci_php." );
	}
}

// 18. Every template is visited by tests/theme.spec.js (a `template: 'slug'`
// entry), so a template no check has rendered cannot merge.
$theme_spec = "$root/tests/theme.spec.js";
if ( is_file( $theme_spec ) ) {
	$theme_spec_text = (string) file_get_contents( $theme_spec );
	foreach ( glob( "$root/templates/*", GLOB_ONLYDIR ) ?: [] as $dir ) {
		$slug = basename( $dir );
		if ( ! preg_match( "/template: '" . preg_quote( $slug, '/' ) . "[':]/", $theme_spec_text ) ) {
			$fail( $dir, "tests/theme.spec.js has no entry with template: '$slug'. Add a URL that renders it to its list." );
		}
	}
}

if ( $errors ) {
	fwrite( STDERR, implode( "\n", $errors ) . "\n\n" . count( $errors ) . " problem(s).\n" );
	exit( 1 );
}

echo 'Theme checks passed (' . count( $blocks ) . " blocks).\n";
