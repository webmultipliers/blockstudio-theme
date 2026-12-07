<?php
/**
 * Site navigation, defined in code like the pages it points to.
 *
 * Each link names a page slug (usually a page in pages/) or a full URL. A page
 * link appears only once that page is published, so a link never points at a
 * 404 or a draft, and a new page shows up in the header on the deploy that
 * publishes it, with no menu to edit in wp-admin.
 *
 * A site whose editors must manage menus themselves swaps the header and
 * footer lists for core/navigation instead; nothing else depends on this file.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Every link the site knows about, in display order.
 *
 * `slug` is a page path (`about`, `company/team`); `url` is an absolute URL
 * and wins over `slug`. `menus` lists where the link shows: `primary` (header)
 * and `footer`.
 *
 * @return array<string, array{label: string, slug?: string, url?: string, menus: list<string>}>
 */
function starter_nav_links(): array {
	$links = [
		'about' => [
			'label' => __( 'About', 'blockstudio-theme' ),
			'slug'  => 'about',
			'menus' => [ 'primary', 'footer' ],
		],
		'blog'  => [
			'label' => __( 'Blog', 'blockstudio-theme' ),
			'slug'  => 'blog',
			'menus' => [ 'primary', 'footer' ],
		],
	];

	/**
	 * Filters the site's links.
	 *
	 * @param array<string, array{label: string, slug?: string, url?: string, menus: list<string>}> $links Links by key.
	 */
	return (array) apply_filters( 'starter_nav_links', $links );
}

/**
 * The live links of one menu.
 *
 * @param string $menu `primary` or `footer`.
 * @return list<array{key: string, label: string, url: string, current: bool}>
 */
function starter_nav_menu( string $menu ): array {
	$items = [];

	foreach ( starter_nav_links() as $key => $link ) {
		if ( ! in_array( $menu, $link['menus'], true ) ) {
			continue;
		}

		$page = null;
		$url  = $link['url'] ?? null;

		if ( null === $url && isset( $link['slug'] ) ) {
			$page = get_page_by_path( $link['slug'] );
			$url  = $page instanceof WP_Post && 'publish' === $page->post_status ? get_permalink( $page ) : null;
		}

		if ( ! is_string( $url ) || '' === $url ) {
			continue;
		}

		$items[] = [
			'key'     => (string) $key,
			'label'   => $link['label'],
			'url'     => $url,
			'current' => $page instanceof WP_Post && starter_nav_is_current( $page ),
		];
	}

	return $items;
}

/**
 * Whether a page is the one being viewed, or the posts page while a post or
 * post archive is.
 *
 * @param WP_Post $page Page the link points at.
 */
function starter_nav_is_current( WP_Post $page ): bool {
	if ( is_page( $page->ID ) ) {
		return true;
	}

	return (int) get_option( 'page_for_posts' ) === $page->ID && ( is_home() || is_singular( 'post' ) || is_category() || is_tag() || is_date() );
}
