<?php
/**
 * Blockstudio dependency check.
 *
 * Without Blockstudio the theme's blocks, templates, parts and Tailwind are
 * all missing: WordPress falls back to templates/index.html, the one native
 * template, so the site still renders, but plainly. Say so in wp-admin
 * instead of letting it look like a styling bug.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Why Blockstudio cannot run this theme, or an empty string when it can.
 */
function starter_blockstudio_problem(): string {
	if ( ! defined( 'BLOCKSTUDIO_VERSION' ) ) {
		return __( 'This theme needs Blockstudio. Activate the Blockstudio plugin, or run `composer install --no-dev` in the theme folder.', 'blockstudio-theme' );
	}

	if ( version_compare( (string) BLOCKSTUDIO_VERSION, STARTER_BLOCKSTUDIO_MIN, '<' ) ) {
		return sprintf(
			/* translators: 1: installed Blockstudio version, 2: required version. */
			__( 'This theme is written for Blockstudio %2$s or later; %1$s is installed. Update Blockstudio.', 'blockstudio-theme' ),
			(string) BLOCKSTUDIO_VERSION,
			STARTER_BLOCKSTUDIO_MIN
		);
	}

	return '';
}

add_action(
	'admin_notices',
	static function (): void {
		$problem = starter_blockstudio_problem();

		if ( '' === $problem || ! current_user_can( 'switch_themes' ) ) {
			return;
		}

		printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $problem ) );
	}
);
