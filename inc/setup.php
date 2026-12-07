<?php
/**
 * Theme supports, translations, the block and pattern categories, font
 * preloading.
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
	add_action( 'after_setup_theme', __NAMESPACE__ . '\\translations' );
	add_filter( 'block_categories_all', __NAMESPACE__ . '\\block_category' );
	add_action( 'init', __NAMESPACE__ . '\\pattern_category' );
	add_filter( 'blockstudio/patterns/paths', __NAMESPACE__ . '\\pattern_paths' );
	// Blockstudio registers patterns on init at PHP_INT_MAX: translate after.
	add_action( 'wp_loaded', __NAMESPACE__ . '\\translate_patterns' );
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
 * Translations a project ships in languages/. The boilerplate ships none: a
 * site that needs another language makes the template with
 * `wp i18n make-pot . languages/blockstudio-theme.pot` and adds the pattern
 * titles (see translate_patterns()). WordPress.org language packs in
 * wp-content/languages/themes/ still win when they exist.
 */
function translations(): void {
	load_theme_textdomain( 'blockstudio-theme', \STARTER_PATH . '/languages' );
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
 * Pattern titles and descriptions in the site's language.
 *
 * Blockstudio registers bs-patterns/ with the English from pattern.json.
 * Core translates a theme's own patterns/ with the contexts `Pattern title`
 * and `Pattern description`; this does the same for ours. `wp i18n make-pot`
 * does not read pattern.json, so a project that translates adds those
 * strings to its .pot by hand, under the same contexts.
 */
function translate_patterns(): void {
	$registry = \WP_Block_Patterns_Registry::get_instance();
	$prefix   = 'blockstudio/' . \STARTER_NS . '-';

	foreach ( $registry->get_all_registered() as $pattern ) {
		$name = is_string( $pattern['name'] ?? null ) ? $pattern['name'] : '';

		if ( ! str_starts_with( $name, $prefix ) || ! is_string( $pattern['title'] ?? null ) ) {
			continue;
		}

		unset( $pattern['name'] );
		// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- the title comes from pattern.json, translated with core's pattern context.
		$pattern['title'] = translate_with_gettext_context( $pattern['title'], 'Pattern title', 'blockstudio-theme' );

		if ( is_string( $pattern['description'] ?? null ) && '' !== $pattern['description'] ) {
			// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- as above, from pattern.json.
			$pattern['description'] = translate_with_gettext_context( $pattern['description'], 'Pattern description', 'blockstudio-theme' );
		}

		/**
		 * The registered properties, given back as they were but for the text.
		 *
		 * @var array{title: string, content?: string, description?: string} $pattern
		 */
		$registry->unregister( $name );
		$registry->register( $name, $pattern );
	}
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
