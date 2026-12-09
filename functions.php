<?php
/**
 * Theme bootstrap: constants, includes and the bootstrap calls. No markup.
 *
 * Blockstudio discovers blocks in blockstudio/, Site Editor templates and
 * parts in templates/ and parts/, and page content in pages/. PHP in inc/
 * owns everything that is not markup.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

/** Theme version. Change it together with `Version:` in style.css and a CHANGELOG.md entry. */
define( 'STARTER_VERSION', '0.11.2' );
define( 'STARTER_PATH', get_template_directory() );
define( 'STARTER_URL', get_template_directory_uri() );

/** Block namespace, CSS class prefix and block category. Full word everywhere, never shortened. */
define( 'STARTER_NS', 'starter' );

/** Lowest Blockstudio version the theme is written and tested against. */
define( 'STARTER_BLOCKSTUDIO_MIN', '7.7.15' );

/*
 * Blockstudio comes from the plugin or from Composer. `composer install
 * --no-dev` bundles it in vendor/ (the release zip does this); its bootstrap
 * steps aside when the plugin is active, so the two never load together.
 */
if ( is_readable( STARTER_PATH . '/vendor/autoload.php' ) ) {
	require_once STARTER_PATH . '/vendor/autoload.php';
}

/*
 * Each file in inc/ is one namespace under Starter\ (Human Made's pattern)
 * and loading one never has a side effect. A file that hooks into WordPress
 * does it in its bootstrap(), called below, so this list is the whole map of
 * what the theme hooks into. tokens.php, blocks.php, nav.php and site.php
 * only hold functions that other code calls, so they have no bootstrap().
 */
require_once STARTER_PATH . '/inc/tokens.php';
require_once STARTER_PATH . '/inc/blockstudio.php';
require_once STARTER_PATH . '/inc/blocks.php';
require_once STARTER_PATH . '/inc/setup.php';
require_once STARTER_PATH . '/inc/tailwind.php';
require_once STARTER_PATH . '/inc/color-scheme.php';
require_once STARTER_PATH . '/inc/nav.php';
require_once STARTER_PATH . '/inc/site.php';
require_once STARTER_PATH . '/inc/pages.php';
require_once STARTER_PATH . '/inc/archives.php';

Starter\Blockstudio\bootstrap();
Starter\Setup\bootstrap();
Starter\Tailwind\bootstrap();
Starter\Color_Scheme\bootstrap();
Starter\Pages\bootstrap();
Starter\Archives\bootstrap();
