<?php
/**
 * Theme supports, the block and pattern categories, font preloading.
 *
 * @package blockstudio-theme
 */

namespace Starter\Setup;

use Starter\Tokens;

defined( 'ABSPATH' ) || exit;

/**
 * Hook in.
 */
function bootstrap(): void {
	add_action( 'after_setup_theme', __NAMESPACE__ . '\\supports' );
	add_filter( 'block_categories_all', __NAMESPACE__ . '\\block_category' );
	add_action( 'init', __NAMESPACE__ . '\\pattern_category' );
	add_filter( 'blockstudio/patterns/paths', __NAMESPACE__ . '\\pattern_paths' );
	add_action( 'wp_head', __NAMESPACE__ . '\\preload_fonts', 1 );
}

/**
 * Theme supports.
 */
function supports(): void {
	// Also set by blockstudio.json themeDefaults; declared here so the
	// theme stays correct if Blockstudio is ever missing.
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', [ 'style', 'script', 'navigation-widgets', 'search-form', 'gallery', 'caption' ] );

	// Core's patterns are styled for core's defaults and fight the tokens.
	// blockstudio.json also turns off core and remote patterns in the inserter.
	remove_theme_support( 'core-block-patterns' );

	// SEO plugins read the excerpt for the meta description, and pages
	// have no excerpt without this. inc/pages.php fills it from page.json.
	add_post_type_support( 'page', 'excerpt' );
}

/**
 * The theme's own blocks sort first in the inserter.
 *
 * @param array<mixed> $categories Block categories.
 * @return array<mixed>
 */
function block_category( array $categories ): array {
	array_unshift(
		$categories,
		[
			'slug'  => \STARTER_NS,
			'title' => wp_get_theme()->get( 'Name' ),
			'icon'  => null,
		]
	);

	return $categories;
}

/**
 * The inserter category for the theme's patterns (bs-patterns/, registered
 * by Blockstudio). Core's patterns are off, so these are what editors get.
 */
function pattern_category(): void {
	$name = wp_get_theme()->get( 'Name' );

	register_block_pattern_category(
		\STARTER_NS,
		[
			'label'       => is_string( $name ) ? $name : \STARTER_NS,
			'description' => __( 'Sections built from the theme\'s blocks and tokens.', 'blockstudio-theme' ),
		]
	);
}

/**
 * Where Blockstudio finds the theme's patterns.
 *
 * Not `patterns/`, Blockstudio's default: WordPress scans that folder
 * recursively for its own PHP pattern files and logs a "Slug field missing"
 * notice for every Blockstudio `index.php` it finds there.
 *
 * @param array<mixed> $paths Pattern folders.
 * @return array<mixed>
 */
function pattern_paths( array $paths ): array {
	$paths[] = get_theme_file_path( 'bs-patterns' );

	return $paths;
}

/**
 * Preload the upright face of every self-hosted family in theme.json.
 *
 * The browser finds a font only after it has the CSS that names it, so the
 * text that paints first waits on a second round trip. Upright faces are
 * what the first screen uses; italics load when they are needed.
 * Read from theme.json, so adding a family there is the only step.
 */
function preload_fonts(): void {
	foreach ( Tokens\font_files( Tokens\theme_json() ) as $file ) {
		if ( 'normal' === $file['style'] ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( get_theme_file_uri( $file['path'] ) )
			);
		}
	}
}
