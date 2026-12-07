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
 * (blockstudio/fields/band), turned into classes by Starter\Blocks\band().
 *
 * Bands sit flush against each other (`my-0` beats the layout block gap)
 * and carry their own vertical space. Spacing between children is theirs:
 * InnerBlocks content arrives unrendered, so this block never inspects it.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_section_band  = \Starter\Blocks\band( $a );
$starter_section_inner = trim( 'starter-section__inner ' . $starter_section_band['inner'] . ' ' . $a['classes'] );
?>
<section useBlockProps class="starter-section alignfull my-0 px-m <?php echo esc_attr( $starter_section_band['outer'] ); ?>">
	<InnerBlocks class="<?php echo esc_attr( $starter_section_inner ); ?>" />
</section>
