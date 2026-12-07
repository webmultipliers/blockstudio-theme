<?php
/**
 * File-backed pages: what WordPress stores beside the page source.
 *
 * Blockstudio scans pages/ and writes page posts only on an explicit
 * `wp bs pages sync` (scripts/post-deploy.sh runs it after every deploy).
 * Nothing here syncs on a request, on cron or in wp-admin. This file hooks
 * that sync to:
 *
 * - copy a page.json `description` into the excerpt, for the SEO plugin;
 * - point the front page at `home` and the posts page at `blog` on a fresh
 *   site, leaving a choice someone made in wp-admin alone;
 * - drop cached HTML and Tailwind CSS built from the old content;
 * - keep a page's modified date when its own words did not change.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * A key from a synced page definition.
 *
 * Blockstudio files page.json keys it does not know under `meta`, but the
 * nesting has moved between versions, so both shapes are read.
 *
 * @param array<string, mixed> $page_data Page definition from the sync engine.
 * @param string               $key       Key to read.
 */
function starter_page_value( array $page_data, string $key ): mixed {
	$meta = $page_data['meta'] ?? null;

	if ( is_array( $meta ) && array_key_exists( $key, $meta ) ) {
		return $meta[ $key ];
	}

	return $page_data[ $key ] ?? null;
}

/**
 * Copy a page's `description` into the post excerpt.
 *
 * @param array<string, mixed> $post_data Post data heading into wp_insert_post().
 * @param array<string, mixed> $page_data Page definition.
 * @return array<string, mixed>
 */
function starter_page_excerpt( array $post_data, array $page_data ): array {
	$description = starter_page_value( $page_data, 'description' );

	if ( is_string( $description ) && '' !== trim( $description ) ) {
		$post_data['post_excerpt'] = sanitize_text_field( $description );
	}

	return $post_data;
}

add_filter( 'blockstudio/pages/create_post_data', 'starter_page_excerpt', 10, 2 );
add_filter(
	'blockstudio/pages/update_post_data',
	static fn ( array $post_data, $post, array $page_data ): array => starter_page_excerpt( $post_data, $page_data ),
	10,
	3
);

/**
 * Point Settings > Reading at the synced `home` and `blog` pages.
 *
 * Without this a fresh install shows the posts at `/` and the front-page
 * template never runs. Only fills an empty or broken setting.
 */
function starter_reading_settings(): void {
	$home = get_page_by_path( 'home' );
	$blog = get_page_by_path( 'blog' );

	if ( $home instanceof WP_Post && ! get_post_status( (int) get_option( 'page_on_front' ) ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home->ID );
	}

	if ( $blog instanceof WP_Post && ! get_post_status( (int) get_option( 'page_for_posts' ) ) ) {
		update_option( 'page_for_posts', $blog->ID );
	}
}

add_action( 'blockstudio/pages/synced', 'starter_reading_settings' );

/**
 * Drop stored HTML and compiled Tailwind CSS after content changes.
 *
 * Static prerendering (off in blockstudio.json until a site turns it on)
 * keys its signature on the theme version, not on page content, so a sync
 * that changes a page would otherwise report success while the old HTML is
 * still served. Tailwind's cache is dropped with it so a fresh document never
 * points at a stale compile. Every namespace, not only the current one: the
 * namespace rolls as soon as an input changes.
 *
 * @return int Cache files removed.
 */
function starter_purge_caches(): int {
	$removed = 0;

	if ( class_exists( '\Blockstudio\Static_Prerender_Runtime' ) && method_exists( '\Blockstudio\Static_Prerender_Runtime', 'purge' ) ) {
		$removed += (int) \Blockstudio\Static_Prerender_Runtime::purge();
	}

	if ( class_exists( '\Blockstudio\Runtime_Cache' ) ) {
		$removed += method_exists( '\Blockstudio\Runtime_Cache', 'purge_every_namespace' )
			? (int) \Blockstudio\Runtime_Cache::purge_every_namespace( 'tailwind' )
			: (int) \Blockstudio\Runtime_Cache::purge( 'tailwind' );
	}

	return $removed;
}

add_action( 'blockstudio/pages/synced', 'starter_purge_caches', 99 );
add_action( 'blockstudio/pages/reconciled', 'starter_purge_caches', 99 );
add_action( 'after_switch_theme', 'starter_purge_caches' );

/**
 * Hash of the files that hold a page's own words: its source and page.json.
 *
 * @param array<string, mixed> $page_data Page definition from the sync engine.
 */
function starter_page_source_hash( array $page_data ): string {
	$hashes = [];

	foreach ( [ 'content_path', 'template_path', 'json_path' ] as $key ) {
		$path = $page_data[ $key ] ?? null;

		if ( is_string( $path ) && is_readable( $path ) ) {
			$hashes[ basename( $path ) ] = (string) hash_file( 'sha256', $path );
		}
	}

	ksort( $hashes );

	return [] === $hashes ? '' : hash( 'sha256', (string) wp_json_encode( $hashes ) );
}

/**
 * Keep a page's modified date when its own source has not changed.
 *
 * Sitemaps take `<lastmod>` from the modified date, and Blockstudio rewrites
 * a page whenever anything in its fingerprint moves, the sync engine's
 * version included. A Blockstudio update would otherwise stamp every page with
 * the same date, and search engines learn to ignore a lastmod like that.
 */
final class Starter_Page_Dates {

	/**
	 * Post IDs whose next write keeps its date.
	 *
	 * @var array<int, true>
	 */
	private static array $unchanged = [];

	/**
	 * Hook in.
	 */
	public static function register(): void {
		add_filter( 'blockstudio/pages/update_post_data', [ self::class, 'compare' ], 20, 3 );
		add_filter( 'wp_insert_post_data', [ self::class, 'keep_date' ], 10, 4 );
		add_action( 'blockstudio/pages/post_created', [ self::class, 'store' ], 10, 2 );
		add_action( 'blockstudio/pages/post_updated', [ self::class, 'store' ], 10, 2 );
	}

	/**
	 * Note whether a page about to be rewritten has the same source.
	 *
	 * @param array<string, mixed> $post_data Post data.
	 * @param mixed                $post      Existing post.
	 * @param array<string, mixed> $page_data Page definition.
	 * @return array<string, mixed>
	 */
	public static function compare( array $post_data, $post, array $page_data ): array {
		if ( $post instanceof WP_Post ) {
			$stored = (string) get_post_meta( $post->ID, '_starter_source_hash', true );

			if ( '' !== $stored && hash_equals( $stored, starter_page_source_hash( $page_data ) ) ) {
				self::$unchanged[ $post->ID ] = true;
			} else {
				unset( self::$unchanged[ $post->ID ] );
			}
		}

		return $post_data;
	}

	/**
	 * Put the old modified date back on an unchanged page.
	 *
	 * @param array<string, mixed> $data        Sanitized post data.
	 * @param array<string, mixed> $postarr     Raw post data.
	 * @param array<string, mixed> $unsanitized Unsanitized post data.
	 * @param bool                 $update      Whether this is an update.
	 * @return array<string, mixed>
	 */
	public static function keep_date( array $data, array $postarr, array $unsanitized, bool $update ): array {
		$id = (int) ( $postarr['ID'] ?? 0 );

		if ( ! $update || ! isset( self::$unchanged[ $id ] ) ) {
			return $data;
		}

		unset( self::$unchanged[ $id ] );
		$post = get_post( $id );

		if ( $post instanceof WP_Post ) {
			$data['post_modified']     = $post->post_modified;
			$data['post_modified_gmt'] = $post->post_modified_gmt;
		}

		return $data;
	}

	/**
	 * Record the source hash after every write.
	 *
	 * @param int                  $post_id   Synced post.
	 * @param array<string, mixed> $page_data Page definition.
	 */
	public static function store( int $post_id, array $page_data ): void {
		$hash = starter_page_source_hash( $page_data );

		if ( '' !== $hash ) {
			update_post_meta( $post_id, '_starter_source_hash', $hash );
		}
	}
}

Starter_Page_Dates::register();
