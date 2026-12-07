<?php
/**
 * Tailwind CSS v4, compiled by Blockstudio on the server, fed from theme.json.
 *
 * theme.json is the only token source. scripts/tokens.php writes its tokens
 * to tailwind.css as an `@theme` block (Tokens\tailwind_theme()), and
 * scripts/check.php fails the build when that file is stale. The file is
 * committed rather than built per request for two reasons: Blockstudio's
 * PHPStan reads it to validate every utility in the markup, and a request
 * never parses theme.json to compile CSS.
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
 * with utilities (`container`, `hidden`, `table`, `block`), set PREFIX to `tw`
 * before writing markup: every utility then needs `tw:` (`tw:flex`), and
 * nothing else can match one by accident.
 *
 * @package blockstudio-theme
 */

namespace Starter\Tailwind;

defined( 'ABSPATH' ) || exit;

/** Utility prefix, without the colon. Empty for none. Decide once, at the start of a project. */
const PREFIX = '';

/**
 * Hook in.
 */
function bootstrap(): void {
	add_filter( 'blockstudio/tailwind/css', __NAMESPACE__ . '\\css' );
}

/**
 * Swap Blockstudio's `@import "tailwindcss";` for theme and utilities
 * without Preflight, then add the theme.json tokens.
 *
 * @param string $css Tailwind source Blockstudio is about to compile.
 */
function css( string $css ): string {
	$css = (string) preg_replace( '/@import\s+[\'"]tailwindcss[\'"]\s*;/', '', $css, -1, $replaced );

	// Blockstudio 7.7.15 starts the source with exactly that import. If a
	// later version writes it differently, Preflight and layered utilities
	// would come back with no error, so say so where CI and logs see it.
	if ( 0 === $replaced ) {
		wp_trigger_error( __FUNCTION__, 'Blockstudio\'s Tailwind source no longer starts with @import "tailwindcss"; the theme could not remove Preflight. Update the pattern in inc/tailwind.php.' );
	}

	return imports() . "\n" . tokens() . "\n" . $css;
}

/**
 * The Tailwind imports: theme variables layered, utilities unlayered.
 */
function imports(): string {
	$prefix = prefix();
	$prefix = '' === $prefix ? '' : ' prefix(' . $prefix . ')';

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
 * The utility prefix: PREFIX, or what a `starter_tailwind_prefix` filter
 * (a child theme, a site plugin) returns. Letters only.
 */
function prefix(): string {
	$prefix = apply_filters( 'starter_tailwind_prefix', PREFIX );

	return is_string( $prefix ) ? (string) preg_replace( '/[^a-z]/', '', strtolower( $prefix ) ) : '';
}

/**
 * The committed `@theme` block (tailwind.css), read once per request.
 */
function tokens(): string {
	/** @var string|null $css */
	static $css = null;

	if ( null === $css ) {
		$path = \STARTER_PATH . '/tailwind.css';
		// phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- a file in this theme, not a URL.
		$css = is_readable( $path ) ? (string) file_get_contents( $path ) : '';
	}

	return $css;
}
