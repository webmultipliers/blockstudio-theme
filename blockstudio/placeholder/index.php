<?php
/**
 * Starter/placeholder: an image slot before the image exists.
 *
 * A finished-looking field rather than a grey box with "image here": the
 * surface colour with the theme's motif over it (theme.json
 * `custom.motif.pattern`, drawn by global-styles.css), at the shape the real
 * image will have, so the page's layout and rhythm are already right. It is
 * decoration, so screen readers skip it; `data-placeholder` carries what the
 * image should show, for the owner's list and the browser tests.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_placeholder_ratio = \Starter\Blocks\text( $a, 'ratio' );
$starter_placeholder_ratio = in_array( $starter_placeholder_ratio, [ 'landscape', 'wide', 'square', 'portrait', 'fill' ], true ) ? $starter_placeholder_ratio : 'landscape';
$starter_placeholder_motif = \Starter\Tokens\setting( \Starter\Tokens\theme_json(), 'custom', 'motif', 'pattern' );
?>
<div useBlockProps class="starter-placeholder block w-full overflow-hidden rounded-lg border border-solid border-line bg-surface in-data-[tone=surface]:bg-base data-[ratio=fill]:h-full data-[ratio=landscape]:aspect-[3/2] data-[ratio=portrait]:aspect-[4/5] data-[ratio=square]:aspect-square data-[ratio=wide]:aspect-video" aria-hidden="true" data-placeholder="<?php echo esc_attr( \Starter\Blocks\text( $a, 'label' ) ); ?>" data-ratio="<?php echo esc_attr( $starter_placeholder_ratio ); ?>" data-motif="<?php echo esc_attr( is_string( $starter_placeholder_motif ) ? $starter_placeholder_motif : 'none' ); ?>"></div>
