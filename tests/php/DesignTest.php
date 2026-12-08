<?php
/**
 * Tests for scripts/design/lib.php: how a design seed becomes tokens, and
 * how the check measures a site against the boilerplate.
 *
 * @package blockstudio-theme
 */

namespace Starter\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Starter\Design;
use Starter\Tokens;

final class DesignTest extends TestCase {

	/**
	 * A JSON file from the repository.
	 *
	 * @return array<mixed>
	 */
	private static function read( string $path ): array {
		return (array) json_decode( (string) file_get_contents( STARTER_PATH . '/' . $path ), true );
	}

	/**
	 * Every direction file by name.
	 *
	 * @return array<string, array<mixed>>
	 */
	private static function directions(): array {
		$out = [];
		foreach ( glob( STARTER_PATH . '/scripts/design/directions/*.json' ) ?: [] as $file ) {
			$out[ basename( $file, '.json' ) ] = self::read( 'scripts/design/directions/' . basename( $file ) );
		}
		return $out;
	}

	/**
	 * A seed for one direction with a given primary colour, as an agent writes it.
	 *
	 * @return array<mixed>
	 */
	private static function seed( string $direction, string $primary ): array {
		return Design\resolve(
			[
				'status'    => 'set',
				'site'      => [ 'contact' => [ 'method' => 'none' ] ],
				'direction' => [ 'name' => $direction ],
				'palette'   => [ 'primary' => $primary ],
			],
			self::directions()
		);
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public static function direction_colours(): array {
		$out = [];
		foreach ( array_keys( self::directions() ) as $name ) {
			foreach ( [ 'pale' => '#fde68a', 'dark' => '#0f172a', 'vivid' => '#e11d48' ] as $label => $hex ) {
				$out[ "$name, $label" ] = [ $name, $hex ];
			}
		}
		return $out;
	}

	#[DataProvider( 'direction_colours' )]
	public function test_derived_palettes_meet_the_contrast_floors( string $direction, string $primary ): void {
		$palette = Design\palette( self::seed( $direction, $primary ) );

		foreach ( array_filter( [ $palette['light'], $palette['dark'] ] ) as $roles ) {
			$this->assertSame( [], array_diff( Design\ROLES, array_keys( $roles ) ) );
			$this->assertGreaterThanOrEqual( 4.5, Tokens\contrast( $roles['contrast'], $roles['base'] ) );
			$this->assertGreaterThanOrEqual( 4.5, Tokens\contrast( $roles['muted'], $roles['base'] ) );
			$this->assertGreaterThanOrEqual( 4.5, Tokens\contrast( $roles['on-primary'], $roles['primary'] ) );
			$this->assertGreaterThanOrEqual( 4.5, Tokens\contrast( $roles['primary'], $roles['base'] ) );
		}
	}

	/**
	 * @return array<string, array{string, string, string}>
	 */
	public static function grounds(): array {
		$out = [];
		foreach ( Design\CHOICES['ground'] as $ground ) {
			foreach ( Design\CHOICES['neutral'] as $neutral ) {
				foreach ( [ 'pale' => '#fde68a', 'dark' => '#0f172a', 'vivid' => '#e11d48' ] as $label => $hex ) {
					$out[ "$ground, $neutral, $label" ] = [ $ground, $neutral, $hex ];
				}
			}
		}
		return $out;
	}

	#[DataProvider( 'grounds' )]
	public function test_every_ground_meets_every_contrast_pair_in_both_schemes( string $ground, string $neutral, string $primary ): void {
		$palette = Design\palette(
			[
				'palette' => [
					'primary' => $primary,
					'neutral' => $neutral,
					'ground'  => $ground,
				],
			]
		);

		foreach ( [ $palette['light'], (array) $palette['dark'] ] as $roles ) {
			$this->assertSame( Design\ROLES, array_keys( $roles ) );
			foreach ( Design\CONTRAST as [ $text, $on, $min ] ) {
				$this->assertGreaterThanOrEqual( $min, Tokens\contrast( $roles[ $text ], $roles[ $on ] ), "$text on $on" );
			}
		}
	}

	public function test_the_ground_changes_how_light_the_page_is(): void {
		$base = static fn ( string $ground ): float => (float) Tokens\luminance(
			Design\palette(
				[
					'palette' => [
						'primary' => '#7a3b1d',
						'neutral' => 'warm',
						'ground'  => $ground,
					],
				]
			)['light']['base']
		);

		$this->assertSame( '#ffffff', Design\palette( [ 'palette' => [ 'ground' => 'stark', 'neutral' => 'warm' ] ] )['light']['base'] );
		$this->assertSame( '#000000', Design\palette( [ 'palette' => [ 'ground' => 'stark' ] ] )['light']['contrast'] );
		$this->assertLessThan( $base( 'crisp' ), $base( 'paper' ) );
		$this->assertSame( Design\palette( [ 'palette' => [ 'primary' => '#7a3b1d' ] ] ), Design\palette( [ 'palette' => [ 'primary' => '#7a3b1d', 'ground' => 'crisp' ] ] ) );
	}

	public function test_on_accent_is_whichever_of_page_and_text_reads_better(): void {
		$roles = Design\palette( [ 'palette' => [ 'primary' => '#1d4ed8', 'roles' => [ 'accent' => '#fde047' ] ] ] )['light'];
		$this->assertSame( $roles['contrast'], $roles['on-accent'] );

		$roles = Design\palette( [ 'palette' => [ 'primary' => '#1d4ed8', 'roles' => [ 'accent' => '#7c2d12' ] ] ] )['light'];
		$this->assertSame( $roles['base'], $roles['on-accent'] );

		$roles = Design\palette( [ 'palette' => [ 'primary' => '#1d4ed8', 'roles' => [ 'accent' => '#7c2d12', 'on-accent' => '#fde047' ] ] ] )['light'];
		$this->assertSame( '#fde047', $roles['on-accent'] );
	}

	public function test_the_seed_owns_the_button_and_the_body_leading(): void {
		$tokens = static fn ( array $seed ): array => Design\tokens( $seed, self::read( 'scripts/design/fonts.json' ) );
		$theme  = self::read( 'theme.json' );

		$this->assertEquals( $tokens( [] )['styles.elements.button'], Design\get( $theme, 'styles.elements.button' ), 'the boilerplate keeps the button it had' );
		$this->assertSame( '1.6', $tokens( [] )['styles.typography.lineHeight'] );
		$this->assertSame( '1.75', $tokens( [ 'type' => [ 'leading' => '1.75' ] ] )['styles.typography.lineHeight'] );

		$seen = [];
		foreach ( Design\CHOICES['button'] as $kind ) {
			$button = $tokens( [ 'shape' => [ 'button' => $kind ] ] )['styles.elements.button'];
			// Colours are palette variables, so a band that repoints the palette repoints its buttons.
			$this->assertMatchesRegularExpression( '/^(transparent|var\(--wp--preset--color--[a-z-]+\))$/', $button['color']['background'], $kind );
			$this->assertStringStartsWith( 'var(--wp--preset--color--', $button['color']['text'], $kind );
			$this->assertSame( $button[':hover'], $button[':focus'], $kind );
			$seen[] = serialize( $button );
		}
		$this->assertCount( count( Design\CHOICES['button'] ), array_unique( $seen ), 'each kind is a different button' );

		$custom = $tokens( [ 'shape' => [ 'button' => 'pill', 'button_values' => [ 'paddingBlock' => '1em', 'text' => 'on-accent', 'unknown' => 'x' ] ] ] )['styles.elements.button'];
		$this->assertSame( '1em', $custom['spacing']['padding']['top'] );
		$this->assertSame( 'var(--wp--preset--color--on-accent)', $custom['color']['text'] );

		$applied = Design\apply( $theme, $tokens( [ 'shape' => [ 'button' => 'underlined' ], 'type' => [ 'leading' => '1.7' ] ] ) );
		$this->assertSame( '0 0 2px', Design\get( $applied, 'styles.elements.button.border.width' ) );
		$this->assertSame( '1.7', Design\get( $applied, 'styles.typography.lineHeight' ) );
		$this->assertSame( Design\get( $theme, 'styles.elements.link' ), Design\get( $applied, 'styles.elements.link' ), 'nothing else in styles moves' );
	}

	public function test_an_adopted_theme_keeps_its_own_button_and_leading(): void {
		$tokens = static fn ( array $seed ): array => Design\tokens( $seed, self::read( 'scripts/design/fonts.json' ) );

		$this->assertArrayNotHasKey( 'styles.elements.button', $tokens( [ 'status' => 'adopted' ] ) );
		$this->assertArrayNotHasKey( 'styles.typography.lineHeight', $tokens( [ 'status' => 'adopted' ] ) );
		$this->assertArrayHasKey( 'styles.elements.button', $tokens( [ 'status' => 'adopted', 'shape' => [ 'button' => 'pill' ] ] ) );
	}

	public function test_explicit_roles_win_and_are_not_reported_as_moved(): void {
		// Not the project's design.json: a site's seed usually derives its roles.
		$seed                     = self::seed( 'quiet', '#1d4ed8' );
		$seed['palette']['roles'] = [ 'base' => '#ffffff', 'surface' => '#f4f4f5', 'contrast' => '#18181b', 'muted' => '#52525b', 'line' => '#e4e4e7', 'primary' => '#1d4ed8', 'on-primary' => '#ffffff', 'accent' => '#b45309' ];

		$palette = Design\palette( $seed );

		$this->assertSame( '#b45309', $palette['light']['accent'] );
		$this->assertSame( [], $palette['notes'] );
	}

	public function test_a_light_only_scheme_has_no_dark_palette(): void {
		$seed                      = self::seed( 'quiet', '#0f766e' );
		$seed['palette']['scheme'] = 'light';

		$this->assertNull( Design\palette( $seed )['dark'] );
	}

	public function test_font_sizes_follow_the_scale_and_are_capped(): void {
		$seed  = [ 'type' => [ 'base' => 1, 'scale' => 1.6 ] ];
		$sizes = Design\font_sizes( $seed );

		$this->assertCount( 6, $sizes );
		$this->assertSame( '1rem', $sizes[1]['size'] );
		$this->assertSame( '1.6rem', $sizes[2]['size'] );
		$this->assertSame( '7rem', end( $sizes )['size'] );
	}

	public function test_the_boilerplate_seed_produces_its_own_theme_json(): void {
		$seed  = self::read( 'design.json' );
		$theme = self::read( 'theme.json' );

		$this->assertSame( [], Design\drift( $theme, Design\tokens( $seed, self::read( 'scripts/design/fonts.json' ) ) ) );
	}

	public function test_drift_names_the_path_that_moved(): void {
		$seed   = self::read( 'design.json' );
		$theme  = self::read( 'theme.json' );
		$tokens = Design\tokens( $seed, self::read( 'scripts/design/fonts.json' ) );

		$theme['settings']['custom']['radius']['small'] = '0';

		$this->assertSame( [ 'custom.radius' ], Design\drift( $theme, $tokens ) );
	}

	public function test_story_reads_the_block_that_does_each_sections_job(): void {
		$source = <<<'HTML'
			<!-- A comment with <bs:starter-quote /> in it is skipped. -->
			<bs:starter-hero layout="split" heading="Hi" />
			<bs:starter-section layout="split">
				<h2>Why</h2>
				<p>Words.</p>
			</bs:starter-section>
			<bs:starter-section tone="surface">
				<bs:starter-steps heading="How" />
				<bs:starter-cards />
			</bs:starter-section>
			<block name="core/group"><p>Plain</p></block>
			HTML;

		$this->assertSame(
			[
				[ 'block' => 'hero', 'layout' => 'split' ],
				[ 'block' => 'section', 'layout' => 'split' ],
				[ 'block' => 'steps', 'layout' => '' ],
				[ 'block' => 'block', 'layout' => '' ],
			],
			Design\story( $source, 'starter' )
		);
	}

	public function test_story_counts_a_placed_pattern_as_its_own_sections(): void {
		$patterns = sys_get_temp_dir() . '/starter-story-' . getmypid();
		@mkdir( "$patterns/booking-steps", 0777, true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- may exist from an earlier run.
		file_put_contents( "$patterns/booking-steps/index.php", '<bs:starter-section><bs:starter-steps heading="Next" /></bs:starter-section>' );

		$source = '<bs:starter-hero layout="split" /><block name="core/pattern" slug="blockstudio/starter-booking-steps" /><block name="core/pattern" slug="blockstudio/starter-missing" />';

		$this->assertSame(
			[
				[ 'block' => 'hero', 'layout' => 'split' ],
				[ 'block' => 'steps', 'layout' => '' ],
				[ 'block' => 'block', 'layout' => '' ],
			],
			Design\story( $source, 'starter', $patterns )
		);
		$this->assertSame( 'block', Design\story( $source, 'starter' )[1]['block'], 'Without the folder a pattern is an unknown section.' );
	}

	public function test_set_attribute_replaces_or_adds_one_attribute(): void {
		$source = '<bs:starter-site-header layout="bar" />';

		$this->assertSame( '<bs:starter-site-header layout="centred" />', Design\set_attribute( $source, 'bs:starter-site-header', 'layout', 'centred' ) );
		$this->assertSame( 'centred', Design\part_layout( Design\set_attribute( $source, 'bs:starter-site-header', 'layout', 'centred' ), 'bs:starter-site-header', 'bar' ) );
		$this->assertSame( 'bar', Design\part_layout( '<bs:starter-site-header />', 'bs:starter-site-header', 'bar' ) );
	}

	public function test_differs_needs_real_moves_on_each_axis(): void {
		$baseline = self::read( 'docs/baseline/boilerplate.json' );

		$this->assertSame( [ 'palette' => false, 'type' => false, 'home' => false ], Design\differs( $baseline, $baseline ) );

		$recoloured                        = $baseline;
		$recoloured['palette']['primary']  = '#be123c';
		$this->assertFalse( Design\differs( $recoloured, $baseline )['palette'], 'A new primary alone is the boilerplate in new colours.' );

		$recoloured['palette']['surface'] = '#e8dcc6';
		$recoloured['palette']['line']    = '#c9b48f';
		$this->assertTrue( Design\differs( $recoloured, $baseline )['palette'] );

		$swapped         = $baseline;
		$swapped['home'] = array_reverse( $baseline['home'] );
		$this->assertTrue( Design\differs( $swapped, $baseline )['home'] );

		$one            = $baseline;
		$one['home'][0] = 'hero:split';
		$this->assertFalse( Design\differs( $one, $baseline )['home'], 'One changed section is not a different home page.' );
	}

	public function test_problems_explain_what_to_fix(): void {
		$directions = self::directions();
		$catalogue  = self::read( 'scripts/design/fonts.json' );

		$this->assertSame( [], Design\problems( self::read( 'design.json' ), $directions, $catalogue ) );
		$this->assertStringContainsString( 'composer design', Design\problems( [ 'status' => 'new' ], $directions, $catalogue )[0] );

		$seed                   = self::seed( 'crafted', '#9a3412' );
		$seed['motif']          = 'stars';
		$seed['type']['display'] = 'comic-sans';
		$problems               = implode( "\n", Design\problems( $seed, $directions, $catalogue ) );

		$this->assertStringContainsString( 'motif is "stars"', $problems );
		$this->assertStringContainsString( 'type.display is "comic-sans"', $problems );
	}

	public function test_every_direction_names_fonts_and_choices_that_exist(): void {
		$catalogue = self::read( 'scripts/design/fonts.json' );
		$arcs      = self::read( 'scripts/design/arcs.json' );

		foreach ( self::directions() as $name => $direction ) {
			// The home entries come from the arc and the agent's jobs, not the direction.
			$problems = array_filter(
				Design\problems( self::seed( $name, '#2563eb' ), self::directions(), $catalogue ),
				static fn ( string $problem ): bool => ! preg_match( '/^(home\.entries|concept\.|header\.block|footer\.block)/', $problem )
			);
			$this->assertSame( [], array_values( $problems ), $name );
			$seed = self::seed( $name, '#2563eb' );
			$this->assertArrayHasKey( (string) Design\get( $direction, 'defaults.home.arc' ), $arcs, $name );
			foreach ( Design\fonts( $seed ) as $font ) {
				$this->assertTrue( 'system' === $font || is_dir( STARTER_PATH . "/scripts/design/fonts/$font" ), "$name: $font" );
			}
		}
	}

	public function test_json_keeps_short_lists_on_one_line(): void {
		$this->assertSame( "{\n\t\"a\": [ 1, 2 ],\n\t\"b\": {\n\t\t\"c\": \"d\"\n\t}\n}", Design\json( [ 'a' => [ 1, 2 ], 'b' => [ 'c' => 'd' ] ] ) );
	}
	public function test_a_dark_scheme_keeps_both_palettes_and_records_itself(): void {
		$seed                      = self::seed( 'crafted', '#e0a24a' );
		$seed['palette']['scheme'] = 'dark';
		$tokens                    = Design\tokens( $seed, self::read( 'scripts/design/fonts.json' ) );

		$this->assertSame( 'dark', $tokens['custom.scheme'] );
		$this->assertIsArray( $tokens['custom.dark'], 'The dark palette is what the screen shows.' );
		$this->assertNotEmpty( $tokens['color.palette'], 'The light palette is what prints.' );
	}

	public function test_a_dark_base_needs_the_dark_scheme(): void {
		$directions = self::directions();
		$catalogue  = self::read( 'scripts/design/fonts.json' );
		$seed       = self::seed( 'crafted', '#e0a24a' );

		$seed['palette']['scheme'] = 'light';
		$seed['palette']['roles']  = [ 'base' => '#14110e', 'contrast' => '#efe5d4' ];
		$this->assertStringContainsString( 'set palette.scheme to "dark"', implode( "\n", Design\problems( $seed, $directions, $catalogue ) ) );

		$seed['palette']['scheme'] = 'dark';
		$this->assertStringNotContainsString( 'palette.scheme', implode( "\n", Design\problems( $seed, $directions, $catalogue ) ) );
	}

	public function test_the_inner_page_frame_is_the_sites_own_and_is_not_a_pages_section(): void {
		$seed          = self::designed();
		$seed['inner'] = Design\FRAME;
		$site          = self::site();
		$this->assertStringContainsString( 'inner names "page-title", but blockstudio/page-title/ does not exist', implode( "\n", Design\site_problems( $seed, $site ) ) );

		$site['blocks']         = array_merge( $site['blocks'], [ 'page-title', 'page-body' ] );
		$site['pages']['paper'] = [ 'page-title', 'page-body', 'paper-swatches' ];
		$site['pages']['order'] = [ 'page-title', 'page-body' ];
		$this->assertSame( [], Design\site_problems( $seed, $site ), 'A plain page inside the frame passes with its reason.' );

		$site['pages']['about'] = [ 'page-title', 'page-body' ];
		$problems               = implode( "\n", Design\site_problems( $seed, $site ) );
		$this->assertStringContainsString( 'pages/about has no section from a block of this site\'s (its title and text column are on every page', $problems );

		unset( $seed['inner'] );
		$this->assertStringNotContainsString( 'pages/about', implode( "\n", Design\site_problems( $seed, $site ) ), 'A seed without inner is checked as before.' );

		$seed['inner'] = [ 'title' => 'hero', 'body' => 'masthead' ];
		$problems      = implode( "\n", Design\concept_problems( $seed ) );
		$this->assertStringContainsString( 'inner.title is "hero", one of the boilerplate\'s blocks', $problems );
		$this->assertStringContainsString( 'inner.body is "masthead", which is the header or footer block', $problems );
	}

	public function test_a_designed_site_says_how_people_reach_it(): void {
		$seed       = self::designed();
		$directions = [ 'editorial' => self::read( 'scripts/design/directions/editorial.json' ) ];
		$catalogue  = self::read( 'scripts/design/fonts.json' );
		$about      = static fn ( array $seed ): string => implode( "\n", array_filter( Design\problems( Design\resolve( $seed, $directions ), $directions, $catalogue ), static fn ( string $p ): bool => str_contains( $p, 'site.contact' ) ) );

		unset( $seed['site']['contact'] );
		$this->assertStringContainsString( 'site.contact is missing', $about( $seed ), 'A designed site says how people reach it, or that they do not.' );

		$seed['site']['contact'] = [ 'method' => 'pigeon' ];
		$this->assertStringContainsString( 'site.contact.method is "pigeon"', $about( $seed ) );
		$seed['site']['contact'] = [ 'method' => 'email' ];
		$this->assertStringContainsString( 'site.contact.value is missing', $about( $seed ) );
		$seed['site']['contact'] = [ 'method' => 'none' ];
		$this->assertSame( '', $about( $seed ) );
		$seed['site']['contact'] = [ 'method' => 'email', 'value' => 'studio@example.com' ];
		$this->assertSame( '', $about( $seed ) );
	}

	public function test_a_closing_cta_above_a_statement_footer_is_a_caution(): void {
		$seed                    = self::seed( 'bold', '#111111' );
		$seed['home']['entries'] = [ [ 'block' => 'hero', 'job' => 'a' ], [ 'block' => 'cta', 'job' => 'b' ] ];

		$seed['footer']['layout'] = 'statement';
		$this->assertCount( 1, Design\cautions( $seed ) );

		$seed['footer']['layout'] = 'compact';
		$this->assertSame( [], Design\cautions( $seed ) );

		$seed['footer']['layout']  = 'statement';
		$seed['home']['entries'][] = [ 'block' => 'faq', 'job' => 'c' ];
		$this->assertSame( [], Design\cautions( $seed ) );
	}

	public function test_no_direction_keeps_the_boilerplates_type_sizes(): void {
		$baseline = self::read( 'docs/baseline/boilerplate.json' );

		foreach ( array_keys( self::directions() ) as $name ) {
			$sizes = array_column( Design\font_sizes( self::seed( $name, '#2563eb' ) ), 'size' );
			$this->assertNotSame( $baseline['sizes'], $sizes, "$name produces the boilerplate's sizes: a scale in the seed should change them." );
		}
	}

	/**
	 * A designed site's seed, as an agent writes it for a letterpress studio.
	 *
	 * @return array<mixed>
	 */
	private static function designed(): array {
		$seed            = self::seed( 'editorial', '#1f4d36' );
		$seed['concept'] = [
			'idea'  => 'A printer\'s specimen sheet.',
			'moves' => [
				[ 'what' => 'Crop marks at the four corners', 'where' => 'home#open', 'block' => 'specimen-opening' ],
				[ 'what' => 'A debossed wordmark', 'where' => 'header', 'block' => 'masthead' ],
				[ 'what' => 'Paper stocks shown as swatches', 'where' => 'paper', 'block' => 'paper-swatches' ],
			],
		];
		$seed['header']  = [ 'block' => 'masthead', 'action' => true ];
		$seed['footer']  = [ 'block' => 'colophon' ];
		$seed['reuse']   = [ 'faq' => 'Plain questions; the disclosure is exactly right.' ];
		$seed['home']    = [
			'entries' => [
				[ 'id' => 'open', 'block' => 'specimen-opening', 'job' => 'Shows a couple that every sheet is printed by hand.' ],
				[ 'id' => 'work', 'block' => 'editions-index', 'job' => 'Lets a visitor find their kind of commission.' ],
				[ 'id' => 'questions', 'block' => 'faq', 'job' => 'Answers what people ask before ordering.' ],
			],
		];
		$seed['pages']   = [
			[ 'slug' => 'paper', 'title' => 'Paper', 'purpose' => 'The stocks.' ],
			[ 'slug' => 'editions', 'title' => 'Editions', 'purpose' => 'The work.', 'shares' => 'The index is what this page is for.' ],
			[ 'slug' => 'order', 'title' => 'Order', 'purpose' => 'How to begin.', 'plain' => 'What to send and one link.' ],
		];
		return $seed;
	}

	/**
	 * The files of a theme that matches designed().
	 *
	 * @return array{blocks: list<string>, home: list<array{block: string, layout: string, top: string}>, header: list<string>, footer: list<string>, pages: array<string, list<string>>, header_source: string, jobs: array<string, string>}
	 */
	private static function site(): array {
		return [
			'blocks'        => [ 'masthead', 'colophon', 'specimen-opening', 'editions-index', 'paper-swatches', 'faq', 'brand', 'list-intro' ],
			'home'          => [
				[ 'block' => 'specimen-opening', 'layout' => '', 'top' => 'specimen-opening' ],
				[ 'block' => 'editions-index', 'layout' => '', 'top' => 'editions-index' ],
				[ 'block' => 'faq', 'layout' => '', 'top' => 'faq' ],
			],
			'header'        => [ 'masthead' ],
			'footer'        => [ 'colophon' ],
			'pages'         => [
				'home'     => [ 'specimen-opening', 'editions-index', 'faq' ],
				'paper'    => [ 'paper-swatches' ],
				'editions' => [ 'editions-index' ],
				'order'    => [],
				'blog'     => [],
			],
			'header_source' => '<a data-header-action href="/order/">Start</a>',
			'jobs'          => array_map( static fn ( $entry ): string => Design\str( (array) $entry, 'job' ), self::read( 'scripts/design/reference.json' ) ),
		];
	}

	public function test_a_designed_seed_and_its_theme_pass(): void {
		$this->assertSame( [], Design\problems( self::designed(), self::directions(), self::read( 'scripts/design/fonts.json' ) ) );
		$this->assertSame( [], Design\site_problems( self::designed(), self::site() ) );
	}

	public function test_a_move_names_a_visible_thing_a_place_and_a_block(): void {
		$seed                        = self::designed();
		$seed['concept']['moves'][0] = 'Warm, inviting sections';
		$seed['concept']['moves'][1] = [ 'what' => 'A friendly opening', 'block' => 'masthead' ];
		$seed['concept']['moves'][2] = [ 'what' => 'Swatches', 'where' => 'somewhere nice', 'block' => 'paper-swatches' ];
		$problems                    = implode( "\n", Design\concept_problems( $seed ) );

		$this->assertStringContainsString( 'concept.moves[0] ("Warm, inviting sections") lacks what, where, block', $problems );
		$this->assertStringContainsString( 'concept.moves[1] ("A friendly opening") lacks where', $problems );
		$this->assertStringContainsString( 'concept.moves[2] ("Swatches") is at "somewhere nice"', $problems );

		$seed['concept']['moves'] = array_slice( self::designed()['concept']['moves'], 0, 2 );
		$this->assertStringContainsString( 'concept.moves has 2 move(s)', implode( "\n", Design\concept_problems( $seed ) ) );

		$seed                        = self::designed();
		$seed['concept']['moves'][0] = [ 'what' => 'Crop marks', 'where' => 'home#nowhere', 'block' => 'specimen-opening' ];
		$this->assertStringContainsString( 'no section with that id', implode( "\n", Design\concept_problems( $seed ) ) );
	}

	public function test_the_header_is_always_the_sites_own_and_reuse_needs_a_reason(): void {
		$seed                    = self::designed();
		$seed['header']['block'] = 'site-header';
		$seed['reuse']           = [ 'faq' => '', 'site-header' => 'It is fine.', 'brand' => 'No.' ];
		$problems                = implode( "\n", Design\concept_problems( $seed ) );

		$this->assertStringContainsString( 'A site\'s header is always its own', $problems );
		$this->assertStringContainsString( 'reuse.faq needs its reason', $problems );
		$this->assertStringContainsString( 'reuse.site-header: only', $problems );
		$this->assertStringContainsString( 'reuse.brand: only', $problems );

		$seed          = self::designed();
		$seed['reuse'] = [];
		$this->assertStringContainsString( 'blockstudio/faq/ is the boilerplate\'s block, used unchanged, with no reason', implode( "\n", Design\site_problems( $seed, self::site() ) ) );
	}

	public function test_sections_are_counted_by_their_top_level_block(): void {
		$seed = self::designed();
		$site = self::site();

		// The opening is a reference block.
		$site['blocks'][] = 'hero';
		$seed['reuse']   += [ 'hero' => 'Reason.' ];
		$site['home'][0]  = [ 'block' => 'hero', 'layout' => 'stack', 'top' => 'hero' ];
		$problems         = implode( "\n", Design\site_problems( $seed, $site ) );
		$this->assertStringContainsString( 'the home page opens with "hero"', $problems );
		$this->assertStringContainsString( '2 of 3 home sections are not this site\'s own', $problems );

		// A site block wrapped in the boilerplate's band is the band's section.
		$site             = self::site();
		$site['home'][1]  = [ 'block' => 'editions-index', 'layout' => '', 'top' => 'section' ];
		$this->assertStringContainsString( '2 of 3 home sections are not this site\'s own (editions-index inside the boilerplate\'s section, faq)', implode( "\n", Design\site_problems( $seed, $site ) ) );

		// One reference section in three is within the third.
		$this->assertSame( [], Design\site_problems( self::designed(), self::site() ) );
	}

	public function test_a_job_is_not_a_reference_blocks_job(): void {
		$seed                               = self::designed();
		$seed['home']['entries'][1]['job'] = 'A numbered process';
		$this->assertStringContainsString( 'home.entries[1] (editions-index) has the job of the boilerplate\'s steps, word for word', implode( "\n", Design\site_problems( $seed, self::site() ) ) );
	}

	public function test_a_move_is_where_it_says(): void {
		$site                   = self::site();
		$site['pages']['paper'] = [];
		$site['header']         = [];
		$seed                   = self::designed();
		$seed['pages'][0]      += [ 'plain' => 'Short.' ];
		$problems               = implode( "\n", Design\site_problems( $seed, $site ) );

		$this->assertStringContainsString( 'concept.moves[2] ("Paper stocks shown as swatches") is on the paper page, carried by "paper-swatches", but pages/paper does not place that block', $problems );
		$this->assertStringContainsString( 'parts/header does not place header.block ("masthead")', $problems );

		$seed                                 = self::designed();
		$seed['concept']['moves'][0]['block'] = 'editions-index';
		$this->assertStringContainsString( 'is at home#open, carried by "editions-index", but that section\'s block is "specimen-opening"', implode( "\n", Design\site_problems( $seed, self::site() ) ) );
	}

	public function test_a_page_has_a_section_of_the_sites_or_says_why_not(): void {
		$seed = self::designed();
		unset( $seed['pages'][2]['plain'], $seed['pages'][1]['shares'] );
		$site                   = self::site();
		$site['pages']['about'] = [ 'faq' ];
		$problems               = implode( "\n", Design\site_problems( $seed, $site ) );

		$this->assertStringContainsString( 'pages/order has no section from a block of this site\'s', $problems );
		$this->assertStringContainsString( 'pages/about has no section from a block of this site\'s', $problems, 'A reference block is not a section of the site\'s.' );
		$this->assertStringContainsString( 'pages/editions places editions-index, also on the home page', $problems );
		$this->assertStringNotContainsString( 'pages/blog', $problems );
	}

	public function test_the_header_action_carries_its_attribute(): void {
		$site                  = self::site();
		$site['header_source'] = '<a href="/order/">Start</a>';
		$this->assertStringContainsString( 'data-header-action', implode( "\n", Design\site_problems( self::designed(), $site ) ) );
	}

	public function test_sections_report_the_top_level_block_and_placed_finds_every_block(): void {
		$source = '<bs:starter-opening /><bs:starter-section tone="base"><bs:starter-ticket /></bs:starter-section><bs:starter-ticket><bs:starter-cta /></bs:starter-ticket>';
		$this->assertSame(
			[ 'opening', 'section', 'ticket' ],
			array_column( Design\sections( $source, 'starter' ), 'top' )
		);
		$this->assertSame( [ 'opening', 'ticket', 'ticket' ], array_column( Design\sections( $source, 'starter' ), 'block' ) );
		$this->assertSame( [ 'opening', 'section', 'ticket', 'cta' ], Design\placed( $source, 'starter' ) );
	}

	public function test_every_font_in_the_library_has_its_files_and_licence(): void {
		foreach ( self::read( 'scripts/design/fonts.json' ) as $slug => $font ) {
			$dir = STARTER_PATH . "/scripts/design/fonts/$slug";
			$this->assertFileExists( "$dir/OFL.txt", (string) $slug );
			$this->assertStringContainsString( 'SIL Open Font License', (string) file_get_contents( "$dir/OFL.txt" ), (string) $slug );
			$this->assertFileExists( "$dir/$slug-latin-variable-normal.woff2", (string) $slug );
			if ( ! empty( $font['italic'] ) ) {
				$this->assertFileExists( "$dir/$slug-latin-variable-italic.woff2", (string) $slug );
			}
			$this->assertContains( $font['kind'], [ 'sans', 'serif', 'display', 'mono' ], (string) $slug );
		}
	}

	public function test_directions_cover_every_scheme_and_arcs_are_not_all_funnels(): void {
		$schemes = array_map( static fn ( array $d ): string => Design\str( $d, 'defaults.palette.scheme' ), self::directions() );
		$this->assertSame( [], array_diff( Design\CHOICES['scheme'], $schemes ) );

		$last = array_map( static fn ( array $arc ): string => Design\str( (array) end( $arc['entries'] ), 'id' ), self::read( 'scripts/design/arcs.json' ) );
		$this->assertGreaterThan( 1, count( array_unique( $last ) ), 'not every home page ends on the ask' );
	}

	public function test_arcs_give_jobs_and_no_blocks(): void {
		foreach ( self::read( 'scripts/design/arcs.json' ) as $name => $arc ) {
			foreach ( (array) Design\get( (array) $arc, 'entries' ) as $entry ) {
				$this->assertSame( [ 'id', 'job' ], array_keys( (array) $entry ), (string) $name );
			}
		}
	}

	public function test_new_project_moves_the_reference_blocks_and_their_components(): void {
		$script = (string) file_get_contents( STARTER_PATH . '/scripts/new-project.php' );
		$this->assertSame( 1, preg_match( '/\$reference = \[ ([^\]]+) \];/', $script, $m ) );
		$moved = array_map( static fn ( string $name ): string => trim( $name, " '" ), explode( ',', $m[1] ) );
		$want  = array_values( array_unique( array_merge( Design\REFERENCE, ...array_values( Design\NEEDS ) ) ) );
		sort( $moved );
		sort( $want );
		$this->assertSame( $want, $moved );
		foreach ( Design\REFERENCE as $block ) {
			$this->assertArrayHasKey( $block, self::read( 'scripts/design/reference.json' ), $block );
		}
	}

	public function test_a_sketch_stylesheet_carries_the_proposals_tokens(): void {
		$seed  = self::designed();
		$theme = Design\apply( self::read( 'theme.json' ), Design\tokens( $seed, self::read( 'scripts/design/fonts.json' ) ) );
		$css   = Design\sketch_css( $theme, '../../scripts/design/fonts' );

		$this->assertStringContainsString( '--wp--preset--color--primary: #1f4d36;', $css );
		$this->assertStringContainsString( '--wp--preset--font-family--display: "Newsreader"', $css );
		$this->assertStringContainsString( 'url("../../scripts/design/fonts/newsreader/newsreader-latin-variable-normal.woff2")', $css );
		$this->assertStringContainsString( '--wp--preset--spacing--', $css );
		$this->assertStringContainsString( '.dark {', $css );
	}

	public function test_a_sketch_shows_fluid_sizes_as_the_site_will(): void {
		$theme = Design\apply( self::read( 'theme.json' ), Design\tokens( self::designed(), self::read( 'scripts/design/fonts.json' ) ) );
		$css   = Design\sketch_css( $theme, '../../scripts/design/fonts' );

		foreach ( (array) Design\get( $theme, 'settings.typography.fontSizes' ) as $size ) {
			$name = '--wp--preset--font-size--' . \Starter\Tokens\kebab( (string) $size['slug'] );
			if ( is_array( $size['fluid'] ?? null ) && $size['fluid']['min'] !== $size['fluid']['max'] ) {
				$this->assertStringContainsString( "$name: clamp({$size['fluid']['min']}, calc({$size['fluid']['min']} + (100vw - 20rem) * ", $css, (string) $size['slug'] );
				$this->assertMatchesRegularExpression( '/' . preg_quote( $name, '/' ) . ': clamp\([^;]+, ' . preg_quote( (string) $size['fluid']['max'], '/' ) . '\);/', $css );
			} else {
				$this->assertStringContainsString( "$name: {$size['size']};", $css, (string) $size['slug'] );
			}
		}
	}

	/**
	 * A reference block's template, wherever this project keeps it.
	 */
	private static function reference_block( string $name ): string {
		foreach ( [ 'blockstudio', 'reference/blockstudio' ] as $dir ) {
			if ( is_file( STARTER_PATH . "/$dir/$name/index.php" ) ) {
				return (string) file_get_contents( STARTER_PATH . "/$dir/$name/index.php" );
			}
		}
		self::fail( "No reference block $name." );
	}

	public function test_a_reference_block_copied_and_renamed_is_a_copy(): void {
		// Calibration case 1: cards with a new name, new variable names and
		// one spacing class changed.
		$cards = self::reference_block( 'cards' );
		$copy  = str_replace( [ '-cards', '_cards', 'gap-m' ], [ '-offers', '_offers', 'gap-l' ], $cards );
		$this->assertNotSame( $cards, $copy );

		$like = Design\likeness( Design\markup_shape( $copy ), Design\markup_shape( $cards ) );
		$this->assertGreaterThanOrEqual( Design\COPY_STRUCTURE, $like['structure'] );
		$this->assertGreaterThanOrEqual( Design\COPY_CLASSES, $like['classes'] );
		$this->assertSame( 'cards', Design\copy_of( $copy, [ 'media' => self::reference_block( 'media' ), 'cards' => $cards ] ) );
	}

	public function test_two_blocks_made_by_the_same_methods_are_not_copies(): void {
		// Calibration case 2: the two closest reference blocks. Both are a
		// heading over a grid of items; neither is a copy of the other.
		$cards    = self::reference_block( 'cards' );
		$features = self::reference_block( 'features' );
		$like     = Design\likeness( Design\markup_shape( $cards ), Design\markup_shape( $features ) );

		$this->assertGreaterThan( 0.7, $like['structure'] );
		$this->assertLessThan( Design\COPY_STRUCTURE, $like['structure'] );
		$this->assertLessThan( Design\COPY_CLASSES, $like['classes'] );
		$this->assertSame( '', Design\copy_of( $cards, [ 'features' => $features, 'media' => self::reference_block( 'media' ) ] ) );
	}

	public function test_markup_shape_reads_elements_and_class_literals_not_php(): void {
		$shape = Design\markup_shape( "<?php\n\$x = '<b>';\n?>\n<div useBlockProps class=\"a b\">\n\t<p class=\"<?php echo \$on ? 'c d' : 'e'; ?>\"><?php echo esc_html( \$x ); ?></p>\n</div>\n" );

		$this->assertSame( [ 'div', 'p' ], $shape['tags'] );
		$this->assertSame( [ 'a', 'b', 'c', 'd', 'e' ], $shape['classes'] );
	}
}
