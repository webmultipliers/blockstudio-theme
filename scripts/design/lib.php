<?php
/**
 * The design seed (design.json) and everything derived from it.
 *
 * Pure functions: no file is read or written here. scripts/design.php (the
 * `composer design` command) and scripts/check.php do the I/O and call these,
 * so the command that writes a value and the check that compares it can never
 * disagree on how the value is made. tests/php/DesignTest.php covers them.
 *
 * The seed owns a fixed list of theme.json paths (OWNED). The command writes
 * only those; the check fails when one of them no longer equals what the seed
 * produces. Everything else in theme.json is edited by hand, as before.
 *
 * @package blockstudio-theme
 */

namespace Starter\Design;

// Loaded only by command-line tools; a web request that reaches it does nothing.
if ( 'cli' !== PHP_SAPI ) {
	return;
}

/** theme.json settings paths the seed owns. */
const OWNED = [
	'color.palette',
	'custom.dark',
	'typography.fontFamilies',
	'typography.fontSizes',
	'spacing.spacingSizes',
	'layout.contentSize',
	'layout.wideSize',
	'custom.radius',
	'shadow.presets',
	'custom.heading',
	'custom.motif',
	'custom.scheme',
];

/** The eight palette roles every block reads. */
const ROLES = [ 'base', 'surface', 'contrast', 'muted', 'line', 'primary', 'on-primary', 'accent' ];

/** Role names as editors see them. */
const ROLE_NAMES = [
	'base'       => 'Base',
	'surface'    => 'Surface',
	'contrast'   => 'Contrast',
	'muted'      => 'Muted',
	'line'       => 'Line',
	'primary'    => 'Primary',
	'on-primary' => 'On primary',
	'accent'     => 'Accent',
];

/** Choices the theme can build. The command offers only these. */
const CHOICES = [
	'neutral' => [ 'neutral', 'warm', 'cool', 'tinted' ],
	'scheme'  => [ 'light-dark', 'light', 'dark' ],
	'density' => [ 'airy', 'even', 'dense' ],
	'radius'  => [ 'square', 'soft', 'round' ],
	'shadow'  => [ 'none', 'soft', 'hard' ],
	'motif'   => [ 'none', 'dots', 'grid', 'lines', 'waves' ],
	'header'  => [ 'bar', 'centred', 'minimal' ],
	'footer'  => [ 'compact', 'columns', 'statement' ],
	'hero'    => [ 'stack', 'split', 'cover', 'statement' ],
	'case'    => [ 'none', 'uppercase' ],
	'imagery' => [ 'none', 'illustration', 'photography' ],
];

/**
 * Blocks the boilerplate ships. A home page section built from one of these
 * is the kit; a section that makes a site that site is a block of its own.
 */
const KIT = [ 'hero', 'section', 'features', 'cards', 'faq', 'cta', 'media', 'steps', 'quote', 'gallery' ];

/** Pairs that must pass in both schemes, the same in every theme. */
const CONTRAST = [
	[ 'contrast', 'base', 4.5 ],
	[ 'muted', 'base', 4.5 ],
	[ 'contrast', 'surface', 4.5 ],
	[ 'muted', 'surface', 4.5 ],
	[ 'primary', 'base', 4.5 ],
	[ 'on-primary', 'primary', 4.5 ],
	[ 'accent', 'base', 4.5 ],
	[ 'primary', 'surface', 4.5 ],
	[ 'accent', 'surface', 4.5 ],
];

/**
 * A value at a dotted path, or null.
 *
 * @param array<mixed> $data Any nested array.
 * @param string       $path Keys joined by dots.
 */
function get( array $data, string $path ): mixed {
	foreach ( explode( '.', $path ) as $key ) {
		if ( ! is_array( $data ) || ! array_key_exists( $key, $data ) ) {
			return null;
		}
		$data = $data[ $key ];
	}
	return $data;
}

/**
 * A string at a dotted path, or the fallback.
 *
 * @param array<mixed> $data     Any nested array.
 * @param string       $path     Keys joined by dots.
 * @param string       $fallback Returned when the value is not a non-empty string.
 */
function str( array $data, string $path, string $fallback = '' ): string {
	$value = get( $data, $path );
	if ( is_int( $value ) || is_float( $value ) ) {
		return (string) $value;
	}
	return is_string( $value ) && '' !== trim( $value ) ? trim( $value ) : $fallback;
}

/**
 * Deep merge: values in $over win, lists are replaced whole.
 *
 * @param array<mixed> $base Defaults.
 * @param array<mixed> $over Values that win.
 * @return array<mixed>
 */
function merge( array $base, array $over ): array {
	foreach ( $over as $key => $value ) {
		if ( is_array( $value ) && ! array_is_list( $value ) && isset( $base[ $key ] ) && is_array( $base[ $key ] ) && ! array_is_list( $base[ $key ] ) ) {
			$base[ $key ] = merge( $base[ $key ], $value );
		} else {
			$base[ $key ] = $value;
		}
	}
	return $base;
}

/**
 * The seed with its direction's defaults filled in under it.
 *
 * @param array<mixed> $seed       design.json.
 * @param array<mixed> $directions Direction files by name.
 * @return array<mixed>
 */
function resolve( array $seed, array $directions ): array {
	$name      = str( $seed, 'direction.name' );
	$direction = is_array( $directions[ $name ] ?? null ) ? $directions[ $name ] : [];
	$defaults  = is_array( $direction['defaults'] ?? null ) ? $direction['defaults'] : [];
	return merge( $defaults, $seed );
}

// ---------------------------------------------------------------------------
// Colour.

/**
 * A #rrggbb string, lowercased, or null.
 *
 * @param mixed $value Anything.
 */
function hex( mixed $value ): ?string {
	if ( ! is_string( $value ) ) {
		return null;
	}
	$value = strtolower( trim( $value ) );
	if ( preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $value, $m ) ) {
		return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
	}
	return preg_match( '/^#[0-9a-f]{6}$/', $value ) ? $value : null;
}

/**
 * Red, green and blue, 0 to 255.
 *
 * @return array{0: int, 1: int, 2: int}
 */
function rgb( string $hex ): array {
	$hex = ltrim( (string) \Starter\Design\hex( $hex ), '#' );
	return [ (int) hexdec( substr( $hex, 0, 2 ) ), (int) hexdec( substr( $hex, 2, 2 ) ), (int) hexdec( substr( $hex, 4, 2 ) ) ];
}

/**
 * Hue (0 to 360), saturation and lightness (0 to 1).
 *
 * @return array{0: float, 1: float, 2: float}
 */
function hsl( string $hex ): array {
	[ $r, $g, $b ] = array_map( static fn ( int $c ): float => $c / 255, rgb( $hex ) );
	$max           = max( $r, $g, $b );
	$min           = min( $r, $g, $b );
	$l             = ( $max + $min ) / 2;
	if ( $max === $min ) {
		return [ 0.0, 0.0, $l ];
	}
	$d = $max - $min;
	$s = $l > 0.5 ? $d / ( 2 - $max - $min ) : $d / ( $max + $min );
	if ( $max === $r ) {
		$h = ( $g - $b ) / $d + ( $g < $b ? 6 : 0 );
	} elseif ( $max === $g ) {
		$h = ( $b - $r ) / $d + 2;
	} else {
		$h = ( $r - $g ) / $d + 4;
	}
	return [ $h * 60, $s, $l ];
}

/** A colour from hue (degrees), saturation and lightness (0 to 1). */
function from_hsl( float $h, float $s, float $l ): string {
	$h = fmod( fmod( $h, 360 ) + 360, 360 ) / 360;
	$s = max( 0.0, min( 1.0, $s ) );
	$l = max( 0.0, min( 1.0, $l ) );
	if ( 0.0 === $s ) {
		$r = $l;
		$g = $l;
		$b = $l;
	} else {
		$q   = $l < 0.5 ? $l * ( 1 + $s ) : $l + $s - $l * $s;
		$p   = 2 * $l - $q;
		$hue = static function ( float $t ) use ( $p, $q ): float {
			$t = $t < 0 ? $t + 1 : ( $t > 1 ? $t - 1 : $t );
			if ( $t < 1 / 6 ) {
				return $p + ( $q - $p ) * 6 * $t;
			}
			if ( $t < 1 / 2 ) {
				return $q;
			}
			if ( $t < 2 / 3 ) {
				return $p + ( $q - $p ) * ( 2 / 3 - $t ) * 6;
			}
			return $p;
		};
		$r   = $hue( $h + 1 / 3 );
		$g   = $hue( $h );
		$b   = $hue( $h - 1 / 3 );
	}
	return sprintf( '#%02x%02x%02x', (int) round( $r * 255 ), (int) round( $g * 255 ), (int) round( $b * 255 ) );
}

/** WCAG contrast ratio of two colours. */
function ratio( string $a, string $b ): float {
	return (float) \Starter\Tokens\contrast( $a, $b );
}

/**
 * Move a colour's lightness, one step at a time, until it reaches $min
 * against every background. Darker for a light scheme, lighter for a dark one.
 *
 * @param string       $color       Starting colour.
 * @param list<string> $backgrounds Colours it sits on.
 * @param float        $min         Contrast floor.
 * @param bool         $darker      Direction to move.
 */
function readable( string $color, array $backgrounds, float $min, bool $darker ): string {
	[ $h, $s, $l ] = hsl( $color );
	for ( $i = 0; $i < 100; $i++ ) {
		$ok = true;
		foreach ( $backgrounds as $bg ) {
			if ( ratio( $color, $bg ) < $min ) {
				$ok = false;
				break;
			}
		}
		if ( $ok ) {
			return $color;
		}
		$l     = $darker ? $l - 0.01 : $l + 0.01;
		$color = from_hsl( $h, $s, $l );
	}
	return $darker ? '#000000' : '#ffffff';
}

/** Distance between two colours in RGB space, 0 to about 441. */
function distance( string $a, string $b ): float {
	[ $r1, $g1, $b1 ] = rgb( $a );
	[ $r2, $g2, $b2 ] = rgb( $b );
	return sqrt( ( $r1 - $r2 ) ** 2 + ( $g1 - $g2 ) ** 2 + ( $b1 - $b2 ) ** 2 );
}

/**
 * The palette in both schemes, derived from one or two brand colours.
 *
 * Neutrals take their hue from the `neutral` setting (warm, cool, tinted by
 * the brand, or plain grey). Brand colours are moved only as far as their
 * contrast floors need, and every move is reported in `notes`. Explicit
 * `roles` and `dark_roles` in the seed win over anything derived.
 *
 * @param array<mixed> $seed Resolved seed.
 * @return array{light: array<string, string>, dark: array<string, string>|null, notes: list<string>}
 */
function palette( array $seed ): array {
	$notes   = [];
	$given   = hex( get( $seed, 'palette.primary' ) ) ?? '#1d4ed8';
	$neutral = str( $seed, 'palette.neutral', 'neutral' );
	$tint    = str( $seed, 'palette.dark_tint', 'neutral' );
	[ $h, $s ] = hsl( $given );

	[ $nh, $ns ] = match ( $neutral ) {
		'warm'   => [ 38.0, 0.32 ],
		'cool'   => [ 215.0, 0.28 ],
		'tinted' => [ $h, min( 0.32, $s * 0.45 ) ],
		default  => [ $h, 0.0 ],
	};

	$light            = [];
	$light['base']    = from_hsl( $nh, $ns, 0.985 );
	$light['surface'] = from_hsl( $nh, $ns * 1.1, 0.95 );
	$light['line']    = from_hsl( $nh, $ns * 0.8, 0.88 );
	$light['contrast'] = from_hsl( $nh, min( $ns, 0.22 ), 0.11 );
	$light['muted']   = readable( from_hsl( $nh, min( $ns, 0.14 ), 0.4 ), [ $light['base'], $light['surface'] ], 4.5, true );

	$primary = readable( $given, [ $light['base'], $light['surface'] ], 4.5, true );
	if ( $primary !== $given ) {
		$notes[] = "primary darkened from $given to $primary so text links pass 4.5:1";
	}
	$light['primary']    = $primary;
	$light['on-primary'] = ratio( $light['base'], $primary ) >= 4.5 ? $light['base'] : $light['contrast'];

	$accent_given    = hex( get( $seed, 'palette.accent' ) ) ?? from_hsl( $h + 150, max( 0.55, $s ), 0.4 );
	$light['accent'] = readable( $accent_given, [ $light['base'], $light['surface'] ], 4.5, true );
	if ( null !== hex( get( $seed, 'palette.accent' ) ) && $light['accent'] !== $accent_given ) {
		$notes[] = "accent darkened from $accent_given to {$light['accent']} so it passes 4.5:1";
	}

	$roles = get( $seed, 'palette.roles' );
	foreach ( is_array( $roles ) ? $roles : [] as $role => $value ) {
		if ( in_array( $role, ROLES, true ) && null !== hex( $value ) ) {
			$light[ (string) $role ] = (string) hex( $value );
			// An explicit value was chosen on purpose: no note about moving it.
			$notes = array_values( array_filter( $notes, static fn ( string $n ): bool => ! str_starts_with( $n, (string) $role . ' ' ) ) );
		}
	}

	$ordered = [];
	foreach ( ROLES as $role ) {
		$ordered[ $role ] = $light[ $role ];
	}
	$light = $ordered;

	if ( 'light' === str( $seed, 'palette.scheme', 'light-dark' ) ) {
		return [
			'light' => $light,
			'dark'  => null,
			'notes' => $notes,
		];
	}

	[ $dh, $ds ] = 'brand' === $tint ? [ $h, min( 0.3, $s * 0.5 ) ] : [ $nh, min( $ns, 0.12 ) ];

	$dark             = [];
	$dark['base']     = from_hsl( $dh, $ds, 0.07 );
	$dark['surface']  = from_hsl( $dh, $ds, 0.115 );
	$dark['line']     = from_hsl( $dh, $ds, 0.2 );
	$dark['contrast'] = from_hsl( $dh, min( $ds, 0.1 ), 0.95 );
	$dark['muted']    = readable( from_hsl( $dh, min( $ds, 0.1 ), 0.68 ), [ $dark['base'], $dark['surface'] ], 4.5, false );

	[ $ph, $ps, $pl ]   = hsl( $light['primary'] );
	$dark['primary']    = readable( from_hsl( $ph, $ps, max( $pl, 0.62 ) ), [ $dark['base'], $dark['surface'] ], 4.5, false );
	$dark['on-primary'] = ratio( $dark['base'], $dark['primary'] ) >= 4.5 ? $dark['base'] : '#000000';
	[ $ah, $as, $al ]   = hsl( $light['accent'] );
	$dark['accent']     = readable( from_hsl( $ah, $as, max( $al, 0.62 ) ), [ $dark['base'], $dark['surface'] ], 4.5, false );

	$dark_roles = get( $seed, 'palette.dark_roles' );
	foreach ( is_array( $dark_roles ) ? $dark_roles : [] as $role => $value ) {
		if ( in_array( $role, ROLES, true ) && null !== hex( $value ) ) {
			$dark[ (string) $role ] = (string) hex( $value );
		}
	}

	$ordered_dark = [];
	foreach ( ROLES as $role ) {
		$ordered_dark[ $role ] = $dark[ $role ];
	}

	return [
		'light' => $light,
		'dark'  => $ordered_dark,
		'notes' => $notes,
	];
}

// ---------------------------------------------------------------------------
// Type, space and shape.

/** A rem length with at most four decimals and no trailing zeros. */
function rem( float $value ): string {
	return rtrim( rtrim( number_format( $value, 4, '.', '' ), '0' ), '.' ) . 'rem';
}

/**
 * One family entry for theme.json.
 *
 * @param string       $slug      theme.json slug (sans, display, mono).
 * @param string       $font      Library slug, or "system".
 * @param array<mixed> $catalogue scripts/design/fonts.json, plus manual entries.
 * @param bool         $faces     Whether to declare its files (false when another slug already does).
 * @return array<string, mixed>
 */
function family( string $slug, string $font, array $catalogue, bool $faces ): array {
	$names = [
		'sans'    => 'Body',
		'display' => 'Display',
		'mono'    => 'Monospace',
	];
	if ( 'system' === $font || ! is_array( $catalogue[ $font ] ?? null ) ) {
		$stack = 'mono' === $slug ? 'ui-monospace, SFMono-Regular, Menlo, Consolas, monospace' : ( 'display' === $slug ? 'ui-serif, Georgia, serif' : 'ui-sans-serif, system-ui, sans-serif' );
		return [
			'slug'       => $slug,
			'name'       => 'mono' === $slug ? 'Monospace' : 'System',
			'fontFamily' => $stack,
		];
	}

	$entry = $catalogue[ $font ];
	$name  = str( $entry, 'name', $font );
	$out   = [
		'slug'       => $slug,
		'name'       => $name,
		'fontFamily' => '"' . $name . '", ' . str( $entry, 'stack', 'sans-serif' ),
	];
	unset( $names );

	if ( $faces ) {
		$styles = ! empty( $entry['italic'] ) ? [ 'normal', 'italic' ] : [ 'normal' ];
		$out['fontFace'] = [];
		foreach ( $styles as $style ) {
			$face = [
				'fontFamily'  => $name,
				'fontStyle'   => $style,
				'fontWeight'  => str( $entry, 'weight', '400' ),
			];
			if ( '' !== str( $entry, 'stretch' ) ) {
				$face['fontStretch'] = str( $entry, 'stretch' );
			}
			$face['fontDisplay'] = 'swap';
			$face['src']         = [ "file:./assets/fonts/$font-latin-variable-$style.woff2" ];
			$out['fontFace'][]   = $face;
		}
	}
	return $out;
}

/**
 * The library slugs a seed uses, display first.
 *
 * @param array<mixed> $seed Resolved seed.
 * @return array{display: string, body: string, mono: string}
 */
function fonts( array $seed ): array {
	$body = str( $seed, 'type.body', 'archivo' );
	return [
		'display' => str( $seed, 'type.display', $body ),
		'body'    => $body,
		'mono'    => str( $seed, 'type.mono', 'system' ),
	];
}

/**
 * fontFamilies for theme.json: sans (body), display (headings), mono.
 *
 * @param array<mixed> $seed      Resolved seed.
 * @param array<mixed> $catalogue Font library.
 * @return list<array<string, mixed>>
 */
function font_families( array $seed, array $catalogue ): array {
	$f = fonts( $seed );
	return [
		family( 'sans', $f['body'], $catalogue, true ),
		family( 'display', $f['display'], $catalogue, $f['display'] !== $f['body'] ),
		family( 'mono', $f['mono'], $catalogue, ! in_array( $f['mono'], [ $f['body'], $f['display'] ], true ) ),
	];
}

/**
 * The six sizes from a base and a ratio. Explicit `type.sizes` win.
 *
 * Steps are tuned so a 1.25 ratio on a 1.0625rem base reads like a
 * conventional web scale, and a steep ratio does not run off a phone:
 * the larger sizes are fluid down to a floor.
 *
 * @param array<mixed> $seed Resolved seed.
 * @return list<array<string, mixed>>
 */
function font_sizes( array $seed ): array {
	$explicit = get( $seed, 'type.sizes' );
	if ( is_array( $explicit ) && array_is_list( $explicit ) && [] !== $explicit ) {
		return array_values( array_filter( $explicit, 'is_array' ) );
	}

	$base  = (float) str( $seed, 'type.base', '1.0625' );
	$ratio = max( 1.1, min( 1.6, (float) str( $seed, 'type.scale', '1.25' ) ) );
	$steps = [
		[ 'large', 'Large', 1.0, 0.88 ],
		[ 'x-large', 'X-Large', 2.25, 0.78 ],
		[ 'xx-large', 'XX-Large', 3.75, 0.72 ],
		[ 'huge', 'Huge', 5.75, 0.6 ],
	];
	$out   = [
		[ 'slug' => 'small', 'name' => 'Small', 'size' => rem( $base * 0.825 ), 'fluid' => false ],
		[ 'slug' => 'medium', 'name' => 'Medium', 'size' => rem( $base ), 'fluid' => false ],
	];
	foreach ( $steps as [ $slug, $name, $power, $floor ] ) {
		$size  = min( $base * $ratio ** $power, 7.0 );
		$min   = max( $base * 1.05, $size * $floor );
		$out[] = [
			'slug'  => $slug,
			'name'  => $name,
			'size'  => rem( $size ),
			'fluid' => [
				'min' => rem( $min ),
				'max' => rem( $size ),
			],
		];
	}
	return $out;
}

/**
 * The six spacing steps. `even` is the boilerplate's rhythm; airy and dense
 * scale it. Explicit `rhythm.spacing` wins.
 *
 * @param array<mixed> $seed Resolved seed.
 * @return list<array<string, string>>
 */
function spacing( array $seed ): array {
	$explicit = get( $seed, 'rhythm.spacing' );
	if ( is_array( $explicit ) && array_is_list( $explicit ) && [] !== $explicit ) {
		return array_values( array_filter( $explicit, 'is_array' ) );
	}

	$f     = match ( str( $seed, 'rhythm.density', 'even' ) ) {
		'airy'  => 1.35,
		'dense' => 0.78,
		default => 1.0,
	};
	$vw    = static fn ( float $v ): string => rtrim( rtrim( number_format( $v, 2, '.', '' ), '0' ), '.' ) . 'vw';
	$fluid = static fn ( float $min, float $mid, float $max ): string => 'clamp(' . rem( $min * $f ) . ', ' . $vw( $mid * $f ) . ', ' . rem( $max * $f ) . ')';
	return [
		[ 'slug' => 'xs', 'name' => 'XS', 'size' => rem( 0.5 * $f ) ],
		[ 'slug' => 's', 'name' => 'S', 'size' => rem( 1.0 * $f ) ],
		[ 'slug' => 'm', 'name' => 'M', 'size' => $fluid( 1.25, 3, 1.5 ) ],
		[ 'slug' => 'l', 'name' => 'L', 'size' => $fluid( 1.75, 4, 2.5 ) ],
		[ 'slug' => 'xl', 'name' => 'XL', 'size' => $fluid( 2.5, 6, 4 ) ],
		[ 'slug' => 'xxl', 'name' => 'XXL', 'size' => $fluid( 3.5, 9, 6 ) ],
	];
}

/**
 * Corner radii by character. Explicit `shape.radii` wins.
 *
 * @param array<mixed> $seed Resolved seed.
 * @return array<string, string>
 */
function radii( array $seed ): array {
	$explicit = get( $seed, 'shape.radii' );
	if ( is_array( $explicit ) && [] !== $explicit ) {
		return array_map( 'strval', array_filter( $explicit, 'is_string' ) );
	}
	return match ( str( $seed, 'shape.radius', 'soft' ) ) {
		'square' => [ 'sm' => '0', 'md' => '0', 'lg' => '0', 'full' => '9999px' ],
		'round'  => [ 'sm' => '0.5rem', 'md' => '1rem', 'lg' => '1.75rem', 'full' => '9999px' ],
		default  => [ 'sm' => '0.25rem', 'md' => '0.5rem', 'lg' => '1rem', 'full' => '9999px' ],
	};
}

/**
 * Shadow presets by character. Hard shadows are offset blocks in the text
 * colour, so they follow the dark scheme. Explicit `shape.shadows` wins.
 *
 * @param array<mixed> $seed Resolved seed.
 * @return list<array<string, string>>
 */
function shadows( array $seed ): array {
	$explicit = get( $seed, 'shape.shadows' );
	if ( is_array( $explicit ) && array_is_list( $explicit ) && [] !== $explicit ) {
		return array_values( array_filter( $explicit, 'is_array' ) );
	}
	[ $sm, $md ] = match ( str( $seed, 'shape.shadow', 'soft' ) ) {
		'none'  => [ 'none', 'none' ],
		'hard'  => [ '2px 2px 0 var(--wp--preset--color--contrast)', '5px 5px 0 var(--wp--preset--color--contrast)' ],
		default => [ '0 1px 2px rgb(0 0 0 / 0.08)', '0 4px 16px rgb(0 0 0 / 0.1)' ],
	};
	return [
		[ 'slug' => 'sm', 'name' => 'Small', 'shadow' => $sm ],
		[ 'slug' => 'md', 'name' => 'Medium', 'shadow' => $md ],
	];
}

/**
 * Every value the seed owns, by settings path. A null value means the key
 * is removed (custom.dark on a light-only site).
 *
 * @param array<mixed> $seed      Resolved seed.
 * @param array<mixed> $catalogue Font library.
 * @return array<string, mixed>
 */
function tokens( array $seed, array $catalogue ): array {
	$colors  = palette( $seed );
	$palette = [];
	foreach ( $colors['light'] as $slug => $color ) {
		$palette[] = [
			'slug'  => $slug,
			'name'  => ROLE_NAMES[ $slug ] ?? $slug,
			'color' => $color,
		];
	}
	$dark  = $colors['dark'];
	$extra = get( $seed, 'palette.extra' );
	foreach ( is_array( $extra ) ? $extra : [] as $item ) {
		$slug  = is_array( $item ) ? str( $item, 'slug' ) : '';
		$color = is_array( $item ) ? hex( $item['color'] ?? null ) : null;
		if ( '' === $slug || null === $color || in_array( $slug, ROLES, true ) ) {
			continue;
		}
		$palette[] = [
			'slug'  => $slug,
			'name'  => str( $item, 'name', ucfirst( $slug ) ),
			'color' => $color,
		];
		if ( null !== $dark ) {
			$dark[ $slug ] = hex( $item['dark'] ?? null ) ?? $color;
		}
	}

	return [
		'color.palette'           => $palette,
		'custom.dark'             => $dark,
		'typography.fontFamilies' => font_families( $seed, $catalogue ),
		'typography.fontSizes'    => font_sizes( $seed ),
		'spacing.spacingSizes'    => spacing( $seed ),
		'layout.contentSize'      => str( $seed, 'rhythm.content', '44rem' ),
		'layout.wideSize'         => str( $seed, 'rhythm.wide', '72rem' ),
		'custom.radius'           => radii( $seed ),
		'shadow.presets'          => shadows( $seed ),
		'custom.heading'          => [
			'weight'     => str( $seed, 'type.heading.weight', '700' ),
			'transform'  => str( $seed, 'type.heading.case', 'none' ),
			'tracking'   => str( $seed, 'type.heading.tracking', '-0.01em' ),
			'lineHeight' => str( $seed, 'type.heading.leading', '1.15' ),
		],
		'custom.motif'            => [
			'pattern' => str( $seed, 'motif', 'none' ),
		],
		// light-dark: light first, a switch to dark. light: no dark palette.
		// dark: always the dark palette on screen, no switch; the light one
		// is kept for print and as the base theme.json palette.
		'custom.scheme'           => str( $seed, 'palette.scheme', 'light-dark' ),
	];
}

/**
 * theme.json with the owned paths replaced. Key order elsewhere is kept.
 *
 * @param array<mixed>         $theme  theme.json.
 * @param array<string, mixed> $tokens From tokens().
 * @return array<mixed>
 */
function apply( array $theme, array $tokens ): array {
	foreach ( $tokens as $path => $value ) {
		$keys = explode( '.', 'settings.' . $path );
		$last = (string) array_pop( $keys );
		$ref  = &$theme;
		foreach ( $keys as $key ) {
			if ( ! isset( $ref[ $key ] ) || ! is_array( $ref[ $key ] ) ) {
				$ref[ $key ] = [];
			}
			$ref = &$ref[ $key ];
		}
		if ( null === $value ) {
			unset( $ref[ $last ] );
		} else {
			$ref[ $last ] = $value;
		}
		unset( $ref );
	}
	return $theme;
}

/**
 * Owned paths whose value in theme.json differs from the seed's.
 *
 * @param array<mixed>         $theme  theme.json.
 * @param array<string, mixed> $tokens From tokens().
 * @return list<string>
 */
function drift( array $theme, array $tokens ): array {
	$out = [];
	foreach ( $tokens as $path => $value ) {
		if ( get( $theme, 'settings.' . $path ) != $value ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- key order inside a preset does not matter.
			$out[] = $path;
		}
	}
	return $out;
}

// ---------------------------------------------------------------------------
// Pages.

/**
 * The top-level sections of a page source, in order: for each, the theme
 * block that does its job (the first theme block inside it, or the section
 * itself when it holds only core blocks) and that block's layout.
 *
 * A theme pattern placed at the top level
 * (`<block name="core/pattern" slug="blockstudio/starter-x" />`) counts as
 * the sections in `bs-patterns/x/index.php`, so content two pages share can
 * live once in a pattern and still tell the home page's story.
 *
 * @param string $source   Page markup.
 * @param string $ns       Block namespace (starter, or a project's).
 * @param string $patterns The theme's bs-patterns folder, to read placed patterns; empty to skip.
 * @param int    $nest     Nesting guard for patterns that place patterns.
 * @return list<array{block: string, layout: string}>
 */
function story( string $source, string $ns, string $patterns = '', int $nest = 0 ): array {
	$source = (string) preg_replace( '/<!--.*?-->/s', '', $source );
	$void   = [ 'img', 'br', 'hr', 'input', 'meta', 'link', 'source', 'col', 'wbr' ];
	$depth  = 0;
	$out    = [];
	$index  = -1;

	preg_match_all( '#<(/?)([a-zA-Z][\w:-]*)((?:[^>"\']|"[^"]*"|\'[^\']*\')*?)(/?)>#', $source, $tags, PREG_SET_ORDER );
	foreach ( $tags as $tag ) {
		[ , $closing, $name, $attrs, $self ] = $tag;
		$name   = strtolower( $name );
		$theme  = str_starts_with( $name, "bs:$ns-" ) ? substr( $name, strlen( "bs:$ns-" ) ) : '';
		$layout = preg_match( '/\slayout=(["\'])(.*?)\1/', $attrs, $m ) ? $m[2] : '';

		if ( '/' === $closing ) {
			$depth = max( 0, $depth - 1 );
			continue;
		}

		if ( 0 === $depth && 'block' === $name && '' !== $patterns && $nest < 3
			&& preg_match( '/\sname=(["\'])core\/pattern\1/', $attrs )
			&& preg_match( '/\sslug=(["\'])(?:blockstudio\/)?' . preg_quote( $ns, '/' ) . '-([a-z0-9-]+)\1/', $attrs, $slug )
			&& is_readable( "$patterns/{$slug[2]}/index.php" ) ) {
			foreach ( story( (string) file_get_contents( "$patterns/{$slug[2]}/index.php" ), $ns, $patterns, $nest + 1 ) as $entry ) {
				++$index;
				$out[ $index ] = $entry + [ 'inner' => true ];
			}
		} elseif ( 0 === $depth ) {
			++$index;
			$out[ $index ] = [
				'block'  => '' !== $theme ? $theme : $name,
				'layout' => $layout,
				'inner'  => false,
			];
		} elseif ( '' !== $theme && $index >= 0 && 'section' === $out[ $index ]['block'] && ! $out[ $index ]['inner'] ) {
			$out[ $index ] = [
				'block'  => $theme,
				'layout' => $layout,
				'inner'  => true,
			];
		}

		if ( '/' !== $self && ! in_array( $name, $void, true ) ) {
			++$depth;
		}
	}

	return array_map(
		static fn ( array $entry ): array => [
			'block'  => $entry['block'],
			'layout' => $entry['layout'],
		],
		$out
	);
}

/**
 * The layout attribute on the first tag of a block in a part source, or the
 * block's default.
 */
function part_layout( string $source, string $tag, string $fallback ): string {
	if ( preg_match( '#<' . preg_quote( $tag, '#' ) . '\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>#', $source, $m ) && preg_match( '/\slayout=(["\'])(.*?)\1/', $m[1], $l ) ) {
		return $l[2];
	}
	return $fallback;
}

/**
 * Set (or add) one attribute on the first tag of a block in a source.
 */
function set_attribute( string $source, string $tag, string $attr, string $value ): string {
	$quoted = str_contains( $value, '"' ) ? "'" . $value . "'" : '"' . $value . '"';
	return (string) preg_replace_callback(
		'#<' . preg_quote( $tag, '#' ) . '\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*?)(\s*/?)>#',
		static function ( array $m ) use ( $tag, $attr, $quoted ): string {
			$attrs = (string) preg_replace( '/\s' . preg_quote( $attr, '/' ) . '=("[^"]*"|\'[^\']*\')/', '', $m[1] );
			return '<' . $tag . $attrs . ' ' . $attr . '=' . $quoted . $m[2] . '>';
		},
		$source,
		1
	);
}

// ---------------------------------------------------------------------------
// Distance from the boilerplate.

/**
 * What the boilerplate comparison looks at.
 *
 * @param array<mixed>                                 $theme theme.json.
 * @param list<array{block: string, layout: string}> $home  story() of the home page.
 * @return array{palette: array<string, string>, families: list<string>, sizes: list<string>, home: list<string>}
 */
function fingerprint( array $theme, array $home ): array {
	$families = [];
	foreach ( [ 'display', 'sans' ] as $slug ) {
		$families[] = (string) ( \Starter\Tokens\font_families( $theme )[ $slug ] ?? '' );
	}
	return [
		'palette'  => array_intersect_key( \Starter\Tokens\palette( $theme ), array_flip( ROLES ) ),
		'families' => $families,
		'sizes'    => array_values( \Starter\Tokens\font_sizes( $theme ) ),
		'home'     => array_map( static fn ( array $e ): string => $e['block'] . ( '' !== $e['layout'] ? ':' . $e['layout'] : '' ), $home ),
	];
}

/**
 * The axes on which a site differs from the boilerplate.
 *
 * - palette: primary moved, and at least two other roles moved, each by
 *   more than a barely visible step (RGB distance over 30).
 * - type: a different display or body family, or a different size scale.
 * - home: at least two sections differ, position by position.
 *
 * @param array{palette: array<string, string>, families: list<string>, sizes: list<string>, home: list<string>} $site     fingerprint() of the site.
 * @param array{palette: array<string, string>, families: list<string>, sizes: list<string>, home: list<string>} $baseline The frozen boilerplate.
 * @return array{palette: bool, type: bool, home: bool}
 */
function differs( array $site, array $baseline ): array {
	$moved = static function ( string $role ) use ( $site, $baseline ): bool {
		$a = hex( $site['palette'][ $role ] ?? null );
		$b = hex( $baseline['palette'][ $role ] ?? null );
		return null === $a || null === $b || distance( $a, $b ) > 30;
	};
	$others = count( array_filter( array_diff( ROLES, [ 'primary' ] ), $moved ) );

	$changed = 0;
	$length  = max( count( $site['home'] ), count( $baseline['home'] ) );
	for ( $i = 0; $i < $length; $i++ ) {
		if ( ( $site['home'][ $i ] ?? null ) !== ( $baseline['home'][ $i ] ?? null ) ) {
			++$changed;
		}
	}

	return [
		'palette' => $moved( 'primary' ) && $others >= 2,
		'type'    => $site['families'] !== $baseline['families'] || $site['sizes'] !== $baseline['sizes'],
		'home'    => $changed >= 2,
	];
}

// ---------------------------------------------------------------------------
// Validation.

/**
 * What is wrong with a seed, as sentences. Empty when it can be applied.
 *
 * @param array<mixed> $seed       Resolved seed.
 * @param array<mixed> $directions Direction files by name.
 * @param array<mixed> $catalogue  Font library.
 * @return list<string>
 */
function problems( array $seed, array $directions, array $catalogue ): array {
	$out = [];

	$status = str( $seed, 'status' );
	if ( ! in_array( $status, [ 'boilerplate', 'set' ], true ) ) {
		$out[] = 'status is "' . $status . '": no design has been landed. Run `composer design`.';
		return $out;
	}

	if ( 'set' === $status && ! isset( $directions[ str( $seed, 'direction.name' ) ] ) ) {
		$out[] = 'direction.name "' . str( $seed, 'direction.name' ) . '" is not one of: ' . implode( ', ', array_keys( $directions ) ) . '.';
	}
	if ( null === hex( get( $seed, 'palette.primary' ) ) && ! is_array( get( $seed, 'palette.roles' ) ) ) {
		$out[] = 'palette.primary must be a #hex colour.';
	}
	if ( null !== get( $seed, 'palette.accent' ) && null === hex( get( $seed, 'palette.accent' ) ) ) {
		$out[] = 'palette.accent must be a #hex colour, or left out.';
	}
	$given_base = hex( get( $seed, 'palette.roles.base' ) );
	if ( null !== $given_base && 'dark' !== str( $seed, 'palette.scheme', 'light-dark' ) && ( \Starter\Tokens\luminance( $given_base ) ?? 1.0 ) < 0.2 ) {
		$out[] = 'palette.roles.base is a dark colour, but palette.scheme is "' . str( $seed, 'palette.scheme', 'light-dark' ) . '". For an always-dark site set palette.scheme to "dark" (and put hand-picked colours in palette.dark_roles): the light palette is what prints and what the contrast checks call light.';
	}

	$check = [
		'palette.neutral' => 'neutral',
		'palette.scheme'  => 'scheme',
		'rhythm.density'  => 'density',
		'shape.radius'    => 'radius',
		'shape.shadow'    => 'shadow',
		'motif'           => 'motif',
		'header.layout'   => 'header',
		'footer.layout'   => 'footer',
		'type.heading.case' => 'case',
		'imagery.kind'    => 'imagery',
	];
	foreach ( $check as $path => $choice ) {
		$value = get( $seed, $path );
		if ( null !== $value && ! in_array( $value, CHOICES[ $choice ], true ) ) {
			$out[] = "$path is \"" . ( is_scalar( $value ) ? (string) $value : gettype( $value ) ) . '"; choose one of: ' . implode( ', ', CHOICES[ $choice ] ) . '.';
		}
	}

	foreach ( fonts( $seed ) as $role => $font ) {
		if ( 'system' !== $font && ! isset( $catalogue[ $font ] ) ) {
			$out[] = "type.$role is \"$font\", which is not in scripts/design/fonts.json (or type.manual). Pick one of: " . implode( ', ', array_keys( $catalogue ) ) . '.';
		}
	}

	$scale = (float) str( $seed, 'type.scale', '1.25' );
	if ( $scale < 1.1 || $scale > 1.6 ) {
		$out[] = 'type.scale must be between 1.1 and 1.6.';
	}

	$entries = get( $seed, 'home.entries' );
	if ( ! is_array( $entries ) || [] === $entries ) {
		$out[] = 'home.entries is empty: write the home page as a list of sections, each with a job and a block.';
	} else {
		foreach ( $entries as $i => $entry ) {
			$block = is_array( $entry ) ? str( $entry, 'block' ) : '';
			if ( ! preg_match( '/^[a-z][a-z0-9-]*$/', $block ) ) {
				$out[] = "home.entries[$i] has no block (a kit block such as hero, or the folder name of a block written for this site).";
			}
			if ( 'set' === $status && '' === ( is_array( $entry ) ? str( $entry, 'job' ) : '' ) ) {
				$out[] = "home.entries[$i] has no job: say what the section must make a visitor think or do.";
			}
			$layout = is_array( $entry ) ? str( $entry, 'layout' ) : '';
			if ( 'hero' === $block && '' !== $layout && ! in_array( $layout, CHOICES['hero'], true ) ) {
				$out[] = "home.entries[$i] hero layout \"$layout\" is not one of: " . implode( ', ', CHOICES['hero'] ) . '.';
			}
		}
	}

	return $out;
}

/**
 * Choices that pass but read badly together, as sentences. `composer design
 * -- --apply` prints them; nothing fails on them.
 *
 * @param array<mixed> $seed Resolved seed.
 * @return list<string>
 */
function cautions( array $seed ): array {
	$out     = [];
	$entries = get( $seed, 'home.entries' );
	$last    = is_array( $entries ) && [] !== $entries ? end( $entries ) : null;
	if ( is_array( $last ) && 'cta' === str( $last, 'block' ) && 'statement' === str( $seed, 'footer.layout' ) ) {
		$out[] = 'The home page ends on a cta band and the footer is "statement", which is a closing ask of its own: the page asks twice in a row. Use a compact or columns footer, or end home on another section.';
	}
	return $out;
}

/**
 * Format JSON the way theme.json is written: tabs, each preset on one line,
 * and short leaf objects inline.
 *
 * @param mixed $value  Any JSON value.
 * @param int   $depth  Nesting depth of $value.
 * @param bool  $inlist Whether $value is an element of a list.
 */
function json( mixed $value, int $depth = 0, bool $inlist = false ): string {
	$flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
	if ( ! is_array( $value ) ) {
		return (string) json_encode( $value, $flags );
	}
	if ( [] === $value ) {
		return '[]';
	}

	$inline  = (string) json_encode( $value, $flags );
	$scalars = array_is_list( $value ) && [] === array_filter( $value, 'is_array' );
	$short   = strlen( $inline ) <= ( $inlist ? 170 : 120 );
	if ( $short && ( $inlist || $scalars || $depth >= 4 ) ) {
		return (string) preg_replace(
			[ '/([{\[])(?!\s*[}\]])/', '/(?<![{\[])([}\]])/', '/":(?=\S)/', '/,(?=["{\[\d-]|true|false|null)/' ],
			[ '$1 ', ' $1', '": ', ', ' ],
			$inline
		);
	}

	$pad   = str_repeat( "\t", $depth + 1 );
	$lines = [];
	$list  = array_is_list( $value );
	foreach ( $value as $key => $item ) {
		$lines[] = $pad . ( $list ? '' : json_encode( (string) $key, $flags ) . ': ' ) . json( $item, $depth + 1, $list );
	}
	return ( $list ? '[' : '{' ) . "\n" . implode( ",\n", $lines ) . "\n" . str_repeat( "\t", $depth ) . ( $list ? ']' : '}' );
}
