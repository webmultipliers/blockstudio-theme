<?php
/**
 * WCAG 2 contrast ratios for hex colours.
 *
 * Pure PHP with no WordPress calls: the stylebook block shows these numbers
 * and scripts/check.php fails the build on them, so both read the same maths
 * and the same theme.json pairs (`settings.custom.contrast`).
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Relative luminance of a #rgb or #rrggbb colour, or null if it is not one.
 *
 * @param string $hex Colour.
 */
function starter_luminance( string $hex ): ?float {
	$hex = ltrim( trim( $hex ), '#' );

	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}

	if ( 1 !== preg_match( '/^[0-9a-f]{6}$/i', $hex ) ) {
		return null;
	}

	$channels = array_map(
		static function ( string $pair ): float {
			$c = hexdec( $pair ) / 255;
			return $c <= 0.04045 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
		},
		str_split( $hex, 2 )
	);

	return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

/**
 * Contrast ratio between two colours (1 to 21), or null if either is not hex.
 *
 * @param string $a First colour.
 * @param string $b Second colour.
 */
function starter_contrast( string $a, string $b ): ?float {
	$la = starter_luminance( $a );
	$lb = starter_luminance( $b );

	if ( null === $la || null === $lb ) {
		return null;
	}

	return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
}

/**
 * Every pair in theme.json's `custom.contrast`, checked in both schemes.
 *
 * @param array<string, mixed> $theme_json Decoded theme.json.
 * @return list<array{scheme: string, fg: string, bg: string, min: float, ratio: float|null, ok: bool}>
 */
function starter_contrast_report( array $theme_json ): array {
	$settings = is_array( $theme_json['settings'] ?? null ) ? $theme_json['settings'] : [];
	$light    = [];

	foreach ( (array) ( $settings['color']['palette'] ?? [] ) as $color ) {
		if ( is_array( $color ) && isset( $color['slug'], $color['color'] ) ) {
			$light[ (string) $color['slug'] ] = (string) $color['color'];
		}
	}

	$custom  = is_array( $settings['custom'] ?? null ) ? $settings['custom'] : [];
	$schemes = [ 'light' => $light ];

	if ( is_array( $custom['dark'] ?? null ) && [] !== $custom['dark'] ) {
		$schemes['dark'] = array_merge( $light, array_map( 'strval', $custom['dark'] ) );
	}

	$report = [];

	foreach ( (array) ( $custom['contrast'] ?? [] ) as $pair ) {
		if ( ! is_array( $pair ) || count( $pair ) < 3 ) {
			continue;
		}

		[ $fg, $bg, $min ] = [ (string) $pair[0], (string) $pair[1], (float) $pair[2] ];

		foreach ( $schemes as $scheme => $palette ) {
			$ratio    = isset( $palette[ $fg ], $palette[ $bg ] ) ? starter_contrast( $palette[ $fg ], $palette[ $bg ] ) : null;
			$report[] = [
				'scheme' => $scheme,
				'fg'     => $fg,
				'bg'     => $bg,
				'min'    => $min,
				'ratio'  => $ratio,
				'ok'     => null !== $ratio && $ratio >= $min,
			];
		}
	}

	return $report;
}
