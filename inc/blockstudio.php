<?php
/**
 * Blockstudio: dependency check and host settings.
 *
 * Without Blockstudio the theme's blocks, templates, parts and Tailwind are
 * all missing: WordPress falls back to templates/index.html, the one native
 * template, so the site still renders, but plainly. Say so in wp-admin
 * instead of letting it look like a styling bug.
 *
 * Blockstudio keeps its compiled runtime (registrations, Tailwind CSS,
 * prerendered HTML) under wp-content/blockstudio/cache. Hosts with a
 * read-only code filesystem, WordPress VIP among them, allow writes only to
 * the temp directory and uploads, and uploads there is remote storage that
 * cannot hold PHP payloads. On those hosts the cache moves to the temp
 * directory: it is per container and rebuilt on demand, which is what a
 * cache is for.
 *
 * @package blockstudio-theme
 */

namespace Starter\Blockstudio;

defined( 'ABSPATH' ) || exit;

/**
 * Hook in.
 */
function bootstrap(): void {
	add_action( 'admin_notices', __NAMESPACE__ . '\\admin_notice' );

	if ( is_read_only_host() ) {
		add_filter( 'blockstudio/settings/cache/path', __NAMESPACE__ . '\\temp_cache_path' );
	}
}

/**
 * Why Blockstudio cannot run this theme, or an empty string when it can.
 *
 * @param string $installed Installed Blockstudio version, empty when it is missing.
 */
function problem( string $installed ): string {
	if ( '' === $installed ) {
		return __( 'This theme needs Blockstudio. Activate the Blockstudio plugin, or run `composer install --no-dev` in the theme folder.', 'blockstudio-theme' );
	}

	if ( version_compare( $installed, \STARTER_BLOCKSTUDIO_MIN, '<' ) ) {
		return sprintf(
			/* translators: 1: installed Blockstudio version, 2: required version. */
			__( 'This theme is written for Blockstudio %2$s or later; %1$s is installed. Update Blockstudio.', 'blockstudio-theme' ),
			$installed,
			\STARTER_BLOCKSTUDIO_MIN
		);
	}

	return '';
}

/**
 * Tell administrators what is missing.
 */
function admin_notice(): void {
	$problem = problem( defined( 'BLOCKSTUDIO_VERSION' ) ? (string) BLOCKSTUDIO_VERSION : '' );

	if ( '' === $problem || ! current_user_can( 'switch_themes' ) ) {
		return;
	}

	printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $problem ) );
}

/**
 * Whether the code filesystem is read-only: WordPress VIP, or any host that
 * says so by defining STARTER_READ_ONLY_FS as true in wp-config.php.
 */
function is_read_only_host(): bool {
	return defined( 'VIP_GO_APP_ENVIRONMENT' ) || ( defined( 'STARTER_READ_ONLY_FS' ) && true === constant( 'STARTER_READ_ONLY_FS' ) );
}

/**
 * Blockstudio's cache in the temp directory.
 */
function temp_cache_path(): string {
	return trailingslashit( get_temp_dir() ) . 'blockstudio';
}
