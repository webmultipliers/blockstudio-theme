<?php
/**
 * Helpers that block templates share.
 *
 * A field group used by more than one block lives once in
 * blockstudio/fields/<name>/field.json and is placed with
 * `{"type": "custom/<name>"}`. Its markup logic lives here, once, beside
 * it: the `band` group (tone, width, space) and band() below go together.
 *
 * @package blockstudio-theme
 */

namespace Starter\Blocks;

defined( 'ABSPATH' ) || exit;

/** Band tones: field value => classes on the outer element. */
const TONES = [
	'base'     => 'bg-base',
	'surface'  => 'bg-surface',
	'contrast' => 'starter-band starter-band--contrast',
	'primary'  => 'starter-band starter-band--primary',
];

/** Band vertical space: field value => classes. */
const SPACES = [
	'm'   => 'py-m',
	'l'   => 'py-l',
	'xl'  => 'py-xl',
	'xxl' => 'py-xxl',
];

/**
 * Classes for a block that uses the `band` field group.
 *
 * Unknown values fall back to the defaults in field.json, so a value saved
 * before an option was removed still renders.
 *
 * @param array<mixed> $a Block fields.
 * @return array{outer: string, inner: string} Classes for the full-bleed element and the column inside it.
 */
function band( array $a ): array {
	$tone  = is_string( $a['tone'] ?? null ) ? $a['tone'] : '';
	$space = is_string( $a['space'] ?? null ) ? $a['space'] : '';
	$width = 'content' === ( $a['width'] ?? null ) ? 'max-w-content' : 'max-w-wide';

	return [
		'outer' => ( TONES[ $tone ] ?? TONES['base'] ) . ' ' . ( SPACES[ $space ] ?? SPACES['xl'] ),
		'inner' => 'mx-auto w-full ' . $width,
	];
}
