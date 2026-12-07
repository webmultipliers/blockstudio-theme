<?php
/**
 * Prepare a non-production site to be made identical to the files. Run by
 * `scripts/post-deploy.sh --reset`, not on its own:
 *
 *     wp eval-file wp-content/themes/blockstudio-theme/scripts/reset-staging.php [snapshot|report]
 *
 * With no argument it drops what makes the database win over the files:
 *
 * - this theme's Site Editor customizations of templates and parts, and its
 *   saved global styles (wp_template, wp_template_part, wp_global_styles);
 * - the stored source fingerprint of every page from pages/. A normal sync,
 *   even `--authoritative --full`, writes nothing when a page's files have
 *   not changed, so a page edited in wp-admin (or by a script) keeps the
 *   database copy until its fingerprint is gone.
 *
 * `snapshot` records a hash of every managed page's content in an option
 * (not autoloaded, deleted by `report`), and `report` lists the pages whose content changed since, so the reset
 * says what it overwrote. Posts, media, users, menus and settings are left
 * alone: this resets what the theme owns, not the site.
 *
 * Refuses to run where wp_get_environment_type() is `production`.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

if ( 'production' === wp_get_environment_type() ) {
	WP_CLI::error( 'Refusing to reset: this site says it is production (WP_ENVIRONMENT_TYPE). Set it to staging, development or local on the site to reset.' );
}

$starter_reset_mode = isset( $args[0] ) && is_string( $args[0] ) ? $args[0] : 'reset';

/**
 * Content hash of every page synced from pages/, keyed by page name.
 *
 * @return array<string, string>
 */
function starter_reset_hashes(): array {
	$hashes = [];
	$page   = 1;

	do {
		$query = new WP_Query(
			[
				'post_type'              => 'any',
				'post_status'            => [ 'publish', 'private', 'draft', 'pending', 'future' ],
				'posts_per_page'         => 100,
				'paged'                  => $page,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'update_post_term_cache' => false,
				'meta_key'               => '_blockstudio_page_name', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- CLI only, once per reset.
			]
		);

		foreach ( $query->posts as $post ) {
			if ( $post instanceof WP_Post ) {
				$name            = (string) get_post_meta( $post->ID, '_blockstudio_page_name', true );
				$hashes[ $name ] = md5( $post->post_title . "\n" . $post->post_content );
			}
		}

		++$page;
	} while ( $page <= $query->max_num_pages );

	return $hashes;
}

if ( 'snapshot' === $starter_reset_mode ) {
	update_option( 'starter_reset_snapshot', starter_reset_hashes(), false );
	return;
}

if ( 'report' === $starter_reset_mode ) {
	$starter_reset_before = get_option( 'starter_reset_snapshot' );
	$starter_reset_after  = starter_reset_hashes();
	delete_option( 'starter_reset_snapshot' );

	if ( ! is_array( $starter_reset_before ) ) {
		WP_CLI::log( 'No snapshot to compare with (run with snapshot first); the pages were reset but cannot be listed.' );
		return;
	}

	$starter_reset_changed = array_keys( array_diff_assoc( $starter_reset_after, $starter_reset_before ) );
	WP_CLI::log( $starter_reset_changed ? 'Pages put back to their files: ' . implode( ', ', $starter_reset_changed ) : 'Every page already matched its files.' );
	return;
}

// Site Editor customizations of this theme's templates and parts, and its
// saved global styles. Each is a post tagged with the theme in wp_theme.
// Deleted as found, so each batch queries the first page again until none
// is left (or a batch removes nothing, so a post that will not delete
// cannot loop forever).
do {
	$starter_reset_removed = 0;
	$starter_reset_custom = new WP_Query(
		[
			'post_type'              => [ 'wp_template', 'wp_template_part', 'wp_global_styles' ],
			'post_status'            => 'any',
			'posts_per_page'         => 100,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'tax_query'              => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- CLI only, once per reset.
				[
					'taxonomy' => 'wp_theme',
					'field'    => 'name',
					'terms'    => get_stylesheet(),
				],
			],
		]
	);

	foreach ( $starter_reset_custom->posts as $starter_reset_post ) {
		if ( $starter_reset_post instanceof WP_Post ) {
			if ( ! wp_delete_post( $starter_reset_post->ID, true ) ) {
				WP_CLI::warning( sprintf( 'Could not remove %s %s.', $starter_reset_post->post_type, $starter_reset_post->post_name ) );
				continue;
			}
			++$starter_reset_removed;
			WP_CLI::log( sprintf( 'Removed Site Editor customization: %s %s', $starter_reset_post->post_type, $starter_reset_post->post_name ) );
		}
	}
} while ( $starter_reset_removed > 0 );

// Forget every managed page's fingerprint, so the sync that follows writes
// each page from its files whether or not they changed.
$starter_reset_cleared = 0;

do {
	$starter_reset_batch = 0;
	$starter_reset_pages = new WP_Query(
		[
			'post_type'              => 'any',
			'post_status'            => 'any',
			'posts_per_page'         => 100,
			'no_found_rows'          => true,
			'fields'                 => 'ids',
			'update_post_term_cache' => false,
			'meta_key'               => '_blockstudio_page_fingerprint', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- CLI only, once per reset.
		]
	);

	foreach ( $starter_reset_pages->posts as $starter_reset_id ) {
		if ( delete_post_meta( (int) $starter_reset_id, '_blockstudio_page_fingerprint' ) ) {
			++$starter_reset_batch;
		}
	}
	$starter_reset_cleared += $starter_reset_batch;
} while ( $starter_reset_batch > 0 );

WP_CLI::log( sprintf( 'Cleared %d page fingerprint(s); the sync will rewrite every page from pages/.', $starter_reset_cleared ) );
