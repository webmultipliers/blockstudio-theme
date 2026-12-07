<?php
/**
 * Theme bootstrap: constants and includes only. No markup, no hooks.
 *
 * Blockstudio discovers blocks in blockstudio/, Site Editor templates and
 * parts in templates/ and parts/, and page content in pages/. PHP in inc/
 * owns everything that is not markup.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

/** Theme version. Change it together with `Version:` in style.css and a CHANGELOG.md entry. */
define( 'STARTER_VERSION', '0.1.0' );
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

require_once STARTER_PATH . '/inc/blockstudio.php';
require_once STARTER_PATH . '/inc/contrast.php';
require_once STARTER_PATH . '/inc/setup.php';
require_once STARTER_PATH . '/inc/tailwind.php';
require_once STARTER_PATH . '/inc/color-scheme.php';
require_once STARTER_PATH . '/inc/nav.php';
require_once STARTER_PATH . '/inc/pages.php';
require_once STARTER_PATH . '/inc/page-paths.php';
