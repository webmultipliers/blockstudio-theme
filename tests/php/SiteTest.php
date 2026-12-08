<?php
/**
 * Unit tests for inc/site.php: the site's contact as blocks print it.
 *
 * @package blockstudio-theme
 */

namespace Starter\Tests;

use PHPUnit\Framework\TestCase;
use Starter\Site;

final class SiteTest extends TestCase {

	public function test_each_method_gets_the_link_people_use(): void {
		$this->assertSame( 'mailto:hello@sample.example', Site\href( 'email', 'hello@sample.example' ) );
		$this->assertSame( 'tel:+15035550142', Site\href( 'phone', '+1 (503) 555-0142' ) );
		$this->assertSame( 'tel:5035550142', Site\href( 'phone', '503 555 0142' ) );
		$this->assertSame( '/order/', Site\href( 'form', '/order/' ) );
		$this->assertSame( '', Site\href( 'address', '12 Quay Street' ), 'an address is shown, not linked' );
		$this->assertSame( '', Site\href( 'none', 'anything' ) );
		$this->assertSame( '', Site\href( 'email', '' ) );
		$this->assertSame( '', Site\href( 'phone', 'ask at the counter' ), 'a phone with no digits gets no link' );
	}

	public function test_a_missing_or_partial_entry_gives_empty_strings(): void {
		$this->assertSame( [ 'method' => '', 'value' => '', 'href' => '' ], Site\from( [] ) );
		$this->assertSame(
			[ 'method' => 'email', 'value' => 'hello@sample.example', 'href' => 'mailto:hello@sample.example' ],
			Site\from( [ 'method' => ' email ', 'value' => ' hello@sample.example ' ] )
		);
		$this->assertSame( [ 'method' => 'phone', 'value' => '', 'href' => '' ], Site\from( [ 'method' => 'phone', 'value' => 42 ] ) );
	}
}
