<?php
/**
 * Theme supports, the block category, font preloading.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function (): void {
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
);

/**
 * The theme's own blocks sort first in the inserter.
 */
add_filter(
	'block_categories_all',
	static function ( array $categories ): array {
		array_unshift(
			$categories,
			[
				'slug'  => STARTER_NS,
				'title' => wp_get_theme()->get( 'Name' ),
				'icon'  => null,
			]
		);

		return $categories;
	}
);

/**
 * Preload the upright face of every self-hosted family in theme.json.
 *
 * The browser finds a font only after it has the CSS that names it, so the
 * text that paints first waits on a second round trip. Upright faces are
 * what the first screen uses; italics load when they are needed.
 * Read from theme.json, so adding a family there is the only step.
 */
add_action(
	'wp_head',
	static function (): void {
		$families = wp_get_global_settings( [ 'typography', 'fontFamilies', 'theme' ] );

		foreach ( is_array( $families ) ? $families : [] as $family ) {
			foreach ( $family['fontFace'] ?? [] as $face ) {
				$src = (array) ( $face['src'] ?? [] );

				if ( 'normal' !== ( $face['fontStyle'] ?? 'normal' ) || ! is_string( $src[0] ?? null ) || ! str_starts_with( $src[0], 'file:./' ) ) {
					continue;
				}

				printf(
					'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
					esc_url( get_theme_file_uri( substr( $src[0], strlen( 'file:./' ) ) ) )
				);
			}
		}
	},
	1
);
