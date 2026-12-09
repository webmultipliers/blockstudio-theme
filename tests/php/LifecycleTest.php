<?php
/**
 * The theme as a tool that makes another repository: the commands run for
 * real, on a throwaway copy, in the order an author runs them. Each
 * assertion names the step, so a failure says where the workflow broke.
 *
 * Every test starts from the boilerplate as it is in its own repository,
 * so a project made from it (design.json status anything but
 * "boilerplate") skips them: its seed and pages are judged by
 * scripts/check.php instead.
 *
 * @package blockstudio-theme
 */

namespace Starter\Tests;

use PHPUnit\Framework\TestCase;

final class LifecycleTest extends TestCase {

	/** @var list<string> */
	private array $copies = [];

	protected function setUp(): void {
		if ( 'boilerplate' !== ( self::json( STARTER_PATH . '/design.json' )['status'] ?? null ) ) {
			$this->markTestSkipped( 'The lifecycle starts from the boilerplate itself; this theme is a project made from it.' );
		}
	}

	protected function tearDown(): void {
		foreach ( $this->copies as $copy ) {
			self::remove( $copy );
		}
	}

	/** A copy of the theme's tracked working files in a temporary folder. */
	private function copy(): string {
		$to = sys_get_temp_dir() . '/theme-lifecycle-' . bin2hex( random_bytes( 6 ) );
		self::mirror( STARTER_PATH, $to );
		$this->copies[] = $to;
		return $to;
	}

	private static function mirror( string $from, string $to ): void {
		mkdir( $to, 0777, true );
		foreach ( scandir( $from ) ?: [] as $name ) {
			if ( in_array( $name, [ '.', '..', '.git', 'vendor', 'node_modules', 'test-results', '.phpunit.cache' ], true ) ) {
				continue;
			}
			if ( is_dir( "$from/$name" ) && ! is_link( "$from/$name" ) ) {
				self::mirror( "$from/$name", "$to/$name" );
			} elseif ( is_file( "$from/$name" ) ) {
				copy( "$from/$name", "$to/$name" );
			}
		}
	}

	private static function remove( string $dir ): void {
		foreach ( scandir( $dir ) ?: [] as $name ) {
			if ( '.' === $name || '..' === $name ) {
				continue;
			}
			is_dir( "$dir/$name" ) && ! is_link( "$dir/$name" ) ? self::remove( "$dir/$name" ) : unlink( "$dir/$name" );
		}
		rmdir( $dir );
	}

	/**
	 * Run one of the theme's command-line tools in a copy.
	 *
	 * @return array{int, string}
	 */
	private static function tool( string $dir, string $command ): array {
		// DESIGN_OFFLINE: the design tool asks GitHub for the latest release
		// otherwise, and a test must not depend on the network.
		$process = proc_open( 'php ' . $command, [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes, $dir, [ 'DESIGN_OFFLINE' => '1' ] + getenv() );
		self::assertIsResource( $process );
		$out  = stream_get_contents( $pipes[1] ) . stream_get_contents( $pipes[2] );
		$code = proc_close( $process );
		return [ $code, $out ];
	}

	/** The boilerplate's version, as functions.php defines it. */
	private static function version(): string {
		return preg_match( "/_VERSION',\s*'([^']+)'/", (string) file_get_contents( STARTER_PATH . '/functions.php' ), $m ) ? $m[1] : '';
	}

	/**
	 * @return array<mixed>
	 */
	private static function json( string $file ): array {
		return (array) json_decode( (string) file_get_contents( $file ), true );
	}

	public function test_a_new_project_is_designed_edited_and_applied_again_without_losing_work(): void {
		$dir = $this->copy();

		[ $code, $out ] = self::tool( $dir, 'scripts/new-project.php --name="Sample Studio" --slug=sample-studio-theme --ns=sample' );
		$this->assertSame( 0, $code, "new-project: $out" );
		$this->assertDirectoryExists( "$dir/reference/blockstudio/hero", 'new-project: the reference blocks move out of the running theme' );
		$this->assertDirectoryDoesNotExist( "$dir/blockstudio/hero", 'new-project: no reference block stays active' );
		$this->assertSame( hash( 'sha256', (string) file_get_contents( "$dir/pages/home/index.php" ) ), self::json( "$dir/design.json" )['scaffold']['home'] ?? '', 'new-project: design.json names the home page it left' );
		$this->assertSame( [ 'repo' => 'webmultipliers/blockstudio-theme', 'version' => self::version() ], self::json( "$dir/design.json" )['origin'] ?? null, 'new-project: design.json names the release it started from' );

		$answers = [
			'site'      => [
				'name'    => 'Sample Studio',
				'business' => 'A made-up studio for this test.',
				'action'  => [ 'label' => 'Get in touch', 'url' => '/about/' ],
				'contact' => [ 'method' => 'email', 'value' => 'hello@sample.example' ],
			],
			'concept'   => [
				'idea'  => 'A sample card.',
				'moves' => [
					[ 'what' => 'A card for a header', 'where' => 'header', 'block' => 'card-top' ],
					[ 'what' => 'A card for an opening', 'where' => 'home#open', 'block' => 'card-opening' ],
					[ 'what' => 'A list of cards', 'where' => 'home#work', 'block' => 'card-list' ],
				],
			],
			// The design's values, in theme.json's shape: this proposal's own
			// colours, light only, and square corners.
			'tokens'    => [
				'settings' => [
					'color'  => [
						'palette' => array_map(
							static fn ( string $slug, string $color ): array => [ 'slug' => $slug, 'name' => $slug, 'color' => $color ],
							[ 'base', 'surface', 'contrast', 'muted', 'line', 'primary', 'on-primary', 'accent', 'on-accent' ],
							[ '#f4efe6', '#e9e2d4', '#1c1a17', '#55504a', '#cfc6b4', '#1f4d36', '#f4efe6', '#8a3b12', '#f4efe6' ]
						),
					],
					'custom' => [
						'dark'   => null,
						'scheme' => 'light',
						'radius' => [ 'sm' => '0', 'md' => '0', 'lg' => '0', 'full' => '0' ],
					],
				],
			],
			'header'    => [ 'block' => 'card-top', 'action' => true ],
			'footer'    => [ 'block' => 'card-foot' ],
			'reuse'     => [ 'faq' => 'Plain questions; the disclosure fits as it is.' ],
			'home'      => [
				'entries' => [
					[ 'id' => 'open', 'block' => 'card-opening', 'job' => 'Says what the studio makes.' ],
					[ 'id' => 'work', 'block' => 'card-list', 'job' => 'Shows the kinds of work.' ],
					[ 'id' => 'questions', 'block' => 'faq', 'job' => 'Answers what people ask first.' ],
				],
			],
			'pages'     => [
				[ 'slug' => 'about', 'title' => 'About', 'purpose' => 'Who runs the studio', 'plain' => 'A few paragraphs.' ],
			],
		];
		// A proposal whose colours fail contrast, or that names none, is refused whole.
		$before = (string) file_get_contents( "$dir/theme.json" );
		$weak   = $answers;
		$weak['tokens']['settings']['color']['palette'][3]['color'] = '#d8d0c0';
		file_put_contents( "$dir/weak.json", (string) json_encode( $weak ) );
		[ $code, $out ] = self::tool( $dir, 'scripts/design.php --answers=weak.json --apply' );
		$this->assertSame( 1, $code, "weak proposal: $out" );
		$this->assertStringContainsString( 'muted on base is', $out );
		file_put_contents( "$dir/none.json", (string) json_encode( array_diff_key( $answers, [ 'tokens' => 1 ] ) ) );
		[ $code, $out ] = self::tool( $dir, 'scripts/design.php --answers=none.json --apply' );
		$this->assertSame( 1, $code, "no tokens: $out" );
		$this->assertStringContainsString( 'has no `tokens`', $out );
		$this->assertSame( $before, (string) file_get_contents( "$dir/theme.json" ), 'a refused proposal writes nothing' );
		$this->assertSame( 'new', self::json( "$dir/design.json" )['status'] );

		file_put_contents( "$dir/answers.json", (string) json_encode( $answers ) );

		// A studio is drawn outside the theme; the owner's pick is kept with the project.
		$studio = sys_get_temp_dir() . '/studio-test-' . bin2hex( random_bytes( 4 ) );
		file_put_contents( "$dir/brief.md", "# Sample Studio\n\nA sample brief.\n" );
		[ $code, $out ] = self::tool( $dir, 'scripts/design.php --roll --brief=brief.md --seed=7 --studio=docs/design/studio' );
		$this->assertSame( 1, $code, 'roll: a studio inside the theme is refused' );
		$this->assertStringContainsString( 'inside the theme', $out );
		self::remove( "$dir/docs/design/studio" );
		[ $code, $out ] = self::tool( $dir, "scripts/design.php --roll --brief=brief.md --seed=7 --studio=$studio" );
		$this->assertSame( 0, $code, "roll: $out" );
		$this->assertSame( [ 'PROMPT.md', 'brief.md', 'roll.json', 'site.md' ], array_values( array_diff( (array) scandir( "$studio/t3" ), [ '.', '..' ] ) ), 'roll: a designer is handed four files and no more' );

		// References: the owner's file with a rights basis is handed to every
		// designer and the critic; one without is refused; a page's address
		// is refused before anything is fetched.
		copy( "$dir/screenshot.png", "$studio/owner/bench.png" );
		copy( "$dir/screenshot.png", "$studio/owner/street.png" );
		file_put_contents( "$studio/owner/owner.json", (string) json_encode( [ [ 'file' => 'bench.png', 'what' => 'The bench', 'basis' => 'owner' ], [ 'file' => 'street.png', 'what' => 'The street', 'photographer' => 'A friend' ] ] ) );
		file_put_contents( "$studio/refs.json", (string) json_encode( [ [ 'id' => 'r1', 'url' => 'https://example.com/' ] ] ) );
		[ $code, $out ] = self::tool( $dir, "scripts/design.php --refs --studio=$studio" );
		$this->assertSame( 0, $code, "refs: $out" );
		$this->assertStringContainsString( 'refused own-002: has no rights basis', $out );
		$this->assertStringContainsString( 'refused r1: gives a url', $out );
		$this->assertFileExists( "$studio/t2/refs/bench.png" );
		$this->assertFileExists( "$studio/critic/refs/bench.png" );
		$this->assertFileDoesNotExist( "$studio/t2/refs/street.png" );
		$this->assertSame( [ 'own-001' ], array_column( self::json( "$studio/lineage.json" )['entries'], 'id' ) );

		$this->assertFileDoesNotExist( "$studio/control/roll.json" );
		$run = self::json( "$studio/studio.json" );
		$this->assertSame( [ 7, 'prompt-only', 5 ], [ $run['seed'], $run['isolation'], count( $run['candidates'] ) ] );
		$this->assertSame( self::json( "$studio/t3/roll.json" ), $run['candidates'][2]['roll'] );
		[ $code, $out ] = self::tool( $dir, "scripts/design.php --pick=control --studio=$studio" );
		$this->assertSame( 1, $code, 'pick: the control cannot be picked' );
		[ $code, $out ] = self::tool( $dir, "scripts/design.php --pick=t3 --studio=$studio" );
		$this->assertSame( 0, $code, "pick: $out" );
		$this->assertSame( 't3', self::json( "$dir/docs/design/studio.json" )['picked'] );
		$this->assertSame( 'owner', self::json( "$dir/docs/design/lineage.json" )['entries'][0]['kind'], 'pick: where the inputs came from is kept with the project' );
		self::remove( $studio );

		[ $code, $out ] = self::tool( $dir, 'scripts/design.php --answers=answers.json --sketch=a' );
		$this->assertSame( 0, $code, "sketch: $out" );
		$this->assertStringContainsString( '--wp--preset--color--base: #f4efe6;', (string) file_get_contents( "$dir/docs/design/a.css" ) );
		$this->assertSame( $before, (string) file_get_contents( "$dir/theme.json" ), 'a sketch changes nothing' );

		[ $code, $out ] = self::tool( $dir, 'scripts/design.php --answers=answers.json --apply' );
		$this->assertSame( 0, $code, "first apply: $out" );
		$theme = self::json( "$dir/theme.json" );
		$this->assertSame( '#f4efe6', $theme['settings']['color']['palette'][0]['color'], 'first apply: the proposal\'s tokens are in theme.json' );
		$this->assertArrayNotHasKey( 'dark', $theme['settings']['custom'] );
		$this->assertSame( '0', $theme['settings']['custom']['radius']['md'] );
		$this->assertArrayNotHasKey( 'tokens', self::json( "$dir/design.json" ), 'first apply: the seed holds no colours, fonts or sizes' );
		[ $code, $out ] = self::tool( $dir, 'scripts/check.php' );
		$this->assertStringNotContainsString( 'tailwind.css', $out, 'first apply: tailwind.css follows theme.json' );
		$this->assertStringNotContainsString( 'theme.json', $out );
		$home = (string) file_get_contents( "$dir/pages/home/index.php" );
		$this->assertStringContainsString( '<bs:sample-card-opening', $home, 'first apply: a fresh project\'s home page is scaffolded from the seed' );
		$this->assertStringNotContainsString( 'sample-hero', $home, 'first apply: no reference-only block is placed' );
		$this->assertDirectoryExists( "$dir/blockstudio/faq", 'first apply: a reused block comes back' );
		$this->assertDirectoryDoesNotExist( "$dir/blockstudio/hero", 'first apply: a block that is not reused stays in reference/' );
		$this->assertFileExists( "$dir/blockstudio/card-list/index.php", 'first apply: a stub for each block the seed names' );
		$this->assertStringContainsString( '<bs:sample-page-title', (string) file_get_contents( "$dir/pages/about/index.php" ), 'first apply: inner pages stand in the page frame' );
		$this->assertArrayNotHasKey( 'scaffold', self::json( "$dir/design.json" ), 'first apply: leave to replace the home page is used once' );
		$this->assertSame( self::version(), self::json( "$dir/design.json" )['origin']['version'] ?? null, 'first apply: the seed keeps the release it started from' );
		$this->assertSame( [ 'seed' => 7, 'candidate' => 't3' ], self::json( "$dir/design.json" )['roll'] ?? null, 'first apply: the seed keeps the roll the picked design came from' );
		$this->assertSame( [ 'site_title' => 'Sample Studio' ], self::json( "$dir/scripts/deploy.json" ), 'first apply: the deploy gets the site title in a file the zip carries' );
		$this->assertSame( [ 'contact' => [ 'method' => 'email', 'value' => 'hello@sample.example' ] ], self::json( "$dir/site.json" ), 'first apply: the blocks get the contact in a file the zip carries' );

		$authored = "<bs:sample-card-opening />\n<bs:sample-card-list />\n<bs:sample-faq heading=\"What people ask\" />\n";
		file_put_contents( "$dir/pages/home/index.php", $authored );
		[ $code, $out ] = self::tool( $dir, 'scripts/design.php --apply' );
		$this->assertSame( 0, $code, "second apply: $out" );
		$this->assertSame( $authored, (string) file_get_contents( "$dir/pages/home/index.php" ), 'second apply: an edited home page is kept byte for byte' );
	}

	public function test_a_new_projects_home_page_edited_before_the_design_is_kept(): void {
		$dir = $this->copy();
		self::tool( $dir, 'scripts/new-project.php --name="Sample Studio" --slug=sample-studio-theme --ns=sample' );
		$seed                      = self::json( "$dir/design.json" );
		$edited                    = file_get_contents( "$dir/pages/home/index.php" ) . "<p>Written before the design step.</p>\n";
		file_put_contents( "$dir/pages/home/index.php", $edited );
		$seed['status']            = 'adopted';
		$seed['home']['entries']   = [ [ 'block' => 'hero', 'job' => 'Opens.' ] ];
		file_put_contents( "$dir/design.json", (string) json_encode( $seed ) );

		[ $code, $out ] = self::tool( $dir, 'scripts/design.php --apply' );
		$this->assertSame( 0, $code, "apply: $out" );
		$this->assertSame( $edited, (string) file_get_contents( "$dir/pages/home/index.php" ), 'apply: a home page that is no longer the file the project started with is kept' );
	}

	public function test_an_adopted_themes_home_page_is_never_scaffolded_over(): void {
		$dir  = $this->copy();
		$home = str_replace( 'heading="', 'heading="Authored: ', (string) file_get_contents( "$dir/pages/home/index.php" ) );
		file_put_contents( "$dir/pages/home/index.php", $home );
		unlink( "$dir/design.json" );

		[ $code, $out ] = self::tool( $dir, 'scripts/design.php --adopt' );
		$this->assertSame( 0, $code, "adopt: $out" );
		$seed                      = self::json( "$dir/design.json" );
		$seed['direction']['name'] = 'quiet';
		foreach ( $seed['home']['entries'] as $i => $entry ) {
			$seed['home']['entries'][ $i ]['job'] = 'A job for section ' . $i . '.';
		}
		file_put_contents( "$dir/design.json", (string) json_encode( $seed ) );

		[ $code, $out ] = self::tool( $dir, 'scripts/design.php --apply' );
		$this->assertSame( 0, $code, "apply: $out" );
		$this->assertStringContainsString( 'Removed from design.json: direction', $out, 'apply: a seed from an earlier version loses the keys the seed no longer holds' );
		$this->assertArrayNotHasKey( 'direction', self::json( "$dir/design.json" ) );
		$this->assertSame( (string) file_get_contents( STARTER_PATH . '/theme.json' ), (string) file_get_contents( "$dir/theme.json" ), 'apply: an adopted theme keeps its tokens byte for byte' );
		$this->assertSame( $home, (string) file_get_contents( "$dir/pages/home/index.php" ), 'apply: an adopted theme keeps the home page its author wrote, same sections as the boilerplate or not' );
		$this->assertFileDoesNotExist( "$dir/scripts/deploy.json", 'apply: an adopted theme keeps the title it has' );
	}
}
