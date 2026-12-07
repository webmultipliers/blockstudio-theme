<?php
/**
 * Rebase the absolute page paths Blockstudio stores in post meta.
 *
 * Blockstudio stores each synced page's source files as absolute paths and
 * reads them back on later requests (Tailwind candidates, prerender
 * signatures, Markdown negotiation). The path is whatever the syncing process
 * saw. On InstaWP, WP-CLI runs in a jailed shell that sees the site at
 * `/web/...` while PHP-FPM sees `/home/<user>/web/...` with open_basedir set
 * to that, so every stored path raised an open_basedir warning. Moving hosts
 * leaves the same stale prefix behind.
 *
 * The part after `themes/<stylesheet>/` is stable, so a stored path with
 * another prefix is rebased onto get_stylesheet_directory() when it is read.
 * A string operation on purpose: probing the old path with is_file() would
 * raise the warning this exists to stop. Self-contained; delete it once
 * Blockstudio stores theme-relative paths.
 *
 * @package blockstudio-theme
 */

namespace Starter\Page_Paths;

defined( 'ABSPATH' ) || exit;

/** Meta keys where Blockstudio stores absolute paths. */
const KEYS = [
	'_blockstudio_page_source',
	'_blockstudio_page_template_path',
	'_blockstudio_page_content_path',
	'_blockstudio_page_layout',
	'_blockstudio_page_directory',
];

/**
 * Hook in.
 */
function bootstrap(): void {
	add_filter( 'get_post_metadata', __NAMESPACE__ . '\\rebase', 10, 4 );
}

/**
 * Rebase a stored page path onto the theme's current location.
 *
 * @param mixed  $value     Value from earlier filters; null to read normally.
 * @param int    $object_id Post ID.
 * @param string $meta_key  Meta key.
 * @param bool   $single    Whether one value was asked for.
 * @return mixed
 */
function rebase( mixed $value, int $object_id, string $meta_key, bool $single ): mixed {
	static $reading = false;

	unset( $single ); // Every key here holds one value; see the return below.

	if ( null !== $value || $reading || ! in_array( $meta_key, KEYS, true ) ) {
		return $value;
	}

	$reading = true;
	$stored  = get_post_meta( $object_id, $meta_key, true );
	$reading = false;

	if ( ! is_string( $stored ) || '' === $stored ) {
		return $value;
	}

	$root   = untrailingslashit( wp_normalize_path( get_stylesheet_directory() ) );
	$marker = '/' . basename( get_theme_root() ) . '/' . get_stylesheet();
	$path   = wp_normalize_path( $stored );

	if ( $path === $root || str_starts_with( $path, $root . '/' ) ) {
		return $value;
	}

	$at = strrpos( $path . '/', $marker . '/' );

	if ( false === $at ) {
		return $value;
	}

	$rebased = $root . substr( $path, $at + strlen( $marker ) );

	// get_metadata() takes the first element when one value was asked for,
	// and these keys only ever hold one.
	return [ $rebased ];
}
