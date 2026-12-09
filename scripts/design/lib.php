<?php
/**
 * The design seed (design.json) and everything derived from it.
 *
 * Pure functions: no file is read or written here. scripts/design.php (the
 * `composer design` command) and scripts/check.php do the I/O and call these,
 * so the command that writes a value and the check that compares it can never
 * disagree on how the value is made. tests/php/DesignTest.php covers them.
 *
 * The seed holds what a site is about and how it is put together: the
 * concept, the header and footer blocks, the frame of the inner pages and
 * the home page's sections. It holds no colour, font or size: those are
 * decided for each site and written in theme.json, the one place a value
 * lives. This file names what theme.json must contain (ROLES, CONTRAST,
 * SLUGS) and says what is missing; it has no opinion on the values.
 *
 * @package blockstudio-theme
 */

namespace Starter\Design;

// Loaded only by command-line tools; a web request that reaches it does nothing.
if ( 'cli' !== PHP_SAPI ) {
	return;
}

/**
 * The token names blocks, tailwind.css and the stylebook read. A site
 * decides every value; these are only the names the values go under.
 */
const SLUGS = [
	'settings.typography.fontFamilies' => [ 'sans', 'display', 'mono' ],
	'settings.typography.fontSizes'    => [ 'small', 'medium', 'large', 'x-large', 'xx-large', 'huge' ],
	'settings.spacing.spacingSizes'    => [ 'xs', 's', 'm', 'l', 'xl', 'xxl' ],
	'settings.shadow.presets'          => [ 'sm', 'md' ],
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

/** Values with a fixed set, because code reads them: the scheme and the reference blocks' layouts. */
const CHOICES = [
	'scheme'  => [ 'light-dark', 'light', 'dark' ],
	'header'  => [ 'bar', 'centred', 'minimal' ],
	'footer'  => [ 'compact', 'columns', 'statement' ],
	'hero'    => [ 'stack', 'split', 'cover', 'statement' ],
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
const UNJUDGED_PAGES = [ 'home', 'blog', 'stylebook', 'credits' ];

/**
 * The two blocks every inner page of a designed site stands in, when the
 * seed gives none: the page's title, and the column its words sit in.
 */
const FRAME = [
	'title' => 'page-title',
	'body'  => 'page-body',
];

/**
 * Pairs every theme must hold, in both schemes: the text on the page and on
 * the quiet band, the words on the two colours used as grounds, and the
 * focus ring (an outline in `primary`, which needs 3:1 against the page).
 */
const CONTRAST = [
	[ 'contrast', 'base', 4.5 ],
	[ 'muted', 'base', 4.5 ],
	[ 'contrast', 'surface', 4.5 ],
	[ 'muted', 'surface', 4.5 ],
	[ 'on-primary', 'primary', 4.5 ],
	[ 'on-accent', 'accent', 4.5 ],
	[ 'primary', 'base', 3 ],
];

/**
 * Roles that are grounds first. One of them set as a text colour (a link in
 * theme.json's styles, `text-accent` in a block) must also pass as text on
 * the page and on the quiet band; one used only as a field need not, so a
 * bright colour can be a field without being dulled into a text colour.
 */
const TEXT_ROLES = [ 'primary', 'accent' ];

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

/** WCAG contrast ratio of two colours. */
function ratio( string $a, string $b ): float {
	return (float) \Starter\Tokens\contrast( $a, $b );
}

/** Distance between two colours in RGB space, 0 to about 441. */
function distance( string $a, string $b ): float {
	[ $r1, $g1, $b1 ] = rgb( $a );
	[ $r2, $g2, $b2 ] = rgb( $b );
	return sqrt( ( $r1 - $r2 ) ** 2 + ( $g1 - $g2 ) ** 2 + ( $b1 - $b2 ) ** 2 );
}

// ---------------------------------------------------------------------------
// Tokens: what theme.json must hold, whatever the values are.

/**
 * theme.json with a proposal's tokens laid over it. Keyed arrays merge key
 * by key; a list (a palette, the font sizes) replaces the list it lands on,
 * so a proposal states a whole preset list or leaves it alone.
 *
 * @param array<mixed> $theme  theme.json.
 * @param array<mixed> $tokens The same shape as theme.json: `settings` and `styles`.
 * @return array<mixed>
 */
function overlay( array $theme, array $tokens ): array {
	foreach ( $tokens as $key => $value ) {
		if ( is_array( $value ) && ! array_is_list( $value ) && is_array( $theme[ $key ] ?? null ) && ! array_is_list( $theme[ $key ] ) ) {
			$theme[ $key ] = overlay( $theme[ $key ], $value );
		} elseif ( null === $value ) {
			unset( $theme[ $key ] );
		} else {
			$theme[ $key ] = $value;
		}
	}
	return $theme;
}

/**
 * What theme.json lacks for the theme's blocks, tailwind.css and the
 * stylebook to work, as sentences. Nothing here judges a value: only that
 * each name the code reads has one, and that the pairs every site sets
 * text in are held to a contrast floor.
 *
 * @param array<mixed> $theme theme.json.
 * @param string       $root  Theme folder, to look for font files; empty to skip.
 * @return list<string>
 */
function token_problems( array $theme, string $root = '' ): array {
	$out     = [];
	$palette = \Starter\Tokens\palette( $theme );
	foreach ( ROLES as $role ) {
		if ( null === hex( $palette[ $role ] ?? null ) ) {
			$out[] = "settings.color.palette has no #hex colour for `$role`. Every block reads the nine roles (" . implode( ', ', ROLES ) . '): give each one.';
		}
	}

	$scheme = \Starter\Tokens\scheme( $theme );
	if ( ! in_array( get( $theme, 'settings.custom.scheme' ) ?? 'light-dark', CHOICES['scheme'], true ) ) {
		$out[] = 'settings.custom.scheme must be one of: ' . implode( ', ', CHOICES['scheme'] ) . ' (light with a switch to dark, light only, or always dark).';
	}
	$dark = \Starter\Tokens\dark_palette( $theme );
	if ( 'light' === get( $theme, 'settings.custom.scheme' ) && [] !== $dark ) {
		$out[] = 'settings.custom.scheme is "light" but settings.custom.dark is set: remove the dark palette, or choose light-dark or dark.';
	}
	if ( 'light' !== $scheme ) {
		foreach ( ROLES as $role ) {
			if ( null === hex( $dark[ $role ] ?? null ) ) {
				$out[] = "settings.custom.dark has no #hex colour for `$role`: the dark palette needs all nine roles, or set settings.custom.scheme to \"light\".";
			}
		}
	}

	$pairs = (array) get( $theme, 'settings.custom.contrast' );
	foreach ( required_contrast( $theme, $root ) as [ $text, $on, $min, $why ] ) {
		$held = false;
		foreach ( $pairs as $pair ) {
			$held = $held || ( is_array( $pair ) && $text === ( $pair[0] ?? null ) && $on === ( $pair[1] ?? null ) && (float) ( $pair[2] ?? 0 ) >= $min );
		}
		if ( ! $held ) {
			$out[] = "settings.custom.contrast must hold [\"$text\", \"$on\", $min] or stricter: $why.";
		}
	}

	foreach ( SLUGS as $path => $slugs ) {
		$have = [];
		foreach ( (array) get( $theme, $path ) as $preset ) {
			$have[] = is_array( $preset ) ? str( $preset, 'slug' ) : '';
		}
		$missing = array_diff( $slugs, $have );
		if ( $missing ) {
			$out[] = "$path has no " . implode( ', ', $missing ) . ': blocks and tailwind.css read ' . implode( ', ', $slugs ) . '. Give each a value of this site\'s.';
		}
	}
	$radius = (array) get( $theme, 'settings.custom.radius' );
	foreach ( [ 'sm', 'md', 'lg', 'full' ] as $slug ) {
		if ( ! isset( $radius[ $slug ] ) ) {
			$out[] = "settings.custom.radius has no `$slug`: give the four corner sizes (sm, md, lg, full), 0 included.";
		}
	}

	if ( '' !== $root ) {
		foreach ( \Starter\Tokens\font_files( $theme ) as $file ) {
			if ( ! is_file( $root . '/' . ltrim( (string) $file['path'], './' ) ) ) {
				$out[] = 'theme.json names the font file ' . $file['path'] . ', which is not in the theme. Add it, with its licence beside it.';
			}
		}
	}
	return $out;
}

/**
 * Where a role in TEXT_ROLES is set as a text colour: theme.json's styles
 * (`color.text`), a `text-<role>` class, or `color: var(--wp--preset--color--<role>)`
 * in a stylesheet. The first place found for each role, by role.
 *
 * @param array<mixed> $theme theme.json.
 * @param string       $root  Theme folder; empty to read theme.json only.
 * @return array<string, string>
 */
function text_roles( array $theme, string $root = '' ): array {
	$found = [];
	$walk  = static function ( mixed $node, string $path ) use ( &$walk, &$found ): void {
		if ( ! is_array( $node ) ) {
			return;
		}
		foreach ( $node as $key => $value ) {
			if ( 'color' === $key && is_array( $value ) && is_string( $value['text'] ?? null ) ) {
				foreach ( TEXT_ROLES as $role ) {
					if ( ! isset( $found[ $role ] ) && preg_match( '/(--color--|color\|)' . $role . '(?![\w-])/', $value['text'] ) ) {
						$found[ $role ] = 'theme.json ' . ltrim( "$path.color.text", '.' );
					}
				}
			}
			$walk( $value, "$path.$key" );
		}
	};
	$walk( get( $theme, 'styles' ), 'styles' );

	if ( '' !== $root ) {
		foreach ( [ 'blockstudio', 'parts', 'templates', 'pages', 'bs-patterns' ] as $dir ) {
			if ( ! is_dir( "$root/$dir" ) ) {
				continue;
			}
			$files = [];
			foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( "$root/$dir", \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				if ( $file instanceof \SplFileInfo && preg_match( '/\.(php|html|twig|css|scss)$/', $file->getFilename() ) ) {
					$files[] = $file->getPathname();
				}
			}
			sort( $files );
			foreach ( $files as $path ) {
				$code = (string) file_get_contents( $path );
				foreach ( TEXT_ROLES as $role ) {
					if ( isset( $found[ $role ] ) ) {
						continue;
					}
					if ( preg_match( '/(?<![\w-])text-' . $role . '(?![\w-])/', $code ) || preg_match( '/(?<![\w-])color\s*:\s*var\(\s*--wp--preset--color--' . $role . '\s*[,)]/', $code ) ) {
						$found[ $role ] = ltrim( str_replace( $root, '', $path ), '/' );
					}
				}
			}
		}
	}
	return $found;
}

/**
 * The contrast pairs this theme must hold: CONTRAST, and for each role in
 * TEXT_ROLES that is set as a text colour, that role on the page and on the
 * quiet band. Each with the reason, for the message.
 *
 * @param array<mixed> $theme theme.json.
 * @param string       $root  Theme folder; empty to read theme.json only.
 * @return list<array{0: string, 1: string, 2: float, 3: string}>
 */
function required_contrast( array $theme, string $root = '' ): array {
	$out = [];
	foreach ( CONTRAST as [ $text, $on, $min ] ) {
		$out[] = [ $text, $on, (float) $min, 'primary' === $text ? 'the focus ring is drawn in primary on the page' : "every theme sets $text on $on" ];
	}
	foreach ( text_roles( $theme, $root ) as $role => $where ) {
		foreach ( [ 'base', 'surface' ] as $on ) {
			$out[] = [ $role, $on, 4.5, "$role is a text colour in $where, so it must read on $on. Give the pair, or set that text in another role" ];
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
 * The seed's contact as site.json carries it: the method and the value, and
 * nothing else, so the file and the seed compare as equal.
 *
 * @param array<mixed> $seed Seed.
 * @return array{method: string, value: string}
 */
function site_contact( array $seed ): array {
	return [
		'method' => str( $seed, 'site.contact.method' ),
		'value'  => str( $seed, 'site.contact.value' ),
	];
}

/**
 * Block and part files that type the site's contact themselves, instead of
 * printing it through Starter\Site\contact(). A default copied into three
 * blocks is three places to change when the address does.
 *
 * @param array<mixed>          $seed    Seed.
 * @param array<string, string> $sources Path => contents of each block.json, block index.php and part.
 * @return list<string> The paths that hold the value.
 */
function typed_contact( array $seed, array $sources ): array {
	$value = str( $seed, 'site.contact.value' );
	if ( '' === $value || 'none' === str( $seed, 'site.contact.method' ) ) {
		return [];
	}
	$found = [];
	foreach ( $sources as $path => $source ) {
		if ( str_contains( $source, $value ) || str_contains( $source, (string) json_encode( $value ) ) ) {
			$found[] = $path;
		}
	}
	return $found;
}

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
 * @return list<string>
 */
function problems( array $seed ): array {
	$out = [];

	$status = str( $seed, 'status' );
	if ( ! in_array( $status, [ 'boilerplate', 'set', 'adopted' ], true ) ) {
		$out[] = 'status is "' . $status . '": no design has been landed. Run `composer design`.';
		return $out;
	}

	$check = [
		'header.layout' => 'header',
		'footer.layout' => 'footer',
		'imagery.kind'  => 'imagery',
	];
	foreach ( $check as $path => $choice ) {
		$value = get( $seed, $path );
		if ( null !== $value && ! in_array( $value, CHOICES[ $choice ], true ) ) {
			$out[] = "$path is \"" . ( is_scalar( $value ) ? (string) $value : gettype( $value ) ) . '"; choose one of: ' . implode( ', ', CHOICES[ $choice ] ) . '.';
		}
	}

	// Colours, fonts and sizes are theme.json's. A seed that still carries
	// them was written for an earlier version of the tools.
	foreach ( [ 'direction', 'palette', 'type', 'rhythm', 'shape', 'motif' ] as $old ) {
		if ( array_key_exists( $old, $seed ) ) {
			$out[] = "design.json has `$old`, which the seed no longer holds: the values are in theme.json and stay as they are. Delete the key (`composer design -- --apply` does it).";
		}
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
		$out[] = 'concept.idea is missing: say the site\'s visual idea in one sentence, the one idea that decides what the first screen shows, how the home page is ordered and what the imagery is.';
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

	// The concept reaches past the home page: one move is on an inner page,
	// carried by a block that page has of its own. A home section placed
	// again, or the title and column every page stands in, is not one.
	$judged = [];
	foreach ( (array) get( $seed, 'pages' ) as $page ) {
		if ( is_array( $page ) && '' === str( $page, 'plain' ) && ! in_array( str( $page, 'slug' ), UNJUDGED_PAGES, true ) ) {
			$judged[] = str( $page, 'slug' );
		}
	}
	$home_blocks = array_map( static fn ( $entry ): string => is_array( $entry ) ? str( $entry, 'block' ) : '', (array) get( $seed, 'home.entries' ) );
	$inner_moves = array_filter(
		$moves,
		static fn ( $move ): bool => is_array( $move )
			&& in_array( str( $move, 'where' ), $judged, true )
			&& ! in_array( str( $move, 'block' ), $home_blocks, true )
			&& ! in_array( str( $move, 'block' ), frame( $seed ), true )
	);
	if ( $judged && $moves && ! $inner_moves ) {
		$out[] = 'concept.moves has none on an inner page (' . implode( ', ', $judged ) . '). Give one move a page slug as its `where` and a block that page has of its own, not a home section placed again and not the title or text column every page has: the concept carries past the home page, and the sketch draws the top of that page.';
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
 * @param string       $fonts Path from the stylesheet to the theme's font folder (assets/fonts).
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
			$faces[] = '@font-face{font-family:"' . str( $face, 'fontFamily' ) . '";font-weight:' . str( $face, 'fontWeight', '400' ) . ';font-style:' . str( $face, 'fontStyle', 'normal' ) . ';font-display:swap;src:url("' . $fonts . '/' . $file . '") format("woff2")}';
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

// ---------------------------------------------------------------------------
// The studio: many rough first screens, drawn apart from the theme's rules.

/** The three things a roll constrains, with what each number means. */
const ROLL_AXES = [
	'headline'   => 'The cell of a 3 by 3 grid laid over the first screen that the headline starts in, as [column, row]; [0, 0] is the top left.',
	'field'      => 'The share of the first screen, from 0 to 1, that is a solid field of colour other than the page\'s ground.',
	'type_ratio' => 'The largest type on the first screen divided by the running text, at desktop width.',
];

/**
 * The numbers 0 to n-1 in an order drawn from the randomizer (Fisher and Yates).
 *
 * @param \Random\Randomizer $random The source of the draw.
 * @param int                $n      How many.
 * @return list<int>
 */
function permutation( \Random\Randomizer $random, int $n ): array {
	$items = range( 0, $n - 1 );
	for ( $i = $n - 1; $i > 0; $i-- ) {
		$j           = $random->getInt( 0, $i );
		$held        = $items[ $i ];
		$items[ $i ] = $items[ $j ];
		$items[ $j ] = $held;
	}
	return array_values( $items );
}

/**
 * Constraints for a round of candidates, drawn from a seed. The same seed
 * gives the same draw on any machine. The draws are spread on purpose: no
 * two candidates of a round share a headline cell (up to nine), and each
 * takes its field share and its type ratio from a different quarter of the
 * range, so a round cannot come out as one page four times.
 *
 * @param int $seed       The seed.
 * @param int $candidates How many to draw.
 * @return list<array{headline: array{0: int, 1: int}, field: float, type_ratio: float}>
 */
function roll( int $seed, int $candidates = 4 ): array {
	$random = new \Random\Randomizer( new \Random\Engine\Mt19937( $seed ) );
	$cells = permutation( $random, 9 );
	$field = permutation( $random, 4 );
	$type  = permutation( $random, 4 );
	$low   = log( 1.2 );
	$high  = log( 12 );

	$out = [];
	for ( $i = 0; $i < $candidates; $i++ ) {
		$cell    = $cells[ $i % 9 ];
		$quarter = ( $type[ $i % 4 ] + $random->getInt( 0, 100 ) / 100 ) / 4;
		$out[]   = [
			'headline'   => [ $cell % 3, intdiv( $cell, 3 ) ],
			'field'      => round( ( $field[ $i % 4 ] * 5 + $random->getInt( 0, 5 ) ) * 0.05, 2 ),
			'type_ratio' => round( exp( $low + $quarter * ( $high - $low ) ), 1 ),
		];
	}
	return $out;
}

/**
 * The words a studio process is started with. The tool writes them, so the
 * agent running the studio adds nothing of its own, and nothing about how
 * the theme is built reaches a designer.
 *
 * @param string $role designer, control or critic. (The second-pass prompt is written by scripts/design/studio.mjs, beside the pictures it is about.)
 */
function studio_prompt( string $role ): string {
	$files = "Work only in this folder. Read nothing outside it and ask for nothing else.\n\n";
	$thumb = "Write `thumb.html`: one free-standing HTML file with its own CSS inside it, showing the first screen of the home page as a visitor would meet it, at desktop width and at phone width. Use the real name, headline and words from `site.md`; write no placeholder text. Put `data-action` on the one link or button that is the main action. Load fonts by URL from where they are published. If the site is to have a dark mode, also write `thumb-dark.html`.\n\n";

	switch ( $role ) {
		case 'designer':
			$axes = '';
			foreach ( ROLL_AXES as $axis => $meaning ) {
				$axes .= "- `$axis`: $meaning\n";
			}
			return "# Design a first screen\n\n$files"
				. "Read `site.md` (the site's brief), `brief.md` (the seven things a design cannot break, and what is open), `roll.json` and, if there is a `refs` folder, the pictures in it with `refs.json` beside it: the business's own photographs, and objects from museum collections dealt to you alone.\n\n"
				. "`roll.json` holds three constraints drawn at random for you alone. They are not a style; they are a starting position you did not choose.\n\n$axes\n"
				. "At least two of the three must be plain to see on the first screen. You may break one, if keeping it would harm the site.\n\n"
				. "The business's own photographs are the most important thing you are given: what the place, the work and the materials really look like. A collection object gives one thing only, named in its `attribute` (a colour relationship, the character of its lettering, how dense it is, how it is composed, a motif, a texture), with the reason it was chosen; take that and nothing else. None is a layout to reproduce or an image to redraw: decide what this site shows from `site.md`.\n\n"
				. $thumb
				. "Then write `notes.json`: `{\"idea\": \"the design's one organising idea, in a sentence\", \"kept\": {\"headline\": true, \"field\": true, \"type_ratio\": true}, \"broke\": \"which constraint you broke, what you built instead and why, or an empty string\", \"refs\": [\"the id of each reference you drew on\"], \"fonts\": [\"each family and where it is published\"]}`.\n";
		case 'control':
			return "# Design a first screen\n\n$files"
				. "Read `site.md` (the site's brief) and `brief.md` (the seven things a design cannot break).\n\n"
				. "Draw the first screen you would expect a good site for this brief to have.\n\n"
				. $thumb
				. "Then write `notes.json`: `{\"idea\": \"the design's one organising idea, in a sentence\", \"fonts\": [\"each family and where it is published\"]}`.\n";
		case 'critic':
			return "# Choose two\n\n$files"
				. "Read `site.md` and `brief.md`. The pictures here are first screens proposed for that site, each as `<id>-desktop.png` and `<id>-phone.png`. You are told nothing else about them. `control` is the page anyone would have made; it is here to be measured against, and cannot be chosen.\n\n"
				. "Judge by what the pictures show, in this order:\n\n"
				. "1. Group the candidates by how the first screen is laid out: where the headline sits, what the image is and how much room it takes, how colour is used, how large the type is.\n"
				. "2. Cut any candidate that could be mistaken for `control` at a glance. If there is a `refs` folder, its pictures are what the designers were shown: the business's own photographs, and objects from museum collections. Cut any candidate that copies a collection object (redraws it, lifts its composition whole, or could be taken for it), and name the object in `reason`. Taking one quality from an object is the point; reproducing it is not. Using the business's own photographs is expected.\n"
				. "3. A candidate that is different but weak is the one most worth saving. If one change would mend it (the wrong words are the largest, a stretch of the screen is empty, the action sits too low), give it `refine` and say that change in `reason`: its designer gets one more try and you will see it again. Cut it only if it is hard to read throughout or careless.\n"
				. "4. Of those kept, choose the two that are furthest apart on at least two of: headline position, use of colour, type scale, what the image is made of. Two that show the same kind of image are one idea about what this site shows: if a candidate kept or sent to refine shows something else, wait for it and pick fewer for now. If none does, say in `apart` that the two share their image. Both must serve the brief.\n\n"
				. "Write `verdict.json`: `{\"candidates\": [{\"id\": \"t1\", \"group\": \"a few words naming its layout group\", \"verdict\": \"kept\", \"reason\": \"one sentence\"}], \"picked\": [\"two ids\"], \"apart\": \"what each of the two does that the other does not\"}`. `verdict` is `kept`, `refine` or `cut`. If fewer than two are worth choosing, pick fewer and say so in `apart`: the ones sent to refine come back, or another round is drawn.\n";
	}
	return '';
}

// ---------------------------------------------------------------------------
// What the studio may look at: open collections and the owner's own material.
//
// A reference is an object in a collection that publishes a rights field for
// each item, fetched by its id from that collection's API. A page's address
// is never a reference: screenshots of other people's sites were what the
// studio used first, and nobody had agreed to it.

/**
 * The collections a reference may come from: where an object's record is read
 * (`%s` is the object id), which hosts its images may come from, and the
 * field each item's rights are read from. A collection is added here, with
 * its reader in ref_from_record() and a test, never by giving a URL.
 */
const REF_SOURCES = [
	'met'       => [
		'name'   => 'The Metropolitan Museum of Art',
		'record' => 'https://collectionapi.metmuseum.org/public/collection/v1/objects/%s',
		'images' => [ 'images.metmuseum.org' ],
		'rights' => 'isPublicDomain',
	],
	'artic'     => [
		'name'   => 'Art Institute of Chicago',
		'record' => 'https://api.artic.edu/api/v1/artworks/%s?fields=id,title,artist_display,date_display,is_public_domain,image_id',
		'images' => [ 'www.artic.edu' ],
		'rights' => 'is_public_domain',
	],
	'cleveland' => [
		'name'   => 'Cleveland Museum of Art',
		'record' => 'https://openaccess-api.clevelandart.org/api/artworks/%s',
		'images' => [ 'openaccess-cdn.clevelandart.org' ],
		'rights' => 'share_license_status',
	],
];

/** The one thing a reference may give a design. Each reference names one. */
const REF_ATTRIBUTES = [ 'colour', 'type', 'density', 'composition', 'motif', 'texture' ];

/** How an owner's photograph may be theirs to give. */
const OWNER_BASES = [ 'owner', 'employee', 'licence', 'assignment' ];

/**
 * Whether a rights value lets a business use an item as design input, and
 * the licence it is. Accepts CC0, public domain and CC BY (CC BY-SA too, but
 * it is never shipped). Refuses non-commercial, no-derivatives, all rights
 * reserved, unknown and empty: a business site is commercial use, and
 * cropping or recolouring is an adaptation.
 *
 * @param string $raw The rights value as the collection gave it.
 * @return array{0: bool, 1: string, 2: string} Accepted, the licence or the reason, its URL.
 */
function licence_verdict( string $raw ): array {
	$value = strtolower( trim( $raw ) );
	$words = ' ' . (string) preg_replace( '/[^a-z0-9.]+/', ' ', $value ) . ' ';
	if ( '' === $value || str_contains( $words, ' unknown ' ) || str_contains( $words, ' false ' ) ) {
		return [ false, 'no open licence on this item', '' ];
	}
	if ( str_contains( $words, ' nc ' ) || str_contains( $value, 'noncommercial' ) || str_contains( $value, 'non-commercial' ) ) {
		return [ false, 'non-commercial only, and a business site is commercial use', '' ];
	}
	if ( str_contains( $words, ' nd ' ) || str_contains( $value, 'noderiv' ) || str_contains( $value, 'no deriv' ) ) {
		return [ false, 'no derivatives, and cropping or recolouring is one', '' ];
	}
	if ( str_contains( $value, 'all rights reserved' ) || str_contains( $value, 'copyrighted' ) ) {
		return [ false, 'all rights reserved', '' ];
	}
	if ( str_contains( $words, ' cc0 ' ) || str_contains( $value, 'publicdomain/zero' ) ) {
		return [ true, 'CC0-1.0', 'https://creativecommons.org/publicdomain/zero/1.0/' ];
	}
	if ( str_contains( $value, 'public domain' ) || str_contains( $words, ' pdm ' ) || str_contains( $value, 'publicdomain/mark' ) || str_contains( $words, ' true ' ) ) {
		return [ true, 'public domain', 'https://creativecommons.org/publicdomain/mark/1.0/' ];
	}
	if ( preg_match( '/\bcc[ -]?by[ -]?sa\b(?:[ -]?(\d\.\d))?/', $value, $found ) ) {
		$version = $found[1] ?? '4.0';
		return [ true, "CC-BY-SA-$version", "https://creativecommons.org/licenses/by-sa/$version/" ];
	}
	if ( preg_match( '/\bcc[ -]?by\b(?:[ -]?(\d\.\d))?/', $value, $found ) ) {
		$version = $found[1] ?? '4.0';
		return [ true, "CC-BY-$version", "https://creativecommons.org/licenses/by/$version/" ];
	}
	return [ false, 'not a licence the gate accepts (CC0, public domain, CC BY)', '' ];
}

/**
 * What one collection record says about the object: its title, maker and
 * page, its image, and its rights read from that item's own field. A record
 * without the field is refused rather than guessed.
 *
 * @param string       $source A key of REF_SOURCES.
 * @param string       $object The object's id there.
 * @param array<mixed> $record The record as decoded JSON.
 * @return array{title: string, creator: string, date: string, page: string, image: string, rights_raw: string, licence: string, licence_url: string, problem: string}
 */
function ref_from_record( string $source, string $object, array $record ): array {
	$out  = [
		'title'       => '',
		'creator'     => '',
		'date'        => '',
		'page'        => '',
		'image'       => '',
		'rights_raw'  => '',
		'licence'     => '',
		'licence_url' => '',
		'problem'     => '',
	];
	$known = REF_SOURCES[ $source ] ?? null;
	$data  = 'met' === $source ? $record : ( is_array( $record['data'] ?? null ) ? $record['data'] : [] );
	$have  = null !== $known && array_key_exists( $known['rights'], $data );
	switch ( $source ) {
		case 'met':
			$out['title']   = str( $data, 'title' );
			$out['creator'] = str( $data, 'artistDisplayName' );
			$out['date']    = str( $data, 'objectDate' );
			$out['page']    = str( $data, 'objectURL' );
			$out['image']   = '' !== str( $data, 'primaryImageSmall' ) ? str( $data, 'primaryImageSmall' ) : str( $data, 'primaryImage' );
			$raw            = $data['isPublicDomain'] ?? null;
			$out['rights_raw'] = 'isPublicDomain=' . ( true === $raw ? 'true' : 'false' );
			break;
		case 'artic':
			$out['title']   = str( $data, 'title' );
			$out['creator'] = str( $data, 'artist_display' );
			$out['date']    = str( $data, 'date_display' );
			$out['page']    = 'https://www.artic.edu/artworks/' . rawurlencode( $object );
			$out['image']   = '' !== str( $data, 'image_id' ) ? 'https://www.artic.edu/iiif/2/' . rawurlencode( str( $data, 'image_id' ) ) . '/full/843,/0/default.jpg' : '';
			$out['rights_raw'] = 'is_public_domain=' . ( true === ( $data['is_public_domain'] ?? null ) ? 'true' : 'false' );
			break;
		case 'cleveland':
			$out['title']   = str( $data, 'title' );
			$creators       = is_array( $data['creators'] ?? null ) ? $data['creators'] : [];
			$out['creator'] = is_array( $creators[0] ?? null ) ? str( $creators[0], 'description' ) : '';
			$out['date']    = str( $data, 'creation_date' );
			$out['page']    = str( $data, 'url' );
			$out['image']   = str( $data, 'images.web.url' );
			$out['rights_raw'] = 'share_license_status=' . str( $data, 'share_license_status' );
			break;
		default:
			$out['problem'] = "\"$source\" is not a collection the studio reads (" . implode( ', ', array_keys( REF_SOURCES ) ) . ')';
			return $out;
	}

	if ( null === $known || ! $have ) {
		$out['problem'] = 'the record has no rights field (' . ( $known['rights'] ?? '' ) . '), so its rights are unknown';
		return $out;
	}
	[ $ok, $licence, $url ] = licence_verdict( (string) preg_replace( '/^[^=]*=/', '', $out['rights_raw'] ) );
	if ( ! $ok ) {
		$out['problem'] = $licence;
		return $out;
	}
	$out['licence']     = $licence;
	$out['licence_url'] = $url;
	$host               = (string) parse_url( $out['image'], PHP_URL_HOST );
	if ( '' === $out['image'] ) {
		$out['problem'] = 'the record has no image';
	} elseif ( ! in_array( $host, $known['images'], true ) || ! str_starts_with( $out['image'], 'https://' ) ) {
		$out['problem'] = "its image is on $host, which is not where " . $known['name'] . ' publishes images';
	}
	return $out;
}

/**
 * What is wrong with a reference as the agent listed it, before anything is
 * fetched: it names a collection and an object, the one thing it gives, why,
 * and the search and rank it was found at.
 *
 * @param array<mixed> $ref One entry of the studio's refs.json.
 * @return list<string>
 */
function ref_problems( array $ref ): array {
	$out = [];
	if ( isset( $ref['url'] ) ) {
		$out[] = 'gives a url. A page\'s address is not a reference: name a collection and an object in it';
	}
	if ( ! isset( REF_SOURCES[ str( $ref, 'source' ) ] ) ) {
		$out[] = '`source` must be one of ' . implode( ', ', array_keys( REF_SOURCES ) );
	}
	if ( ! preg_match( '/^[\w.\-]+$/', str( $ref, 'object' ) ) ) {
		$out[] = '`object` must be the id the collection gives the object';
	}
	if ( ! in_array( str( $ref, 'attribute' ), REF_ATTRIBUTES, true ) ) {
		$out[] = '`attribute` must be the one thing it gives: ' . implode( ', ', REF_ATTRIBUTES );
	}
	foreach ( [ 'reason', 'query' ] as $key ) {
		if ( '' === trim( str( $ref, $key ) ) ) {
			$out[] = "`$key` is missing";
		}
	}
	if ( ! is_int( $ref['rank'] ?? null ) || $ref['rank'] < 1 ) {
		$out[] = '`rank` must be where it came in its search, from 1';
	}
	return $out;
}

/**
 * Warnings about a board of accepted references: search ranks whatever is
 * loud, and one collection leans one way, so a board spreads across both.
 *
 * @param list<array<mixed>> $refs Accepted references.
 * @return list<string>
 */
function board_warnings( array $refs ): array {
	$out = [];
	if ( count( $refs ) < 3 ) {
		$out[] = count( $refs ) . ' references were accepted; fewer than three is a thin board, and the record says so.';
		return $out;
	}
	$sources = array_count_values( array_map( static fn ( array $ref ): string => str( $ref, 'source' ), $refs ) );
	foreach ( $sources as $source => $count ) {
		if ( $count / count( $refs ) > 0.4 ) {
			$out[] = "$count of " . count( $refs ) . " references come from $source. No collection should give more than 40%.";
		}
	}
	$top = count( array_filter( $refs, static fn ( array $ref ): bool => is_int( $ref['rank'] ?? null ) && $ref['rank'] <= 20 ) );
	if ( $top * 2 > count( $refs ) ) {
		$out[] = "$top of " . count( $refs ) . ' references were in the first 20 results of their search. Look further down: at most half should be.';
	}
	return $out;
}

/**
 * What stops one of the owner's files being used: a photograph is the
 * photographer's until the owner shows it is theirs to give, and a person in
 * it needs a release.
 *
 * @param array<mixed> $item  One entry of owner.json.
 * @param string       $owner The studio's owner folder.
 * @return list<string>
 */
function owner_problems( array $item, string $owner ): array {
	$out  = [];
	$file = str( $item, 'file' );
	if ( '' === $file || str_contains( $file, '..' ) || str_starts_with( $file, '/' ) || ! is_file( "$owner/$file" ) ) {
		$out[] = "`file` must name a file in $owner";
	}
	if ( '' === trim( str( $item, 'what' ) ) ) {
		$out[] = '`what` is missing: say what it shows';
	}
	$basis = str( $item, 'basis' );
	if ( ! in_array( $basis, OWNER_BASES, true ) ) {
		$out[] = 'has no rights basis (`basis`: ' . implode( ', ', OWNER_BASES ) . '). A photograph belongs to whoever took it until the owner shows otherwise';
	} elseif ( in_array( $basis, [ 'licence', 'assignment' ], true ) && '' === str( $item, 'document' ) ) {
		$out[] = "is used under a $basis, but `document` names no copy of it";
	}
	if ( '' === trim( str( $item, 'photographer' ) ) && 'owner' !== $basis ) {
		$out[] = '`photographer` is missing';
	}
	if ( true === ( $item['people'] ?? false ) && ! ( $item['releases'] ?? [] ) && true !== ( $item['redacted'] ?? false ) ) {
		$out[] = 'shows people who can be recognised, with no release: file the releases, or crop or blur them and set `redacted`';
	}
	return $out;
}

/**
 * Two references for each designer: no two designers the same pair while
 * pairs last, and each reference handed out as evenly as the count allows.
 * When every designer saw the same references, every designer drew the
 * picture one of them showed.
 *
 * @param list<string> $refs       Reference ids, in order.
 * @param list<string> $candidates Designer ids, in order.
 * @return array<string, list<string>>
 */
function deal( array $refs, array $candidates ): array {
	$out = [];
	if ( count( $refs ) < 3 ) {
		foreach ( $candidates as $candidate ) {
			$out[ $candidate ] = $refs;
		}
		return $out;
	}
	$all   = [];
	foreach ( $refs as $i => $one ) {
		foreach ( array_slice( $refs, $i + 1 ) as $two ) {
			$all[] = [ $one, $two ];
		}
	}
	$pairs = $all;
	$used  = array_fill_keys( $refs, 0 );
	foreach ( $candidates as $candidate ) {
		$best = 0;
		foreach ( $pairs as $i => $pair ) {
			if ( $used[ $pair[0] ] + $used[ $pair[1] ] < $used[ $pairs[ $best ][0] ] + $used[ $pairs[ $best ][1] ] ) {
				$best = $i;
			}
		}
		$pick = $pairs[ $best ];
		array_splice( $pairs, $best, 1 );
		if ( ! $pairs ) {
			$pairs = $all;
		}
		++$used[ $pick[0] ];
		++$used[ $pick[1] ];
		$out[ $candidate ] = $pick;
	}
	return $out;
}

/**
 * The credit line for a font, from its licence file.
 *
 * @param string $family  The family's name.
 * @param string $licence The licence file's text.
 */
function font_credit( string $family, string $licence ): string {
	$name = match ( true ) {
		(bool) preg_match( '/SIL OPEN FONT LICEN[CS]E/i', $licence ) => 'SIL Open Font License 1.1',
		(bool) preg_match( '/Apache License/i', $licence )            => 'Apache License 2.0',
		(bool) preg_match( '/UBUNTU FONT LICEN[CS]E/i', $licence )    => 'Ubuntu Font Licence 1.0',
		default                                                        => '',
	};
	return '' === $name ? '' : "$family, under the $name.";
}

/**
 * What is wrong with a site's record of where its design came from: every
 * shipped asset has a credit line, and a site that ships anything credited
 * has a credits page.
 *
 * @param array<mixed> $lineage docs/design/lineage.json.
 * @param bool         $page    Whether pages/credits exists.
 * @return list<string>
 */
function lineage_problems( array $lineage, bool $page ): array {
	$out     = [];
	$shipped = 0;
	foreach ( (array) get( $lineage, 'entries' ) as $entry ) {
		if ( ! is_array( $entry ) || true !== ( $entry['ships'] ?? false ) ) {
			continue;
		}
		++$shipped;
		if ( 'reference' === str( $entry, 'kind' ) ) {
			$out[] = 'docs/design/lineage.json ships reference ' . str( $entry, 'id' ) . '. A reference is for looking at, never part of the site.';
		} elseif ( '' === trim( str( $entry, 'credit' ) ) ) {
			$out[] = 'docs/design/lineage.json ships ' . str( $entry, 'id' ) . ' with no `credit`: say whose it is and under what licence.';
		}
	}
	if ( $shipped && ! $page ) {
		$out[] = 'docs/design/lineage.json ships ' . $shipped . ' credited ' . ( 1 === $shipped ? 'asset' : 'assets' ) . ', and there is no pages/credits. Run `composer design -- --credits`.';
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
