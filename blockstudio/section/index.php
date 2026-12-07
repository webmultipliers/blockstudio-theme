<?php
/**
 * Starter/section: a full-bleed band holding blocks at content or wide width.
 *
 * Full bleed comes from `alignfull`, which theme.json's root-padding-aware
 * alignments extend to the viewport edge inside any constrained layout. The
 * inverted tones (style.css) repoint `--wp--preset--color--*` inside the band,
 * so headings, links, buttons and utilities follow with no classes of their
 * own, in the light and the dark scheme alike.
 *
 * Tone, width and space are the shared `band` field group
 * (blockstudio/fields/band), checked by Starter\Blocks\band() and printed as
 * `data-*` attributes. The classes they switch are written out below, so
 * Blockstudio's PHPStan checks every one of them.
 *
 * Bands sit flush against each other (`my-0` beats the layout block gap)
 * and carry their own vertical space. Spacing between children is theirs:
 * InnerBlocks content arrives unrendered, so this block never inspects it.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_section_band = \Starter\Blocks\band( $a );
?>
<section useBlockProps class="starter-section alignfull my-0 bg-base px-m py-xl data-[tone=surface]:bg-surface data-[space=m]:py-m data-[space=l]:py-l data-[space=xxl]:py-xxl" data-tone="<?php echo esc_attr( $starter_section_band['tone'] ); ?>" data-space="<?php echo esc_attr( $starter_section_band['space'] ); ?>">
	<InnerBlocks class="starter-section__inner mx-auto w-full <?php echo 'content' === $starter_section_band['width'] ? 'max-w-content' : 'max-w-wide'; ?> <?php echo esc_attr( \Starter\Blocks\text( $a, 'classes' ) ); ?>" />
</section>
