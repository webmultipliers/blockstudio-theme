<?php
/**
 * Helpers that block templates share.
 *
 * A field group used by more than one block lives once in
 * blockstudio/fields/<name>/field.json and is placed with
 * `{"type": "custom/<name>"}`. Its logic lives here, once, beside it: the
 * `band` group (tone, width, space) and band() below go together.
 *
 * Helpers here return values, never Tailwind classes. Blockstudio's PHPStan
 * checks utilities only where they are written in a markup `class`
 * attribute, so a class held in a PHP string would go unchecked. Blocks
 * write their classes in their own markup and switch on these values
 * through `data-*` attributes and Tailwind's `data-[...]:` variants.
 *
 * @package blockstudio-theme
 */

namespace Starter\Blocks;

defined( 'ABSPATH' ) || exit;

/** Band field values and their fallbacks, matching blockstudio/fields/band/field.json. */
const BAND = [
	'tone'  => [ 'base', 'surface', 'contrast', 'primary' ],
	'width' => [ 'wide', 'content' ],
	'space' => [ 'xl', 'm', 'l', 'xxl' ],
];

/**
 * The `band` field values of a block, each one an option field.json offers.
 *
 * Unknown values fall back to the field's default (the first entry in BAND),
 * so a value saved before an option was removed still renders.
 *
 * The block prints them as `data-tone`, `data-width` and `data-space` and
 * styles them in its markup; blockstudio/section shows the classes.
 *
 * @param array<mixed> $a Block fields.
 * @return array{tone: string, width: string, space: string}
 */
function band( array $a ): array {
	$values = [];

	foreach ( BAND as $field => $options ) {
		$value            = $a[ $field ] ?? null;
		$values[ $field ] = in_array( $value, $options, true ) ? (string) $value : $options[0];
	}

	return [
		'tone'  => $values['tone'],
		'width' => $values['width'],
		'space' => $values['space'],
	];
}

/**
 * A text field's value, trimmed, or '' when it is missing or not text.
 * A number counts as text: Blockstudio stores a page's attributes as JSON,
 * so `lit="2"` written in a page reaches the block as the int 2.
 *
 * Takes the fields and the key, for the reason link_value() gives: a
 * repeater row written in a page or pattern can leave a field out.
 *
 * @param array<mixed> $fields Block fields or a repeater row.
 * @param string       $key    The field's id.
 */
function text( array $fields, string $key ): string {
	$value = $fields[ $key ] ?? null;

	if ( is_int( $value ) || is_float( $value ) ) {
		return (string) $value;
	}

	return is_string( $value ) ? trim( $value ) : '';
}

/**
 * A repeater's rows, each an array, keeping only rows whose `$required`
 * text field has text. An empty row added in the editor, or a row written
 * without that field, never prints an empty item. With no `$required`
 * (a row of images, where every field is optional) every row is kept.
 *
 * @param array<mixed> $fields   Block fields.
 * @param string       $key      The repeater's id.
 * @param string       $required The text field a row needs to be shown, or '' for none.
 * @return list<array<mixed>>
 */
function rows( array $fields, string $key, string $required = '' ): array {
	$rows = $fields[ $key ] ?? null;
	$out  = [];

	foreach ( is_array( $rows ) ? $rows : [] as $row ) {
		if ( is_array( $row ) && ( '' === $required || '' !== text( $row, $required ) ) ) {
			$out[] = $row;
		}
	}

	return $out;
}

/**
 * An id for an element a URL fragment can open, unique on the page.
 *
 * Made from the text (`sanitize_title()`), so `#what-does-it-cost` keeps
 * working while the text does. Text that gives nothing usable (only
 * punctuation) falls back to `$fallback`; a repeat gets `-2`, `-3`, in the
 * order the page prints them, which is the same for every visitor.
 *
 * @param string $text     The text the id stands for, such as a question.
 * @param string $fallback The id's stem when the text gives none.
 */
function anchor( string $text, string $fallback ): string {
	/** @var array<string, true> $used */
	static $used = [];

	$base = sanitize_title( $text );
	$base = '' !== $base ? $base : sanitize_title( $fallback );
	$id   = $base;

	for ( $n = 2; isset( $used[ $id ] ); $n++ ) {
		$id = $base . '-' . $n;
	}

	$used[ $id ] = true;

	return $id;
}

/**
 * A `link` field's value, or null when it has no URL.
 *
 * Blockstudio's link field returns the editor's link object (`url`, `title`,
 * `opensInNewTab`). Blocks that print links (hero, cta, cards) read it here
 * so an empty or half-filled link is left out the same way everywhere.
 *
 * Takes the fields and the key, not the value: a repeater row written in a
 * page or pattern can leave a field out, and Blockstudio does not fill it
 * from the default, so `$row['link']` would warn. PHPStan types the row as
 * complete and rejects `??` at the call site, so the lookup happens here.
 *
 * @param array<mixed> $fields Block fields or a repeater row.
 * @param string       $key    The link field's id.
 * @return array{url: string, label: string, blank: bool}|null The label falls back to the URL.
 */
function link_value( array $fields, string $key ): ?array {
	$link = $fields[ $key ] ?? null;

	if ( ! is_array( $link ) || ! is_string( $link['url'] ?? null ) || '' === trim( $link['url'] ) ) {
		return null;
	}

	$label = is_string( $link['title'] ?? null ) ? trim( $link['title'] ) : '';

	return [
		'url'   => $link['url'],
		'label' => '' !== $label ? $label : $link['url'],
		'blank' => ! empty( $link['opensInNewTab'] ),
	];
}

/**
 * The attachment ID in a `files` field value, or 0 for none.
 *
 * Takes any shape the field can hand over: the ID (`"returnFormat": "id"`,
 * what the blocks ask for), or the attachment array Blockstudio documents
 * (`ID`) and its PHPStan types (`id`) describe. A removed attachment
 * (`false`) or an empty field gives 0.
 *
 * Takes the fields and the key, for the reason link_value() gives.
 *
 * @param array<mixed> $fields Block fields or a repeater row.
 * @param string       $key    The files field's id (`"multiple": false`).
 */
function attachment_id( array $fields, string $key ): int {
	$value = $fields[ $key ] ?? null;

	if ( is_array( $value ) ) {
		$value = $value['ID'] ?? $value['id'] ?? 0;
	}

	return is_numeric( $value ) && (int) $value > 0 ? (int) $value : 0;
}
