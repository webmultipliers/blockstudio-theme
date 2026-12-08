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

/** theme.json paths the seed owns: under `settings`, unless they start with `styles.`. */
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
	'styles.elements.button',
	'styles.typography.lineHeight',
];

/** The nine palette roles every block reads. */
const ROLES = [ 'base', 'surface', 'contrast', 'muted', 'line', 'primary', 'on-primary', 'accent', 'on-accent' ];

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
	'on-accent'  => 'On accent',
];

/** Choices the theme can build. The command offers only these. */
const CHOICES = [
	'neutral' => [ 'neutral', 'warm', 'cool', 'tinted' ],
	'ground'  => [ 'crisp', 'paper', 'stark' ],
	'scheme'  => [ 'light-dark', 'light', 'dark' ],
	'density' => [ 'airy', 'even', 'dense' ],
	'radius'  => [ 'square', 'soft', 'round' ],
	'shadow'  => [ 'none', 'soft', 'hard' ],
	'button'  => [ 'solid', 'outline', 'pill', 'underlined' ],
	'motif'   => [ 'none', 'dots', 'grid', 'lines', 'waves' ],
	'header'  => [ 'bar', 'centred', 'minimal' ],
	'footer'  => [ 'compact', 'columns', 'statement' ],
	'hero'    => [ 'stack', 'split', 'cover', 'statement' ],
	'case'    => [ 'none', 'uppercase' ],
	'imagery' => [ 'none', 'illustration', 'photography' ],
	'contact' => [ 'email', 'phone', 'form', 'address', 'none' ],
];

/**
 * The boilerplate's content blocks, header and footer: worked examples of the
 * theme's methods. A site develops its own blocks from them. In a new project
 * scripts/new-project.php moves them to reference/, which WordPress does not
 * load; one used unchanged is moved back and named in the seed's `reuse`.
 */
const REFERENCE = [ 'hero', 'section', 'features', 'cards', 'faq', 'cta', 'media', 'steps', 'quote', 'gallery', 'site-header', 'site-footer' ];

/** Components a reference block renders; they move with it, both ways. */
const NEEDS = [
	'hero'    => [ 'placeholder' ],
	'media'   => [ 'placeholder', 'demo-art' ],
	'gallery' => [ 'placeholder' ],
];

// A site block is a copy of a reference block when both are met (copy_of()).
const COPY_STRUCTURE = 0.90;
const COPY_CLASSES   = 0.70;

/** Blocks that are structure or the boilerplate's components, never a site's own. */
const STRUCTURAL = [ 'list-intro', 'author-intro', 'category-intro', 'tag-intro', 'date-intro', 'post-meta', 'post-nav', 'empty-state', 'search-form', 'attachment', 'brand', 'theme-toggle', 'stylebook', 'placeholder', 'demo-art' ];

/** Pages that are not judged as designed pages: the posts page and the private stylebook. */
const UNJUDGED_PAGES = [ 'home', 'blog', 'stylebook' ];

/**
 * The two blocks every inner page of a designed site stands in, when the
 * seed gives none: the page's title, and the column its words sit in.
 */
const FRAME = [
	'title' => 'page-title',
	'body'  => 'page-body',
];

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
	[ 'on-accent', 'accent', 4.5 ],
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

	// The ground is how light the page is and how hard its edges are:
	// crisp is near-white with soft rules, paper a toned sheet, stark pure
	// white and black with rules as dark as the text. Lightness of base,
	// surface, line and contrast, light then dark.
	$ground = match ( str( $seed, 'palette.ground', 'crisp' ) ) {
		'paper' => [ [ 0.94, 0.9, 0.8, 0.13 ], [ 0.105, 0.15, 0.26, 0.9 ] ],
		'stark' => [ [ 1.0, 0.955, 0.12, 0.0 ], [ 0.0, 0.085, 0.88, 1.0 ] ],
		default => [ [ 0.985, 0.95, 0.88, 0.11 ], [ 0.07, 0.115, 0.2, 0.95 ] ],
	};
	[ $lb, $ls, $ll, $lc ] = $ground[0];
	[ $db, $dsf, $dl, $dc ] = $ground[1];

	$light            = [];
	$light['base']    = from_hsl( $nh, $ns, $lb );
	$light['surface'] = from_hsl( $nh, $ns * 1.1, $ls );
	$light['line']    = from_hsl( $nh, $ns * 0.8, $ll );
	$light['contrast'] = from_hsl( $nh, min( $ns, 0.22 ), $lc );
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

	// What sits on the accent when it is a ground (a badge, a band): the
	// page colour or the text colour, whichever reads better on it.
	$light['on-accent'] ??= ratio( $light['base'], $light['accent'] ) >= ratio( $light['contrast'], $light['accent'] ) ? $light['base'] : $light['contrast'];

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
	$dark['base']     = from_hsl( $dh, $ds, $db );
	$dark['surface']  = from_hsl( $dh, $ds, $dsf );
	$dark['line']     = from_hsl( $dh, $ds, $dl );
	$dark['contrast'] = from_hsl( $dh, min( $ds, 0.1 ), $dc );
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

	$dark['on-accent'] ??= ratio( $dark['base'], $dark['accent'] ) >= ratio( $dark['contrast'], $dark['accent'] ) ? $dark['base'] : $dark['contrast'];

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
 * The button every `.wp-element-button` and core button is, by character:
 * theme.json `styles.elements.button`, whole. Colours are named by palette
 * role so a band that repoints the palette repoints its buttons. Explicit
 * `shape.button_values` wins, key by key.
 *
 * @param array<mixed> $seed Resolved seed.
 * @return array<string, mixed>
 */
function button( array $seed ): array {
	$solid = [
		'radius'          => 'var(--wp--custom--radius--md)',
		'paddingBlock'    => '0.75em',
		'paddingInline'   => '1.25em',
		'background'      => 'primary',
		'text'            => 'on-primary',
		'borderWidth'     => '0',
		'hoverBackground' => 'contrast',
		'hoverText'       => 'base',
	];
	$v     = match ( str( $seed, 'shape.button', 'solid' ) ) {
		'outline'    => [
			'background'  => 'transparent',
			'text'        => 'contrast',
			'borderWidth' => '2px',
		] + $solid,
		'pill'       => [
			'radius'        => 'var(--wp--custom--radius--full)',
			'paddingBlock'  => '0.7em',
			'paddingInline' => '1.6em',
		] + $solid,
		'underlined' => [
			'radius'          => '0',
			'paddingBlock'    => '0.2em',
			'paddingInline'   => '0',
			'background'      => 'transparent',
			'text'            => 'contrast',
			'borderWidth'     => '0 0 2px',
			'hoverBackground' => 'transparent',
			'hoverText'       => 'primary',
		] + $solid,
		default      => $solid,
	};
	$given = get( $seed, 'shape.button_values' );
	foreach ( is_array( $given ) ? $given : [] as $key => $value ) {
		if ( isset( $solid[ $key ] ) && is_string( $value ) && '' !== $value ) {
			$v[ $key ] = $value;
		}
	}
	$color = static fn ( string $role ): string => in_array( $role, ROLES, true ) ? "var(--wp--preset--color--$role)" : $role;
	$hover = [
		'color' => [
			'background' => $color( $v['hoverBackground'] ),
			'text'       => $color( $v['hoverText'] ),
		],
	];
	return [
		'color'      => [
			'background' => $color( $v['background'] ),
			'text'       => $color( $v['text'] ),
		],
		'border'     => [
			'radius' => $v['radius'],
			'width'  => $v['borderWidth'],
			'style'  => 'solid',
			'color'  => 'currentColor',
		],
		'spacing'    => [
			'padding' => [
				'top'    => $v['paddingBlock'],
				'bottom' => $v['paddingBlock'],
				'left'   => $v['paddingInline'],
				'right'  => $v['paddingInline'],
			],
		],
		'typography' => [
			'fontWeight'     => str( $seed, 'shape.button_weight', '600' ),
			'textDecoration' => 'none',
		],
		':hover'     => $hover,
		':focus'     => $hover,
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

	$out = [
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
	// An adopted theme keeps the button and leading it has, unless its
	// seed says otherwise: they were written by hand before the seed was.
	$adopted = 'adopted' === str( $seed, 'status' );
	if ( ! $adopted || null !== get( $seed, 'shape.button' ) || null !== get( $seed, 'shape.button_values' ) ) {
		$out['styles.elements.button'] = button( $seed );
	}
	if ( ! $adopted || null !== get( $seed, 'type.leading' ) ) {
		$out['styles.typography.lineHeight'] = str( $seed, 'type.leading', '1.6' );
	}
	return $out;
}

/** An owned path as theme.json spells it. */
function owned_path( string $path ): string {
	return str_starts_with( $path, 'styles.' ) ? $path : 'settings.' . $path;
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
		$keys = explode( '.', owned_path( $path ) );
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
		if ( get( $theme, owned_path( $path ) ) != $value ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- key order inside a preset does not matter.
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
 * `top` is the block at the top level itself: `section` when the boilerplate's
 * band wraps the block, else the same as `block`. Sections are counted as
 * a site's own or the boilerplate's by `top`.
 *
 * @param int    $nest     Nesting guard for patterns that place patterns.
 * @return list<array{block: string, layout: string, top: string}>
 */
function sections( string $source, string $ns, string $patterns = '', int $nest = 0 ): array {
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
			foreach ( sections( (string) file_get_contents( "$patterns/{$slug[2]}/index.php" ), $ns, $patterns, $nest + 1 ) as $entry ) {
				++$index;
				$out[ $index ] = $entry + [ 'inner' => true ];
			}
		} elseif ( 0 === $depth ) {
			++$index;
			$out[ $index ] = [
				'block'  => '' !== $theme ? $theme : $name,
				'layout' => $layout,
				'top'    => '' !== $theme ? $theme : $name,
				'inner'  => false,
			];
		} elseif ( '' !== $theme && $index >= 0 && 'section' === $out[ $index ]['block'] && ! $out[ $index ]['inner'] ) {
			$out[ $index ] = [
				'block'  => $theme,
				'layout' => $layout,
				'top'    => 'section',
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
			'top'    => $entry['top'],
		],
		$out
	);
}

/**
 * sections() without `top`: what the home story and the fingerprint compare.
 *
 * @param string $source   Page markup.
 * @param string $ns       Block namespace.
 * @param string $patterns The theme's bs-patterns folder; empty to skip.
 * @return list<array{block: string, layout: string}>
 */
function story( string $source, string $ns, string $patterns = '' ): array {
	return array_map(
		static fn ( array $entry ): array => [
			'block'  => $entry['block'],
			'layout' => $entry['layout'],
		],
		sections( $source, $ns, $patterns )
	);
}

/**
 * Every theme block a source places, at any depth, patterns included.
 *
 * @param string $source   Markup.
 * @param string $ns       Block namespace.
 * @param string $patterns The theme's bs-patterns folder; empty to skip.
 * @param int    $nest     Nesting guard for patterns that place patterns.
 * @return list<string>
 */
function placed( string $source, string $ns, string $patterns = '', int $nest = 0 ): array {
	$source = (string) preg_replace( '/<!--.*?-->/s', '', $source );
	$out    = [];
	if ( preg_match_all( '#<bs:' . preg_quote( $ns, '#' ) . '-([a-z0-9-]+)[\s/>]#', $source, $m ) ) {
		$out = $m[1];
	}
	if ( '' !== $patterns && $nest < 3 && preg_match_all( '#<block\b[^>]*\sslug=(["\'])(?:blockstudio/)?' . preg_quote( $ns, '#' ) . '-([a-z0-9-]+)\1#', $source, $m ) ) {
		foreach ( $m[2] as $slug ) {
			if ( is_readable( "$patterns/$slug/index.php" ) ) {
				$out = array_merge( $out, placed( (string) file_get_contents( "$patterns/$slug/index.php" ), $ns, $patterns, $nest + 1 ) );
			}
		}
	}
	return array_values( array_unique( $out ) );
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
 * The blocks that frame a designed site's inner pages (`inner.title`,
 * `inner.body`): every page has them, so they are the page's frame and not a
 * section designed for it.
 *
 * @param array<mixed> $seed Seed.
 * @return list<string>
 */
function frame( array $seed ): array {
	return array_values( array_filter( [ str( $seed, 'inner.title' ), str( $seed, 'inner.body' ) ], static fn ( string $block ): bool => '' !== $block ) );
}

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
	if ( ! in_array( $status, [ 'boilerplate', 'set', 'adopted' ], true ) ) {
		$out[] = 'status is "' . $status . '": no design has been landed. Run `composer design`.';
		return $out;
	}

	if ( 'boilerplate' !== $status && ! isset( $directions[ str( $seed, 'direction.name' ) ] ) ) {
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
		'palette.ground'  => 'ground',
		'shape.button'    => 'button',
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

	$contact = get( $seed, 'site.contact' );
	if ( null === $contact && 'set' === $status ) {
		$out[] = 'site.contact is missing: say how people reach the business (method: ' . implode( ', ', CHOICES['contact'] ) . '; value: the address, the number, or the page the form is on). The page the main action leads to is empty without it. If the owner wants none, set the method to "none" and say so in the assumptions.';
	}
	if ( null !== $contact ) {
		$method = is_array( $contact ) ? str( $contact, 'method' ) : '';
		if ( ! in_array( $method, CHOICES['contact'], true ) ) {
			$out[] = 'site.contact.method is "' . $method . '"; choose one of: ' . implode( ', ', CHOICES['contact'] ) . '.';
		} elseif ( 'none' !== $method && '' === str( (array) $contact, 'value' ) ) {
			$out[] = "site.contact.value is missing: give the $method people use (for a form, the page it is on), or set the method to \"none\" and say why in the assumptions.";
		}
	}

	$entries = get( $seed, 'home.entries' );
	if ( ! is_array( $entries ) || [] === $entries ) {
		$out[] = 'home.entries is empty: write the home page as a list of sections, each with a job and a block.';
	} else {
		foreach ( $entries as $i => $entry ) {
			$block = is_array( $entry ) ? str( $entry, 'block' ) : '';
			if ( ! preg_match( '/^[a-z][a-z0-9-]*$/', $block ) ) {
				$out[] = "home.entries[$i] has no block: name the block this site writes for the job (its folder in blockstudio/, lowercase-with-dashes).";
			}
			if ( 'boilerplate' !== $status && '' === ( is_array( $entry ) ? str( $entry, 'job' ) : '' ) ) {
				$out[] = "home.entries[$i] has no job: say what the section must make a visitor think or do.";
			}
			$layout = is_array( $entry ) ? str( $entry, 'layout' ) : '';
			if ( 'hero' === $block && '' !== $layout && ! in_array( $layout, CHOICES['hero'], true ) ) {
				$out[] = "home.entries[$i] hero layout \"$layout\" is not one of: " . implode( ', ', CHOICES['hero'] ) . '.';
			}
		}
	}

	return 'set' === $status ? array_merge( $out, concept_problems( $seed ) ) : $out;
}

/**
 * A lowercase-with-dashes block folder name.
 */
function is_block_name( string $name ): bool {
	return 1 === preg_match( '/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/', $name );
}

/**
 * What is wrong with a site's concept and the blocks it names, as far as the
 * seed alone can tell. site_problems() compares the same seed with the files.
 *
 * A move is three things: what a visitor sees, where, and the block that
 * carries it. `where` is `header`, `footer`, `home#<entry id>` or a page slug,
 * so the check can go and look. "Warm, inviting sections" names nothing
 * visible, no place and no block, and fails here.
 *
 * @param array<mixed> $seed Resolved seed with status "set".
 * @return list<string>
 */
function concept_problems( array $seed ): array {
	$out = [];

	$ids = [];
	foreach ( (array) get( $seed, 'home.entries' ) as $i => $entry ) {
		$id = is_array( $entry ) ? str( $entry, 'id' ) : '';
		if ( ! is_block_name( $id ) || in_array( $id, $ids, true ) ) {
			$out[] = "home.entries[$i] needs an id of its own (lowercase-with-dashes): concept moves point at a section as home#<id>.";
		}
		$ids[] = $id;
	}
	$slugs = [];
	foreach ( (array) get( $seed, 'pages' ) as $i => $page ) {
		$slugs[] = is_array( $page ) ? str( $page, 'slug' ) : '';
		foreach ( [ 'plain', 'shares' ] as $key ) {
			if ( is_array( $page ) && array_key_exists( $key, $page ) && '' === str( $page, $key ) ) {
				$out[] = "pages[$i].$key must be a sentence giving the reason, or be left out.";
			}
		}
	}

	if ( '' === str( $seed, 'concept.idea' ) ) {
		$out[] = 'concept.idea is missing: say the site\'s visual idea in one sentence, drawn from the trade (a letterpress studio: "a printer\'s specimen sheet").';
	}
	$moves = get( $seed, 'concept.moves' );
	$moves = is_array( $moves ) ? array_values( $moves ) : [];
	if ( count( $moves ) < 3 || count( $moves ) > 6 ) {
		$out[] = 'concept.moves has ' . count( $moves ) . ' move(s): give three to six, each with what a visitor sees, where, and the block that carries it.';
	}
	foreach ( $moves as $i => $move ) {
		$move  = is_array( $move ) ? $move : [];
		$what  = str( $move, 'what' );
		$label = "concept.moves[$i]" . ( '' !== $what ? ' ("' . $what . '")' : ( is_string( $moves[ $i ] ) ? ' ("' . $moves[ $i ] . '")' : '' ) );
		$lacks = array_values( array_filter( [ 'what', 'where', 'block' ], static fn ( string $key ): bool => '' === str( $move, $key ) ) );
		if ( $lacks ) {
			$out[] = "$label lacks " . implode( ', ', $lacks ) . ': a move names a visible thing (an element, a mark, a layout, a piece of art), where it appears, and the block that carries it.';
			continue;
		}
		$where = str( $move, 'where' );
		if ( str_starts_with( $where, 'home#' ) ) {
			if ( ! in_array( substr( $where, 5 ), $ids, true ) ) {
				$out[] = "$label is at \"$where\", but home.entries has no section with that id.";
			}
		} elseif ( ! in_array( $where, [ 'header', 'footer' ], true ) && ! in_array( $where, $slugs, true ) ) {
			$out[] = "$label is at \"$where\": use header, footer, home#<entry id> or the slug of a page in the seed's pages.";
		}
		if ( ! is_block_name( str( $move, 'block' ) ) ) {
			$out[] = "$label names the block \"" . str( $move, 'block' ) . '": use its folder name, lowercase-with-dashes.';
		}
	}

	$header = str( $seed, 'header.block' );
	if ( ! is_block_name( $header ) ) {
		$out[] = 'header.block is missing: name the header block this site writes (its folder in blockstudio/, e.g. "masthead").';
	} elseif ( in_array( $header, REFERENCE, true ) || in_array( $header, STRUCTURAL, true ) ) {
		$out[] = "header.block is \"$header\", one of the boilerplate's blocks. A site's header is always its own: write one.";
	}
	$footer = str( $seed, 'footer.block' );
	if ( ! is_block_name( $footer ) ) {
		$out[] = 'footer.block is missing: name the footer block this site writes (e.g. "colophon"), or "site-footer" with a reason under reuse.';
	} elseif ( 'site-footer' !== $footer && ( in_array( $footer, REFERENCE, true ) || in_array( $footer, STRUCTURAL, true ) ) ) {
		$out[] = "footer.block is \"$footer\", which is not a footer.";
	}

	foreach ( [ 'title' => 'the title at the top of every inner page', 'body' => 'the column an inner page\'s words sit in' ] as $key => $what ) {
		$block = get( $seed, "inner.$key" );
		if ( null === $block ) {
			continue;
		}
		if ( ! is_string( $block ) || ! is_block_name( $block ) ) {
			$out[] = "inner.$key must be a block's folder name, lowercase-with-dashes ($what), or be left out.";
		} elseif ( in_array( $block, REFERENCE, true ) || in_array( $block, STRUCTURAL, true ) ) {
			$out[] = "inner.$key is \"$block\", one of the boilerplate's blocks. It is $what on this site: write one.";
		} elseif ( $block === $header || $block === $footer ) {
			$out[] = "inner.$key is \"$block\", which is the header or footer block.";
		}
	}

	$reuse = get( $seed, 'reuse' );
	foreach ( is_array( $reuse ) ? $reuse : [] as $block => $reason ) {
		if ( 'site-header' === $block || ! in_array( $block, REFERENCE, true ) ) {
			$out[] = "reuse.$block: only a reference content block or site-footer can be reused unchanged (" . implode( ', ', array_diff( REFERENCE, [ 'site-header' ] ) ) . ').';
		} elseif ( ! is_string( $reason ) || '' === trim( $reason ) ) {
			$out[] = "reuse.$block needs its reason: one sentence on why the boilerplate's block fits this site as it is.";
		}
	}

	return $out;
}

/**
 * A job sentence reduced to its words, for comparing with a reference block's.
 */
function job_key( string $job ): string {
	return trim( (string) preg_replace( '/[^a-z0-9]+/', ' ', strtolower( $job ) ) );
}

/**
 * What is wrong when a site's files are held against its seed: the rules
 * that make a site its own. Pure: scripts/check.php gathers $site.
 *
 * - The header, and the home page's opening, are the site's own blocks.
 * - At most a third of home sections are the boilerplate's. A section is one
 *   top-level entry of the home page and is counted by its top-level block:
 *   a site block that places a reference block inside itself is a site section;
 *   a site block wrapped in the boilerplate's `section` band is a reference one.
 * - A reference block in blockstudio/ is named in `reuse` with a reason.
 * - A job is not a reference block's job, word for word.
 * - Each concept move's block exists and is placed where the move says.
 * - A page has a section from a site block, or says why it is plain; a page
 *   that places a home section says why it fits there. The blocks that frame
 *   every inner page (`inner.title`, `inner.body`) exist, and are not such a
 *   section.
 *
 * @param array<mixed> $seed Resolved seed with status "set".
 * @param array{blocks: list<string>, home: list<array{block: string, layout: string, top: string}>, header: list<string>, footer: list<string>, pages: array<string, list<string>>, header_source: string, jobs: array<string, string>} $site The theme's files.
 * @return list<string>
 */
function site_problems( array $seed, array $site ): array {
	$out    = [];
	$blocks = $site['blocks'];
	$own    = static fn ( string $block ): bool => in_array( $block, $blocks, true ) && ! in_array( $block, REFERENCE, true ) && ! in_array( $block, STRUCTURAL, true );
	$reuse  = get( $seed, 'reuse' );
	$reuse  = is_array( $reuse ) ? $reuse : [];

	// Header and footer.
	foreach ( [ 'header', 'footer' ] as $part ) {
		$block = str( $seed, "$part.block" );
		if ( '' === $block ) {
			continue;
		}
		if ( ! in_array( $block, $blocks, true ) ) {
			$out[] = "$part.block is \"$block\", but blockstudio/$block/ does not exist. Write it.";
		} elseif ( ! in_array( $block, $site[ $part ], true ) ) {
			$out[] = "parts/$part does not place $part.block (\"$block\"). Run `composer design -- --apply`, or place it by hand.";
		}
	}
	if ( ! empty( $seed['header']['action'] ) && '' !== str( $seed, 'header.block' ) && '' !== $site['header_source'] && ! str_contains( $site['header_source'], 'data-header-action' ) ) {
		$out[] = 'header.action is on, but blockstudio/' . str( $seed, 'header.block' ) . '/index.php has no element with data-header-action. Put that attribute on the action\'s link or button: the browser tests find it by it.';
	}

	// Reuse is explained.
	foreach ( array_intersect( REFERENCE, $blocks ) as $block ) {
		if ( ! array_key_exists( $block, $reuse ) ) {
			$out[] = "blockstudio/$block/ is the boilerplate's block, used unchanged, with no reason. Add reuse.$block to design.json saying why it fits as it is, or move it back to reference/ and write this site's own.";
		}
	}
	foreach ( array_keys( $reuse ) as $block ) {
		if ( in_array( $block, REFERENCE, true ) && ! in_array( $block, $blocks, true ) ) {
			$out[] = "reuse.$block is in design.json, but blockstudio/$block/ is not there. Run `composer design -- --apply` to bring it back from reference/, or remove the entry.";
		}
	}

	// Own by default.
	$home = $site['home'];
	if ( $home && ! $own( $home[0]['top'] ) ) {
		$out[] = 'the home page opens with "' . $home[0]['top'] . '", which is not a block written for this site. The opening is always the site\'s own.';
	}
	$theirs = array_values( array_filter( $home, static fn ( array $e ): bool => ! $own( $e['top'] ) ) );
	if ( $home && count( $theirs ) * 3 > count( $home ) ) {
		$out[] = count( $theirs ) . ' of ' . count( $home ) . ' home sections are not this site\'s own (' . implode( ', ', array_map( static fn ( array $e ): string => 'section' === $e['top'] && 'section' !== $e['block'] ? $e['block'] . ' inside the boilerplate\'s section' : $e['top'], $theirs ) ) . '). At most a third may be; design the rest for this site.';
	}

	// Jobs.
	$jobs = array_map( __NAMESPACE__ . '\\job_key', $site['jobs'] );
	foreach ( (array) get( $seed, 'home.entries' ) as $i => $entry ) {
		$block = is_array( $entry ) ? str( $entry, 'block' ) : '';
		$found = is_array( $entry ) ? array_search( job_key( str( $entry, 'job' ) ), $jobs, true ) : false;
		if ( false !== $found && ! in_array( $block, REFERENCE, true ) ) {
			$out[] = "home.entries[$i] ($block) has the job of the boilerplate's $found, word for word. Say what a visitor comes away with on this site, not the format.";
		}
	}

	// Moves are where they say.
	$entries = [];
	foreach ( (array) get( $seed, 'home.entries' ) as $entry ) {
		if ( is_array( $entry ) ) {
			$entries[ str( $entry, 'id' ) ] = str( $entry, 'block' );
		}
	}
	foreach ( (array) get( $seed, 'concept.moves' ) as $i => $move ) {
		if ( ! is_array( $move ) ) {
			continue;
		}
		$block = str( $move, 'block' );
		$where = str( $move, 'where' );
		$label = "concept.moves[$i] (\"" . str( $move, 'what' ) . '")';
		if ( ! in_array( $block, $blocks, true ) ) {
			$out[] = "$label is carried by \"$block\", but blockstudio/$block/ does not exist.";
		} elseif ( in_array( $where, [ 'header', 'footer' ], true ) ) {
			if ( str( $seed, "$where.block" ) !== $block ) {
				$out[] = "$label is in the $where, carried by \"$block\", but $where.block is \"" . str( $seed, "$where.block" ) . '".';
			}
		} elseif ( str_starts_with( $where, 'home#' ) ) {
			if ( ( $entries[ substr( $where, 5 ) ] ?? '' ) !== $block ) {
				$out[] = "$label is at $where, carried by \"$block\", but that section's block is \"" . ( $entries[ substr( $where, 5 ) ] ?? '' ) . '".';
			}
		} elseif ( ! in_array( $block, $site['pages'][ $where ] ?? [], true ) ) {
			$out[] = "$label is on the $where page, carried by \"$block\", but pages/$where does not place that block.";
		}
	}

	// Inner pages.
	$frame = frame( $seed );
	foreach ( $frame as $block ) {
		if ( ! in_array( $block, $blocks, true ) ) {
			$out[] = "inner names \"$block\", but blockstudio/$block/ does not exist. Run `composer design -- --apply` for a stub, or write it.";
		}
	}
	$section = static fn ( string $block ): bool => $own( $block ) && ! in_array( $block, $frame, true );
	$pages   = [];
	foreach ( (array) get( $seed, 'pages' ) as $page ) {
		if ( is_array( $page ) ) {
			$pages[ str( $page, 'slug' ) ] = $page;
		}
	}
	foreach ( $site['pages'] as $slug => $placed ) {
		if ( in_array( $slug, UNJUDGED_PAGES, true ) ) {
			continue;
		}
		$page = $pages[ $slug ] ?? [];
		if ( ! array_filter( $placed, $section ) && '' === str( $page, 'plain' ) ) {
			$out[] = "pages/$slug has no section from a block of this site's" . ( $frame ? ' (its title and text column are on every page, so they do not count)' : '' ) . ". Design one for it, place one from the home page where it fits, or give the page `plain` in design.json with the reason (a contact page: an address and a link).";
		}
		$shared = array_values( array_intersect( array_filter( $placed, $section ), array_values( $entries ) ) );
		if ( $shared && '' === str( $page, 'shares' ) ) {
			$out[] = "pages/$slug places " . implode( ', ', $shared ) . ', also on the home page. Give the page `shares` in design.json: one sentence on why it fits this page.';
		}
	}

	return $out;
}

/**
 * The shape of a block's markup: its element names in order, and the class
 * names written in its class attributes (literals inside a PHP ternary
 * count). PHP is left out, so renamed variables and helpers do not change
 * the shape.
 *
 * @param string $source A block's index.php.
 * @return array{tags: list<string>, classes: list<string>}
 */
function markup_shape( string $source ): array {
	$classes = [];
	preg_match_all( '/\sclass="((?:<\?php.*?\?>|[^"])*)"/s', $source, $found );
	foreach ( $found[1] as $value ) {
		if ( str_contains( $value, '<?php' ) ) {
			preg_match_all( "/'([^']*)'/", $value, $literals );
			$value = (string) preg_replace( '/<\?php.*?\?>/s', ' ', $value ) . ' ' . implode( ' ', $literals[1] );
		}
		foreach ( preg_split( '/\s+/', trim( $value ) ) ?: [] as $class ) {
			if ( '' !== $class ) {
				$classes[ $class ] = true;
			}
		}
	}

	$markup = (string) preg_replace( '/<\?php.*?(\?>|$)/s', '', $source );
	preg_match_all( '#<([a-zA-Z][\w:-]*)#', $markup, $tags );

	return [
		'tags'    => array_map( 'strtolower', $tags[1] ),
		'classes' => array_keys( $classes ),
	];
}

/**
 * How alike two blocks' markup is, from 0 to 1: `structure` is the longest
 * run of element names the two share in order, against their length;
 * `classes` is the share of class names they have in common.
 *
 * @param array{tags: list<string>, classes: list<string>} $a One block's shape.
 * @param array{tags: list<string>, classes: list<string>} $b The other's.
 * @return array{structure: float, classes: float}
 */
function likeness( array $a, array $b ): array {
	$n = count( $a['tags'] );
	$m = count( $b['tags'] );
	$row = array_fill( 0, $m + 1, 0 );
	for ( $i = 1; $i <= $n; $i++ ) {
		$prev = 0;
		for ( $j = 1; $j <= $m; $j++ ) {
			$keep      = $row[ $j ];
			$row[ $j ] = $a['tags'][ $i - 1 ] === $b['tags'][ $j - 1 ] ? $prev + 1 : max( $row[ $j ], $row[ $j - 1 ] );
			$prev      = $keep;
		}
	}
	$union = count( array_unique( array_merge( $a['classes'], $b['classes'] ) ) );

	return [
		'structure' => $n + $m > 0 ? 2 * $row[ $m ] / ( $n + $m ) : 0.0,
		'classes'   => $union > 0 ? count( array_intersect( $a['classes'], $b['classes'] ) ) / $union : 0.0,
	];
}

/**
 * The reference block a site's block was copied from, or '' when it is its
 * own.
 *
 * This catches one thing only: a reference block copied and renamed, with
 * its elements and classes left as they were (both thresholds must be met).
 * It does not measure whether a site looks like the boilerplate; three sites
 * that did had no block near either threshold (docs/lessons.md). That is
 * what the concept, the site's own header and opening, and the owner's look
 * at the sketches are for.
 *
 * @param string                $source     The site block's index.php.
 * @param array<string, string> $references Reference blocks' index.php, by name.
 */
function copy_of( string $source, array $references ): string {
	$shape = markup_shape( $source );
	if ( count( $shape['tags'] ) < 4 ) {
		return '';
	}
	foreach ( $references as $name => $reference ) {
		$like = likeness( $shape, markup_shape( $reference ) );
		if ( $like['structure'] >= COPY_STRUCTURE && $like['classes'] >= COPY_CLASSES ) {
			return (string) $name;
		}
	}
	return '';
}

/**
 * A theme.json as plain CSS custom properties, the names WordPress prints,
 * for a proposal's sketch (docs/design/<name>.css): a static HTML file can
 * then be styled with a proposal's tokens before any of it touches the theme.
 *
 * @param array<mixed> $theme theme.json, with the proposal's tokens applied.
 * @param string       $fonts Path from the stylesheet to the theme's assets/fonts-style folder of the font library.
 */
function sketch_css( array $theme, string $fonts ): string {
	$vars  = [];
	$faces = [];
	$add   = static function ( string $kind, mixed $list, string $key ) use ( &$vars ): void {
		foreach ( is_array( $list ) ? $list : [] as $preset ) {
			if ( is_array( $preset ) && isset( $preset['slug'], $preset[ $key ] ) && is_string( $preset[ $key ] ) ) {
				$vars[ "--wp--preset--$kind--" . \Starter\Tokens\kebab( (string) $preset['slug'] ) ] = $preset[ $key ];
			}
		}
	};
	$add( 'color', get( $theme, 'settings.color.palette' ), 'color' );
	$add( 'font-size', get( $theme, 'settings.typography.fontSizes' ), 'size' );
	// A fluid size is written as WordPress prints it (min at 320px, max at
	// 1600px), so a sketch at phone width shows the size the site will.
	foreach ( (array) get( $theme, 'settings.typography.fontSizes' ) as $preset ) {
		$fluid = is_array( $preset ) && is_array( $preset['fluid'] ?? null ) ? $preset['fluid'] : [];
		if ( isset( $preset['slug'] ) && preg_match( '/^([\d.]+)rem$/', str( $fluid, 'min' ), $min ) && preg_match( '/^([\d.]+)rem$/', str( $fluid, 'max' ), $max ) && (float) $max[1] > (float) $min[1] ) {
			$slope = rtrim( rtrim( number_format( ( (float) $max[1] - (float) $min[1] ) / 80, 5, '.', '' ), '0' ), '.' );
			$vars[ '--wp--preset--font-size--' . \Starter\Tokens\kebab( (string) $preset['slug'] ) ] = "clamp({$min[0]}, calc({$min[0]} + (100vw - 20rem) * $slope), {$max[0]})";
		}
	}
	$add( 'spacing', get( $theme, 'settings.spacing.spacingSizes' ), 'size' );
	$add( 'shadow', get( $theme, 'settings.shadow.presets' ), 'shadow' );
	$add( 'font-family', get( $theme, 'settings.typography.fontFamilies' ), 'fontFamily' );
	foreach ( (array) get( $theme, 'settings.typography.fontFamilies' ) as $family ) {
		foreach ( is_array( $family ) ? (array) ( $family['fontFace'] ?? [] ) : [] as $face ) {
			$src = is_array( $face ) ? (array) ( $face['src'] ?? [] ) : [];
			if ( ! $src || ! is_string( $src[0] ) ) {
				continue;
			}
			$file    = basename( $src[0] );
			$folder  = (string) preg_replace( '/-latin.*$/', '', $file );
			$faces[] = '@font-face{font-family:"' . str( $face, 'fontFamily' ) . '";font-weight:' . str( $face, 'fontWeight', '400' ) . ';font-style:' . str( $face, 'fontStyle', 'normal' ) . ';font-display:swap;src:url("' . $fonts . '/' . $folder . '/' . $file . '") format("woff2")}';
		}
	}
	$walk = static function ( mixed $value, string $name ) use ( &$walk, &$vars ): void {
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $child ) {
				$walk( $child, $name . '--' . \Starter\Tokens\kebab( (string) $key ) );
			}
		} elseif ( is_string( $value ) || is_int( $value ) || is_float( $value ) ) {
			$vars[ $name ] = (string) $value;
		}
	};
	foreach ( (array) get( $theme, 'settings.custom' ) as $key => $value ) {
		if ( 'dark' !== $key && 'contrast' !== $key ) {
			$walk( $value, '--wp--custom--' . \Starter\Tokens\kebab( (string) $key ) );
		}
	}
	$vars['--wp--style--global--content-size'] = (string) ( get( $theme, 'settings.layout.contentSize' ) ?? '44rem' );
	$vars['--wp--style--global--wide-size']    = (string) ( get( $theme, 'settings.layout.wideSize' ) ?? '72rem' );

	$block = static function ( array $pairs ): string {
		$out = '';
		foreach ( $pairs as $name => $value ) {
			$out .= "\t$name: $value;\n";
		}
		return $out;
	};
	$css  = "/* A proposal's tokens, written by `composer design -- --answers=FILE --sketch=NAME`.\n   A record of the proposal: never regenerated by --apply, never shipped. */\n";
	$css .= implode( "\n", $faces ) . ( $faces ? "\n" : '' );
	$css .= ":root {\n" . $block( $vars ) . "}\n";
	$dark = [];
	foreach ( \Starter\Tokens\dark_palette( $theme ) as $slug => $color ) {
		$dark[ '--wp--preset--color--' . \Starter\Tokens\kebab( $slug ) ] = $color;
	}
	if ( $dark ) {
		$css .= 'dark' === \Starter\Tokens\scheme( $theme ) ? ":root {\n" . $block( $dark ) . "}\n" : "/* Add class=\"dark\" to <html> to see the dark palette. */\n.dark {\n" . $block( $dark ) . "}\n";
	}
	return $css;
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
