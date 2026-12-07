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
 * Bands sit flush against each other (`my-0` beats the layout block gap)
 * and carry their own vertical space. Spacing between children is theirs:
 * InnerBlocks content arrives unrendered, so this block never inspects it.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_section_tones  = [
	'base'     => 'bg-base',
	'surface'  => 'bg-surface',
	'contrast' => 'starter-band starter-band--contrast',
	'primary'  => 'starter-band starter-band--primary',
];
$starter_section_spaces = [
	'm'   => 'py-m',
	'l'   => 'py-l',
	'xl'  => 'py-xl',
	'2xl' => 'py-2xl',
];
$starter_section_tone   = $starter_section_tones[ $a['tone'] ] ?? $starter_section_tones['base'];
$starter_section_space  = $starter_section_spaces[ $a['space'] ] ?? $starter_section_spaces['xl'];
$starter_section_width  = 'content' === $a['width'] ? 'max-w-content' : 'max-w-wide';
$starter_section_inner  = trim( 'starter-section__inner mx-auto w-full ' . $starter_section_width . ' ' . $a['classes'] );
?>
<section useBlockProps class="starter-section alignfull my-0 px-m <?php echo esc_attr( $starter_section_tone . ' ' . $starter_section_space ); ?>">
	<InnerBlocks class="<?php echo esc_attr( $starter_section_inner ); ?>" />
</section>
