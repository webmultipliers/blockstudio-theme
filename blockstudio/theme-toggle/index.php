<?php
/**
 * Starter/theme-toggle: Light, Dark, System.
 *
 * Server-rendered hidden; script.js reads the choice the head script applied
 * (inc/color-scheme.php) and shows the switch. Without JavaScript there is
 * nothing it could do, so it never shows. Renders nothing at all unless the
 * site offers both schemes (`custom.scheme` light-dark): a light-only or an
 * always-dark site has nothing to switch.
 *
 * Its corners are the site's radius tokens and its words are in the font
 * and weight of the block around it (style.css), so it follows each site's
 * shape and type. A site that wants another look styles
 * `.starter-theme-toggle` in the CSS of the block that renders it.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

if ( ! \Starter\Color_Scheme\offers_choice() ) {
	return;
}

wp_interactivity_state(
	'starter/theme-toggle',
	[
		'pref'  => 'system',
		'ready' => false,
		'key'   => \Starter\Color_Scheme\STORAGE_KEY,
	]
);

$starter_toggle_options = [
	'light'  => __( 'Light', 'blockstudio-theme' ),
	'dark'   => __( 'Dark', 'blockstudio-theme' ),
	'system' => __( 'System', 'blockstudio-theme' ),
];
?>
<div useBlockProps class="starter-theme-toggle inline-flex rounded-md border border-solid border-line p-0.5" role="group" aria-label="<?php esc_attr_e( 'Colour scheme', 'blockstudio-theme' ); ?>" data-wp-interactive="starter/theme-toggle" data-wp-init="callbacks.init" data-wp-bind--hidden="!state.ready" hidden>
	<?php foreach ( $starter_toggle_options as $starter_toggle_value => $starter_toggle_label ) : ?>
		<button type="button" class="min-h-9 cursor-pointer rounded-sm border-0 bg-transparent px-3 text-small text-muted hover:text-contrast aria-pressed:bg-contrast aria-pressed:text-base" data-wp-context='<?php echo esc_attr( (string) wp_json_encode( [ 'value' => $starter_toggle_value ] ) ); ?>' data-wp-on--click="actions.choose" data-wp-bind--aria-pressed="state.isChosen"><?php echo esc_html( $starter_toggle_label ); ?></button>
	<?php endforeach; ?>
</div>
