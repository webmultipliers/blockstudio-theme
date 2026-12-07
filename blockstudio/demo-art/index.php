<?php
/**
 * Starter/demo-art: the demo site's drawn art, a worked example of the method.
 *
 * Until a site has photographs, what stands in is drawn for that site, from
 * its concept (design.json `concept.stands_in`), not a grey box and never a
 * stock photo. This is the demo's: two scenes about what this boilerplate
 * does, in one hand, so they read as a set.
 *
 * The method, which a site's own art follows (docs/methods.md, section 9):
 *
 * - Inline SVG in a block, so it costs no request and no layout shift (the
 *   frame has the slot's aspect ratio before anything paints).
 * - Every colour is a token, through fill-* and stroke-* classes. Nothing
 *   here knows a colour, so the art follows the palette, the dark palette
 *   and print with no second drawing.
 * - One vocabulary: the same stroke width, corner radius and three or four
 *   shapes in every scene. That, not the subject, is what makes two
 *   drawings one site's.
 * - Decoration is hidden from screen readers; `data-art` names the scene,
 *   for tests and for the owner's list of photographs still owed.
 * - Drawn on a small grid (600 by 400, steps of 10) with whole numbers, so
 *   it stays a few hundred bytes a scene and a person can edit it.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_demo_art_scene = \Starter\Blocks\text( $a, 'scene' );
$starter_demo_art_scene = in_array( $starter_demo_art_scene, [ 'files', 'tokens' ], true ) ? $starter_demo_art_scene : 'files';
?>
<div useBlockProps class="starter-demo-art block aspect-[3/2] w-full overflow-hidden rounded-lg border border-solid border-line bg-surface in-data-[tone=surface]:bg-base" aria-hidden="true" data-art="<?php echo esc_attr( $starter_demo_art_scene ); ?>">
	<?php if ( 'files' === $starter_demo_art_scene ) : ?>
		<svg class="block size-full fill-none stroke-contrast" viewBox="0 0 600 400" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" focusable="false">
			<path class="stroke-line" d="M70 100V300M70 140H100M70 200H100M70 260H100M130 220V260H160" />
			<rect class="fill-base" x="50" y="60" width="150" height="40" rx="6" />
			<rect class="fill-base" x="100" y="120" width="130" height="40" rx="6" />
			<rect class="fill-base" x="100" y="180" width="130" height="40" rx="6" />
			<rect class="fill-primary stroke-primary" x="160" y="240" width="110" height="40" rx="6" />
			<rect class="fill-base" x="100" y="300" width="130" height="40" rx="6" />
			<path class="stroke-primary" stroke-dasharray="2 10" d="M280 260C320 260 320 200 350 200" />
			<path class="stroke-primary" d="M340 190L352 200L340 210" />
			<rect class="fill-base" x="360" y="60" width="190" height="280" rx="6" />
			<path d="M360 100H550" />
			<path class="stroke-line" d="M380 80H420M490 80H530" />
			<rect class="fill-primary stroke-primary" x="380" y="160" width="150" height="80" rx="6" />
			<path class="stroke-line" d="M380 130H470M380 270H530M380 290H530M380 310H460" />
		</svg>
	<?php else : ?>
		<svg class="block size-full fill-none stroke-contrast" viewBox="0 0 600 400" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" focusable="false">
			<path class="stroke-primary" stroke-dasharray="2 10" d="M180 200C260 200 260 90 340 90M180 200H340M180 200C260 200 260 310 340 310" />
			<circle class="fill-primary stroke-primary" cx="130" cy="200" r="50" />
			<circle class="stroke-line" cx="130" cy="200" r="70" />
			<rect class="fill-primary stroke-primary" x="350" y="70" width="130" height="40" rx="6" />
			<path class="stroke-line" d="M500 90H550" />
			<rect class="fill-base" x="350" y="150" width="200" height="100" rx="6" />
			<path class="stroke-primary" d="M370 180H450" />
			<path class="stroke-line" d="M370 205H530M370 225H490" />
			<rect class="fill-base" x="350" y="290" width="100" height="40" rx="6" />
			<rect class="fill-contrast" x="450" y="290" width="100" height="40" rx="6" />
			<circle class="fill-primary stroke-primary" cx="400" cy="310" r="8" />
			<circle class="fill-accent stroke-accent" cx="500" cy="310" r="8" />
		</svg>
	<?php endif; ?>
</div>
