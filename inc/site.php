<?php
/**
 * How people get in touch with the business, from site.json.
 *
 * `composer design -- --apply` writes site.json from design.json's
 * `site.contact` (design.json is the brief and stays out of the release zip;
 * site.json ships). A block that shows the address, the number or the form
 * prints it from here and never types it as its own default, so it lives in
 * one file and changes in one place. scripts/check.php fails a designed site
 * whose blocks or parts type the value themselves.
 *
 * The boilerplate's demo has no site.json: contact() then gives empty strings
 * and a block shows nothing.
 *
 * @package blockstudio-theme
 */

namespace Starter\Site;

defined( 'ABSPATH' ) || exit;

/**
 * The site's contact: `method` (email, phone, form, address or none), the
 * `value` people use, and an `href` for a link to it ('' for an address or
 * none). Escape at output: `esc_url( $contact['href'] )`,
 * `esc_html( $contact['value'] )`.
 *
 * @return array{method: string, value: string, href: string}
 */
function contact(): array {
	/** @var array{method: string, value: string, href: string}|null $contact */
	static $contact = null;

	if ( null === $contact ) {
		$data    = \Starter\Tokens\read( \STARTER_PATH . '/site.json' );
		$contact = from( is_array( $data['contact'] ?? null ) ? $data['contact'] : [] );
	}

	return $contact;
}

/**
 * A contact entry as contact() gives it. Pure, so the unit tests reach it.
 *
 * @param array<mixed> $raw `{ method, value }` as site.json holds it.
 * @return array{method: string, value: string, href: string}
 */
function from( array $raw ): array {
	$method = is_string( $raw['method'] ?? null ) ? trim( $raw['method'] ) : '';
	$value  = is_string( $raw['value'] ?? null ) ? trim( $raw['value'] ) : '';

	return [
		'method' => $method,
		'value'  => $value,
		'href'   => href( $method, $value ),
	];
}

/**
 * The link for a contact: mailto: for email, tel: (digits and a leading +)
 * for a phone, the page or URL for a form; '' for an address, none, or no value.
 *
 * @param string $method Contact method.
 * @param string $value  What people use.
 */
function href( string $method, string $value ): string {
	if ( '' === $value ) {
		return '';
	}
	switch ( $method ) {
		case 'email':
			return 'mailto:' . $value;
		case 'phone':
			$digits = (string) preg_replace( '/(?!^\+)[^0-9]/', '', $value );
			return '' === trim( $digits, '+' ) ? '' : 'tel:' . $digits;
		case 'form':
			return $value;
		default:
			return '';
	}
}
