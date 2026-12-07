<?php
/**
 * Rename a block field in saved content. Run with WP-CLI from the WordPress
 * root, dry run first:
 *
 *     wp eval-file wp-content/themes/blockstudio-theme/scripts/rename-field.php starter/cards heading title
 *     wp eval-file wp-content/themes/blockstudio-theme/scripts/rename-field.php starter/cards heading title apply
 *     wp eval-file .../rename-field.php starter/cards items.link items.url apply
 *
 * Blockstudio stores a block's fields in its comment
 * (`<!-- wp:starter/cards {"blockstudio":{"attributes":{...}}} -->`) and does
 * not rename stored values when a field is renamed in block.json: the old
 * value sits there unread and the new field shows its default. A page that
 * `pages/` owns outright (`templateLock: "all"`) is skipped: rename the field
 * in its source and the sync rewrites it. This is for everything else:
 * posts, pages editors own (`templateLock: false` or `"sync": false`),
 * synced patterns and Site Editor customizations.
 *
 * `repeater.field` renames a field inside every row of a repeater. A block
 * that already has the new key keeps it and only loses the old one; the
 * counts below say "changed" because they include those. Each changed post
 * is saved through wp_update_post(), so it gets a revision to go back to
 * where its post type keeps revisions (posts, pages, synced patterns,
 * templates and parts do; check a custom post type). The post's blocks are
 * parsed and serialized again, which can rewrite the JSON of unrelated
 * blocks in an equivalent form (key order, escaping); the content is the
 * same. Without apply nothing is written.
 *
 * Order: ship the block.json change, the template that reads the new name
 * and the renamed sources in pages/ and bs-patterns/ together; after the
 * deploy's page sync, run this dry, then with apply. See docs/runbook.md.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

/** Arguments, from `wp eval-file <file> <block> <from> <to> [apply]`. */
$starter_rename_args  = isset( $args ) && is_array( $args ) ? array_values( array_map( 'strval', $args ) ) : [];
$starter_rename_apply = in_array( 'apply', $starter_rename_args, true );
$starter_rename_args  = array_values( array_diff( $starter_rename_args, [ 'apply' ] ) );

if ( 3 !== count( $starter_rename_args ) ) {
	WP_CLI::error( 'Usage: wp eval-file scripts/rename-field.php <block> <from> <to> [apply]. Use repeater.field for a field inside a repeater.' );
}

[ $starter_rename_block, $starter_rename_from, $starter_rename_to ] = $starter_rename_args;

$starter_rename_from_path = explode( '.', $starter_rename_from );
$starter_rename_to_path   = explode( '.', $starter_rename_to );

if ( count( $starter_rename_from_path ) !== count( $starter_rename_to_path ) || count( $starter_rename_from_path ) > 2 || ( 2 === count( $starter_rename_from_path ) && $starter_rename_from_path[0] !== $starter_rename_to_path[0] ) ) {
	WP_CLI::error( 'Rename a top-level field (heading title) or a field inside one repeater (items.link items.url), not across levels.' );
}

/**
 * Rename one key in an attributes array. Returns the number of values
 * changed: moved, or dropped where the new key already had a value.
 *
 * @param array<mixed> $attributes Block attributes (`blockstudio.attributes`).
 * @param string[]     $from       Old path: [ field ] or [ repeater, field ].
 * @param string[]     $to         New path, same shape.
 */
function starter_rename_in( array &$attributes, array $from, array $to ): int {
	if ( 1 === count( $from ) ) {
		if ( ! array_key_exists( $from[0], $attributes ) ) {
			return 0;
		}
		if ( ! array_key_exists( $to[0], $attributes ) ) {
			$attributes[ $to[0] ] = $attributes[ $from[0] ];
		}
		unset( $attributes[ $from[0] ] );
		return 1;
	}

	if ( ! isset( $attributes[ $from[0] ] ) || ! is_array( $attributes[ $from[0] ] ) ) {
		return 0;
	}

	$moved = 0;
	foreach ( $attributes[ $from[0] ] as &$row ) {
		if ( is_array( $row ) ) {
			$moved += starter_rename_in( $row, [ $from[1] ], [ $to[1] ] );
		}
	}
	unset( $row );

	return $moved;
}

/**
 * Walk parsed blocks, renaming in every block of the given name.
 *
 * @param array<mixed> $blocks Parsed blocks.
 * @param string       $name   Block name.
 * @param string[]     $from   Old path.
 * @param string[]     $to     New path.
 */
function starter_rename_walk( array &$blocks, string $name, array $from, array $to ): int {
	$moved = 0;

	foreach ( $blocks as &$block ) {
		if ( ! is_array( $block ) ) {
			continue;
		}
		if ( ( $block['blockName'] ?? '' ) === $name && isset( $block['attrs']['blockstudio']['attributes'] ) && is_array( $block['attrs']['blockstudio']['attributes'] ) ) {
			$moved += starter_rename_in( $block['attrs']['blockstudio']['attributes'], $from, $to );
		}
		if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
			$moved += starter_rename_walk( $block['innerBlocks'], $name, $from, $to );
		}
	}
	unset( $block );

	return $moved;
}

// Every post type that can hold blocks, including the ones 'any' leaves out
// (synced patterns, Site Editor templates and parts, navigation).
$starter_rename_types = array_values(
	array_diff(
		get_post_types(),
		[ 'revision', 'attachment', 'nav_menu_item', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_global_styles', 'wp_font_family', 'wp_font_face' ]
	)
);

$starter_rename_page  = 1;
$starter_rename_posts = 0;
$starter_rename_total = 0;

do {
	$starter_rename_query = new WP_Query(
		[
			'post_type'              => $starter_rename_types,
			'post_status'            => 'any',
			'posts_per_page'         => 100,
			'paged'                  => $starter_rename_page,
			'orderby'                => 'ID',
			'order'                  => 'ASC',
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		]
	);

	foreach ( $starter_rename_query->posts as $starter_rename_post ) {
		if ( ! $starter_rename_post instanceof WP_Post || ! has_block( $starter_rename_block, $starter_rename_post ) ) {
			continue;
		}

		// A page its file owns outright is left to the sync: rename the field
		// in its source in the same change. Editing it here would leave the
		// database differing from a file whose fingerprint has not changed,
		// and no sync repairs that on its own (see docs/runbook.md).
		if ( '1' === get_post_meta( $starter_rename_post->ID, '_blockstudio_page_sync', true ) && 'all' === get_post_meta( $starter_rename_post->ID, '_blockstudio_template_lock', true ) ) {
			WP_CLI::log( sprintf( 'Skipped %d (%s): owned by its file in pages/; rename the field there.', $starter_rename_post->ID, $starter_rename_post->post_name ) );
			continue;
		}

		$starter_rename_blocks = parse_blocks( $starter_rename_post->post_content );
		$starter_rename_moved  = starter_rename_walk( $starter_rename_blocks, $starter_rename_block, $starter_rename_from_path, $starter_rename_to_path );

		if ( ! $starter_rename_moved ) {
			continue;
		}

		++$starter_rename_posts;
		$starter_rename_total += $starter_rename_moved;
		WP_CLI::log( sprintf( '%s %d (%s, %s): %d value(s) changed', $starter_rename_apply ? 'Updated' : 'Would update', $starter_rename_post->ID, $starter_rename_post->post_type, $starter_rename_post->post_name, $starter_rename_moved ) );

		if ( $starter_rename_apply ) {
			$starter_rename_result = wp_update_post(
				[
					'ID'           => $starter_rename_post->ID,
					'post_content' => wp_slash( serialize_blocks( $starter_rename_blocks ) ),
				],
				true
			);
			if ( is_wp_error( $starter_rename_result ) ) {
				WP_CLI::warning( sprintf( 'Post %d: %s', $starter_rename_post->ID, $starter_rename_result->get_error_message() ) );
			}
		}
	}

	++$starter_rename_page;
} while ( $starter_rename_page <= $starter_rename_query->max_num_pages );

WP_CLI::success(
	sprintf(
		'%s %d value(s) of %s %s → %s in %d post(s).%s',
		$starter_rename_apply ? 'Changed' : 'Would change',
		$starter_rename_total,
		$starter_rename_block,
		$starter_rename_from,
		$starter_rename_to,
		$starter_rename_posts,
		$starter_rename_apply ? '' : ' Dry run: add apply to write.'
	)
);
