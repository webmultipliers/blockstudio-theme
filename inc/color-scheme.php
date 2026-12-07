<?php
/**
 * Light, dark or system colour scheme, driven by theme.json.
 *
 * The dark palette is `settings.custom.dark` in theme.json, slug for slug with
 * the palette. The CSS below overrides WordPress's preset custom properties
 * with it, so theme.json styles, core blocks, block stylesheets and Tailwind
 * utilities (which all read `--wp--preset--color--*`) switch together, with no
 * `dark:` variants in the markup. A site without dark mode deletes
 * `custom.dark` from theme.json; this file then prints nothing and the
 * starter/theme-toggle block renders nothing. A dark-first site
 * (`custom.scheme` "dark", set by design.json) is always dark on screen:
 * no script, no switch, the dark palette on `:root`.
 *
 * The visitor's choice lives only in the browser (localStorage), so a cached
 * or prerendered page is the same document for everyone. A tiny script at
 * the top of <head> applies it before first paint: <html data-theme> holds
 * the scheme in use, <html data-theme-pref> the choice (light, dark, system).
 * Without JavaScript the operating system's preference applies.
 *
 * @package blockstudio-theme
 */

namespace Starter\Color_Scheme;

use Starter\Tokens;

defined( 'ABSPATH' ) || exit;

/** localStorage key for the visitor's choice. */
const STORAGE_KEY = 'starter-scheme';

/**
 * Hook in.
 */
function bootstrap(): void {
	add_action( 'wp_head', __NAMESPACE__ . '\\print_head_script', 0 );
	add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue', 20 );
	add_action( 'enqueue_block_assets', __NAMESPACE__ . '\\enqueue_editor' );
}

/**
 * Whether the site offers a dark scheme.
 */
function has_dark(): bool {
	return [] !== Tokens\dark_palette( Tokens\theme_json() );
}

/**
 * Whether the visitor chooses: light first with a switch to dark. False for
 * a light-only or an always-dark site.
 */
function offers_choice(): bool {
	return 'light-dark' === Tokens\scheme( Tokens\theme_json() );
}

/**
 * Apply the saved choice before anything paints.
 */
function print_head_script(): void {
	if ( 'dark' === Tokens\scheme( Tokens\theme_json() ) ) {
		// Native controls and scrollbars in their dark form.
		echo '<meta name="color-scheme" content="dark">' . "\n";
		return;
	}

	if ( ! offers_choice() ) {
		return;
	}

	echo '<meta name="color-scheme" content="light dark">' . "\n";

	$script = '(function(d,k){var p="system";try{p=localStorage.getItem(k)||p}catch(e){}if(p!=="light"&&p!=="dark")p="system";var r=d.documentElement;r.setAttribute("data-theme-pref",p);r.setAttribute("data-theme",p==="dark"||(p==="system"&&matchMedia("(prefers-color-scheme: dark)").matches)?"dark":"light")})(document,%s);';

	wp_print_inline_script_tag( sprintf( $script, (string) wp_json_encode( STORAGE_KEY ) ), [ 'id' => 'starter-color-scheme' ] );
}

/**
 * The dark overrides: WordPress's preset properties pointed at the dark palette.
 *
 * An always-dark site gets them on `:root:root`, which outranks WordPress's
 * `:root` rule wherever the two print (the editor prints its own later).
 * Otherwise `:root[data-theme=dark]` outranks the `:root` rule WordPress prints for the
 * presets. The media query covers visitors without JavaScript. Both apply to
 * screens only (global-styles.css has the print styles).
 */
function dark_css(): string {
	$vars = '';

	foreach ( array_keys( Tokens\dark_palette( Tokens\theme_json() ) ) as $slug ) {
		$slug  = Tokens\kebab( $slug );
		$vars .= sprintf( '--wp--preset--color--%1$s:var(--wp--custom--dark--%1$s);', $slug );
	}

	if ( '' === $vars ) {
		return '';
	}

	$vars .= 'color-scheme:dark;';

	// Screens only: paper is white, so a page printed from the dark scheme
	// prints in the light palette.
	if ( 'dark' === Tokens\scheme( Tokens\theme_json() ) ) {
		return '@media screen{:root:root{' . $vars . '}}';
	}

	return '@media screen{:root[data-theme=dark]{' . $vars . '}}@media screen and (prefers-color-scheme:dark){:root:not([data-theme]){' . $vars . '}}';
}

/**
 * Print the overrides after WordPress's global styles.
 */
function enqueue(): void {
	$css = dark_css();

	if ( '' !== $css ) {
		wp_register_style( 'starter-color-scheme', false, [ 'global-styles' ], \STARTER_VERSION );
		wp_enqueue_style( 'starter-color-scheme' );
		wp_add_inline_style( 'starter-color-scheme', $css );
	}
}

/**
 * An always-dark site is dark in the block editor too, so editors see what
 * visitors see. A site with a switch keeps the editor light.
 */
function enqueue_editor(): void {
	if ( ! is_admin() || 'dark' !== Tokens\scheme( Tokens\theme_json() ) ) {
		return;
	}

	wp_register_style( 'starter-color-scheme-editor', false, [], \STARTER_VERSION );
	wp_enqueue_style( 'starter-color-scheme-editor' );
	wp_add_inline_style( 'starter-color-scheme-editor', dark_css() );
}
