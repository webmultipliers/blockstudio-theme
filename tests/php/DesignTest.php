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

	public function test_explicit_roles_win_and_are_not_reported_as_moved(): void {
		$seed = self::read( 'design.json' );

		$palette = Design\palette( $seed );

		$this->assertSame( $seed['palette']['roles']['accent'], $palette['light']['accent'] );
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
				static fn ( string $problem ): bool => ! str_starts_with( $problem, 'home.entries' )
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
}
