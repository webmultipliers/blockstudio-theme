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
 * The split layout puts the section's heading in a left rail (sticky from lg
 * up) and the blocks beside it, always at wide width. The motif toggle draws
 * the theme's pattern (global-styles.css) behind the band.
 *
 * Bands sit flush against each other (`my-0` beats the layout block gap)
 * and carry their own vertical space. Spacing between children is theirs:
 * InnerBlocks content arrives unrendered, so this block never inspects it.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_section_band  = \Starter\Blocks\band( $a );
$starter_section_split = 'split' === \Starter\Blocks\text( $a, 'layout' );
$starter_section_rail  = \Starter\Blocks\text( $a, 'rail' );
$starter_section_note  = \Starter\Blocks\text( $a, 'railText' );
$starter_section_motif = \Starter\Tokens\setting( \Starter\Tokens\theme_json(), 'custom', 'motif', 'pattern' );
$starter_section_motif = ! empty( $a['motif'] ) && is_string( $starter_section_motif ) ? $starter_section_motif : 'none';
?>
<section useBlockProps class="starter-section alignfull my-0 bg-base px-m py-xl data-[tone=surface]:bg-surface data-[space=m]:py-m data-[space=l]:py-l data-[space=xxl]:py-xxl" data-tone="<?php echo esc_attr( $starter_section_band['tone'] ); ?>" data-space="<?php echo esc_attr( $starter_section_band['space'] ); ?>" data-layout="<?php echo $starter_section_split ? 'split' : 'stack'; ?>" data-motif="<?php echo esc_attr( $starter_section_motif ); ?>">
	<?php if ( $starter_section_split ) : ?>
		<div class="mx-auto grid w-full max-w-wide gap-m lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] lg:gap-xl">
			<div class="flex flex-col gap-xs lg:sticky lg:top-m lg:self-start">
				<?php if ( '' !== $starter_section_rail ) : ?>
					<h2 class="m-0 text-balance"><?php echo esc_html( $starter_section_rail ); ?></h2>
				<?php endif; ?>
				<?php if ( '' !== $starter_section_note ) : ?>
					<p class="m-0 text-large text-muted"><?php echo esc_html( $starter_section_note ); ?></p>
				<?php endif; ?>
			</div>
	<?php endif; ?>
	<InnerBlocks class="starter-section__inner mx-auto w-full <?php echo $starter_section_split ? 'min-w-0 max-w-content lg:mx-0' : ( 'content' === $starter_section_band['width'] ? 'max-w-content' : 'max-w-wide' ); ?> <?php echo esc_attr( \Starter\Blocks\text( $a, 'classes' ) ); ?>" />
	<?php if ( $starter_section_split ) : ?>
		</div>
	<?php endif; ?>
</section>
