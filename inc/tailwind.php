<?php
/**
 * Tailwind CSS v4, compiled by Blockstudio on the server, fed from theme.json.
 *
 * theme.json is the only token source. The @theme block below is built from
 * WordPress's global settings and points at WordPress's own CSS custom
 * properties, so `bg-primary` compiles to `var(--wp--preset--color--primary)`.
 * A palette change in theme.json needs no change here, the Site Editor's
 * pickers and the utilities can never drift apart, and the dark scheme
 * (inc/color-scheme.php) switches utilities and core blocks alike because it
 * only overrides those custom properties.
 *
 * Tailwind's own colours, text sizes, radii, shadows and breakpoints are
 * cleared, so `bg-red-500` or `text-4xl` produce nothing and everything stays
 * on the brand. The numeric spacing scale (`p-4`, `gap-6`) stays for one-off
 * layout; named steps (`gap-m`, `py-xl`) are theme.json's spacing sizes.
 *
 * Two deliberate departures from Blockstudio's default `@import "tailwindcss"`:
 *
 * - No Preflight. WordPress and theme.json already style the document, and
 *   Preflight strips list bullets, heading sizes and image display from post
 *   content that the theme does not write.
 * - Utilities are unlayered. WordPress prints theme.json and core block styles
 *   outside any cascade layer, and unlayered CSS beats every layer whatever the
 *   specificity, so layered utilities could not even beat `a { color }`.
 *   Unlayered, a utility wins over element and `:where()` selectors and ties
 *   with single classes (Tailwind prints last, so it wins those too). Rules
 *   with higher specificity still need the `!` modifier (`border-0!`).
 *
 * Every class in the final HTML is a candidate, post content and plugin markup
 * included. If content or plugins on a site carry class names that collide
 * with utilities (`container`, `hidden`, `table`, `block`), set
 * STARTER_TAILWIND_PREFIX to `tw` before writing markup: every utility then
 * needs `tw:` (`tw:flex`), and nothing else can match one by accident.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

/** Utility prefix, without the colon. Empty for none. Decide once, at the start of a project. */
const STARTER_TAILWIND_PREFIX = '';

/**
 * Swap Blockstudio's `@import "tailwindcss";` for theme and utilities
 * without Preflight, then append the theme.json tokens.
 */
add_filter(
	'blockstudio/tailwind/css',
	static function ( string $css ): string {
		$css = (string) preg_replace( '/@import\s+[\'"]tailwindcss[\'"]\s*;/', '', $css );

		return starter_tailwind_imports() . "\n" . starter_tailwind_theme() . "\n" . $css;
	}
);

/**
 * The Tailwind imports: theme variables layered, utilities unlayered.
 */
function starter_tailwind_imports(): string {
	$prefix = '' === STARTER_TAILWIND_PREFIX ? '' : ' prefix(' . STARTER_TAILWIND_PREFIX . ')';

	return implode(
		"\n",
		[
			'@layer theme, base, components, utilities;',
			'@import "tailwindcss/theme.css" layer(theme)' . $prefix . ';',
			'@import "tailwindcss/utilities.css"' . $prefix . ';',
		]
	);
}

/**
 * WordPress's CSS custom property for a theme.json `settings.custom` value.
 *
 * Mirrors WP_Theme_JSON: camelCase keys become kebab-case.
 *
 * @param string ...$path Keys under settings.custom.
 */
function starter_custom_var( string ...$path ): string {
	return 'var(--wp--custom--' . implode( '--', array_map( '_wp_to_kebab_case', $path ) ) . ')';
}

/**
 * The @theme block, built from theme.json.
 */
function starter_tailwind_theme(): string {
	$settings = wp_get_global_settings();
	$custom   = $settings['custom'] ?? [];
	$lines    = [
		'--color-*: initial;',
		'--text-*: initial;',
		'--breakpoint-*: initial;',
		'--radius-*: initial;',
		'--shadow-*: initial;',
		'--container-content: var(--wp--style--global--content-size);',
		'--container-wide: var(--wp--style--global--wide-size);',
	];

	foreach ( $settings['color']['palette']['theme'] ?? [] as $color ) {
		$lines[] = sprintf( '--color-%1$s: var(--wp--preset--color--%1$s);', sanitize_key( $color['slug'] ) );
	}

	// Added, not cleared: clearing `--font-*` would also clear font weights.
	foreach ( $settings['typography']['fontFamilies']['theme'] ?? [] as $family ) {
		$lines[] = sprintf( '--font-%1$s: var(--wp--preset--font-family--%1$s);', sanitize_key( $family['slug'] ) );
	}

	foreach ( $settings['typography']['fontSizes']['theme'] ?? [] as $size ) {
		$lines[] = sprintf( '--text-%1$s: var(--wp--preset--font-size--%1$s);', sanitize_key( $size['slug'] ) );
	}

	foreach ( $settings['spacing']['spacingSizes']['theme'] ?? [] as $step ) {
		$lines[] = sprintf( '--spacing-%1$s: var(--wp--preset--spacing--%1$s);', sanitize_key( $step['slug'] ) );
	}

	foreach ( array_keys( $custom['radius'] ?? [] ) as $name ) {
		$lines[] = sprintf( '--radius-%s: %s;', sanitize_key( (string) $name ), starter_custom_var( 'radius', (string) $name ) );
	}

	foreach ( $settings['shadow']['presets']['theme'] ?? [] as $shadow ) {
		$lines[] = sprintf( '--shadow-%1$s: var(--wp--preset--shadow--%1$s);', sanitize_key( $shadow['slug'] ) );
	}

	// Media queries cannot read custom properties, so breakpoints are copied
	// as literal values, in ascending order as Tailwind needs them.
	$breakpoints = array_filter( $custom['breakpoint'] ?? [], 'is_string' );
	uasort( $breakpoints, static fn ( string $a, string $b ): int => (float) $a <=> (float) $b );
	foreach ( $breakpoints as $name => $value ) {
		$lines[] = sprintf( '--breakpoint-%s: %s;', sanitize_key( (string) $name ), $value );
	}

	return "@theme inline {\n\t" . implode( "\n\t", $lines ) . "\n}";
}
