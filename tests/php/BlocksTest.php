<?php
/**
 * Tests for inc/blocks.php: how block templates read their fields.
 *
 * The cases that matter are the ones markup can produce and the editor
 * cannot: a repeater row written in a page or pattern without one of its
 * fields, a value of the wrong type, an option that no longer exists.
 *
 * @package blockstudio-theme
 */

namespace Starter\Tests;

use PHPUnit\Framework\TestCase;
use Starter\Blocks;

final class BlocksTest extends TestCase {

	public function test_text_trims_and_tolerates_missing_or_wrong_values(): void {
		$this->assertSame( 'Hello', Blocks\text( [ 'title' => '  Hello ' ], 'title' ) );
		$this->assertSame( '', Blocks\text( [], 'title' ) );
		$this->assertSame( '', Blocks\text( [ 'title' => null ], 'title' ) );
		$this->assertSame( '', Blocks\text( [ 'title' => [ 'x' ] ], 'title' ) );
		$this->assertSame( '2', Blocks\text( [ 'lit' => 2 ], 'lit' ), 'A number written in a page arrives as an int.' );
		$this->assertSame( '1.5', Blocks\text( [ 'ratio' => 1.5 ], 'ratio' ) );
		$this->assertSame( '', Blocks\text( [ 'on' => true ], 'on' ), 'A boolean is not text.' );
	}

	public function test_rows_keeps_rows_with_the_required_field_only(): void {
		$fields = [
			'items' => [
				[ 'title' => 'One', 'text' => 'a' ],
				[ 'text' => 'no title' ],
				[ 'title' => '   ' ],
				'not a row',
				[ 'title' => 'Two' ],
			],
		];

		$this->assertSame( [ [ 'title' => 'One', 'text' => 'a' ], [ 'title' => 'Two' ] ], Blocks\rows( $fields, 'items', 'title' ) );
		$this->assertSame( [], Blocks\rows( [], 'items', 'title' ) );
		$this->assertSame( [], Blocks\rows( [ 'items' => 'nope' ], 'items', 'title' ) );
	}

	public function test_rows_without_a_required_field_keeps_every_array_row(): void {
		$fields = [ 'items' => [ [ 'image' => 12 ], 'not a row', [] ] ];

		$this->assertSame( [ [ 'image' => 12 ], [] ], Blocks\rows( $fields, 'items' ) );
	}

	public function test_band_falls_back_to_each_fields_default(): void {
		$this->assertSame( [ 'tone' => 'base', 'width' => 'wide', 'space' => 'xl' ], Blocks\band( [] ) );
		$this->assertSame(
			[ 'tone' => 'primary', 'width' => 'content', 'space' => 'xl' ],
			Blocks\band( [ 'tone' => 'primary', 'width' => 'content', 'space' => 'removed-option' ] )
		);
	}

	public function test_band_defaults_match_the_field_group(): void {
		$group    = json_decode( (string) file_get_contents( \STARTER_PATH . '/blockstudio/fields/band/field.json' ), true );
		$defaults = [];
		$options  = [];
		foreach ( $group['attributes'] ?? [] as $field ) {
			$defaults[ $field['id'] ] = $field['default'];
			$options[ $field['id'] ]  = array_column( $field['options'], 'value' );
		}

		$this->assertSame( $defaults, Blocks\band( [] ) );
		foreach ( Blocks\BAND as $field => $values ) {
			$this->assertEqualsCanonicalizing( $options[ $field ], $values, "BAND['$field'] and field.json offer different options." );
		}
	}

	public function test_link_value_needs_a_url_and_labels_with_it_when_untitled(): void {
		$this->assertNull( Blocks\link_value( [], 'link' ) );
		$this->assertNull( Blocks\link_value( [ 'link' => [ 'url' => '  ' ] ], 'link' ) );
		$this->assertNull( Blocks\link_value( [ 'link' => 'https://example.test' ], 'link' ) );
		$this->assertSame(
			[ 'url' => 'https://example.test', 'label' => 'https://example.test', 'blank' => false ],
			Blocks\link_value( [ 'link' => [ 'url' => 'https://example.test', 'title' => ' ' ] ], 'link' )
		);
		$this->assertSame(
			[ 'url' => '/visit', 'label' => 'Visit', 'blank' => true ],
			Blocks\link_value( [ 'link' => [ 'url' => '/visit', 'title' => 'Visit', 'opensInNewTab' => true ] ], 'link' )
		);
	}

	public function test_attachment_id_reads_every_shape_the_field_hands_over(): void {
		$this->assertSame( 12, Blocks\attachment_id( [ 'image' => 12 ], 'image' ) );
		$this->assertSame( 12, Blocks\attachment_id( [ 'image' => '12' ], 'image' ) );
		$this->assertSame( 12, Blocks\attachment_id( [ 'image' => [ 'ID' => 12 ] ], 'image' ) );
		$this->assertSame( 12, Blocks\attachment_id( [ 'image' => [ 'id' => 12 ] ], 'image' ) );
		$this->assertSame( 0, Blocks\attachment_id( [ 'image' => false ], 'image' ) );
		$this->assertSame( 0, Blocks\attachment_id( [], 'image' ) );
		$this->assertSame( 0, Blocks\attachment_id( [ 'image' => -3 ], 'image' ) );
	}
}
