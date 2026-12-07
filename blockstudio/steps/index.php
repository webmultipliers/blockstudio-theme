<?php
/**
 * Starter/steps: a numbered process.
 *
 * An <ol>, so assistive technology reads the order; the large numerals are
 * drawn in the display face and hidden from it, to avoid reading each
 * number twice. Steps without a title are skipped.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_steps_items   = \Starter\Blocks\rows( $a, 'items', 'title' );
$starter_steps_heading = \Starter\Blocks\text( $a, 'heading' );
?>
<div useBlockProps class="starter-steps flex flex-col gap-l">
	<?php if ( '' !== $starter_steps_heading ) : ?>
		<h2 class="m-0 max-w-[24ch] text-balance"><?php echo esc_html( $starter_steps_heading ); ?></h2>
	<?php endif; ?>

	<?php if ( $starter_steps_items ) : ?>
		<ol class="m-0 grid list-none gap-m p-0 md:grid-cols-2 lg:grid-cols-[repeat(auto-fit,minmax(13rem,1fr))]">
			<?php foreach ( $starter_steps_items as $starter_steps_index => $starter_steps_item ) : ?>
				<li class="flex flex-col gap-xs border-0 border-t-2 border-solid border-primary pt-s">
					<span class="font-display text-xx-large font-bold leading-none text-primary" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $starter_steps_index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
					<h3 class="m-0 text-large"><?php echo esc_html( \Starter\Blocks\text( $starter_steps_item, 'title' ) ); ?></h3>
					<?php if ( '' !== \Starter\Blocks\text( $starter_steps_item, 'text' ) ) : ?>
						<p class="m-0 text-muted"><?php echo esc_html( \Starter\Blocks\text( $starter_steps_item, 'text' ) ); ?></p>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>
</div>
