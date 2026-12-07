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
