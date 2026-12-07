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
 * - give a page the template its page.json names (`pageTemplate`), so a
 *   landing page in files needs no click in wp-admin;
 * - point the front page at `home` and the posts page at `blog` on a fresh
 *   site, leaving a choice someone made in wp-admin alone;
 * - drop cached HTML and Tailwind CSS built from the old content;
 * - keep a page's modified date when its own words did not change.
 *
 * @package blockstudio-theme
 */

namespace Starter\Pages;

use WP_Post;

defined( 'ABSPATH' ) || exit;

/** Post meta holding the hash of a page's own source files. */
const HASH_KEY = '_starter_source_hash';

/**
 * Hook in.
 */
function bootstrap(): void {
	add_filter( 'blockstudio/pages/create_post_data', __NAMESPACE__ . '\\on_create', 10, 2 );
	add_filter( 'blockstudio/pages/update_post_data', __NAMESPACE__ . '\\on_update', 10, 3 );
	add_filter( 'wp_insert_post_data', __NAMESPACE__ . '\\keep_date', 10, 4 );
	add_action( 'blockstudio/pages/post_created', __NAMESPACE__ . '\\store_hash', 10, 2 );
	add_action( 'blockstudio/pages/post_updated', __NAMESPACE__ . '\\store_hash', 10, 2 );
	add_action( 'blockstudio/pages/synced', __NAMESPACE__ . '\\reading_settings' );
	add_action( 'blockstudio/pages/synced', __NAMESPACE__ . '\\purge_caches', 99 );
	add_action( 'blockstudio/pages/reconciled', __NAMESPACE__ . '\\purge_caches', 99 );
	add_action( 'after_switch_theme', __NAMESPACE__ . '\\purge_caches' );
}

/**
 * A key from a synced page definition.
 *
 * Blockstudio files page.json keys it does not know under `meta`, but the
 * nesting has moved between versions, so both shapes are read.
 *
 * @param array<mixed> $page_data Page definition from the sync engine.
 * @param string       $key       Key to read.
 */
function value( array $page_data, string $key ): mixed {
	$meta = $page_data['meta'] ?? null;

	if ( is_array( $meta ) && array_key_exists( $key, $meta ) ) {
		return $meta[ $key ];
	}

	return $page_data[ $key ] ?? null;
}

/**
 * Copy a page's `description` into the post excerpt.
 *
 * @param array<mixed> $post_data Post data heading into wp_insert_post().
 * @param array<mixed> $page_data Page definition.
 * @return array<mixed>
 */
function excerpt( array $post_data, array $page_data ): array {
	$description = value( $page_data, 'description' );

	if ( is_string( $description ) && '' !== trim( $description ) ) {
		$post_data['post_excerpt'] = sanitize_text_field( $description );
	}

	return $post_data;
}

/**
 * Set the page template a page.json names under `pageTemplate`, such as
 * `full-width`. Without the key the page keeps whatever it has, so a template
 * someone picked in the editor survives a sync; `"pageTemplate": ""` goes
 * back to the default. WordPress ignores a slug the theme does not offer.
 *
 * @param array<mixed> $post_data Post data heading into wp_insert_post().
 * @param array<mixed> $page_data Page definition.
 * @return array<mixed>
 */
function page_template( array $post_data, array $page_data ): array {
	$template = value( $page_data, 'pageTemplate' );

	if ( is_string( $template ) ) {
		$post_data['page_template'] = '' === $template ? 'default' : sanitize_key( $template );
	}

	return $post_data;
}

/**
 * A new page from pages/.
 *
 * @param array<mixed> $post_data Post data.
 * @param array<mixed> $page_data Page definition.
 * @return array<mixed>
 */
function on_create( array $post_data, array $page_data ): array {
	return page_template( excerpt( $post_data, $page_data ), $page_data );
}

/**
 * A page from pages/ about to be rewritten: refresh the excerpt and note
 * whether its own source changed (see keep_date()).
 *
 * @param array<mixed> $post_data Post data.
 * @param mixed        $post      Existing post.
 * @param array<mixed> $page_data Page definition.
 * @return array<mixed>
 */
function on_update( array $post_data, mixed $post, array $page_data ): array {
	if ( $post instanceof WP_Post ) {
		$stored = get_post_meta( $post->ID, HASH_KEY, true );
		unchanged( $post->ID, is_string( $stored ) && '' !== $stored && hash_equals( $stored, source_hash( $page_data ) ) );
	}

	return page_template( excerpt( $post_data, $page_data ), $page_data );
}

/**
 * Point Settings > Reading at the synced `home` and `blog` pages.
 *
 * Without this a fresh install shows the posts at `/` and the front-page
 * template never runs. Only fills an empty or broken setting.
 */
function reading_settings(): void {
	$home = get_page_by_path( 'home' );
	$blog = get_page_by_path( 'blog' );

	if ( $home instanceof WP_Post && ! get_post_status( option_id( 'page_on_front' ) ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home->ID );
	}

	if ( $blog instanceof WP_Post && ! get_post_status( option_id( 'page_for_posts' ) ) ) {
		update_option( 'page_for_posts', $blog->ID );
	}
}

/**
 * A post ID stored in an option, or 0.
 *
 * @param string $option Option name.
 */
function option_id( string $option ): int {
	$value = get_option( $option );

	return is_numeric( $value ) ? (int) $value : 0;
}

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
function purge_caches(): int {
	$removed = 0;

	if ( class_exists( \Blockstudio\Static_Prerender_Runtime::class ) ) {
		$removed += \Blockstudio\Static_Prerender_Runtime::purge();
	}

	if ( class_exists( \Blockstudio\Runtime_Cache::class ) ) {
		$removed += \Blockstudio\Runtime_Cache::purge_every_namespace( 'tailwind' );
	}

	return $removed;
}

/**
 * Hash of the files that hold a page's own words: its source and page.json.
 *
 * @param array<mixed> $page_data Page definition from the sync engine.
 */
function source_hash( array $page_data ): string {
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
 * Post IDs whose next write keeps its modified date.
 *
 * @param int       $post_id Post ID.
 * @param bool|null $set     True to mark, false to clear, null to read.
 */
function unchanged( int $post_id, ?bool $set = null ): bool {
	/** @var array<int, true> $ids */
	static $ids = [];

	if ( true === $set ) {
		$ids[ $post_id ] = true;
	} elseif ( false === $set ) {
		unset( $ids[ $post_id ] );
	}

	return isset( $ids[ $post_id ] );
}

/**
 * Keep a page's modified date when its own source has not changed.
 *
 * Sitemaps take `<lastmod>` from the modified date, and Blockstudio rewrites
 * a page whenever anything in its fingerprint moves, the sync engine's
 * version included. A Blockstudio update would otherwise stamp every page with
 * the same date, and search engines learn to ignore a lastmod like that.
 *
 * @param array<mixed> $data        Sanitized post data.
 * @param array<mixed> $postarr     Raw post data.
 * @param array<mixed> $unsanitized Unsanitized post data.
 * @param bool         $update      Whether this is an update.
 * @return array<mixed>
 */
function keep_date( array $data, array $postarr, array $unsanitized, bool $update ): array {
	$id = is_numeric( $postarr['ID'] ?? null ) ? (int) $postarr['ID'] : 0;

	if ( ! $update || ! unchanged( $id ) ) {
		return $data;
	}

	unchanged( $id, false );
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
 * @param int          $post_id   Synced post.
 * @param array<mixed> $page_data Page definition.
 */
function store_hash( int $post_id, array $page_data ): void {
	$hash = source_hash( $page_data );

	if ( '' !== $hash ) {
		update_post_meta( $post_id, HASH_KEY, $hash );
	}
}
