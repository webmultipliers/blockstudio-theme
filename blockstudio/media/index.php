<?php
/**
 * Starter/media: image and words side by side, alternating.
 *
 * One row per item; the image swaps sides each row from lg up (which side
 * comes first is the `start` field). On a phone each row stacks, image
 * first. Rows without a heading are skipped; rows without an image show
 * the site's drawn art when the row names a scene (`art`, rendered by
 * starter/demo-art), and starter/placeholder at the same shape otherwise.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_media_items   = \Starter\Blocks\rows( $a, 'items', 'heading' );
$starter_media_heading = \Starter\Blocks\text( $a, 'heading' );
$starter_media_flip    = 'end' === \Starter\Blocks\text( $a, 'start' ) ? 1 : 0;
?>
<div useBlockProps class="starter-media flex flex-col gap-l">
	<?php if ( '' !== $starter_media_heading ) : ?>
		<h2 class="m-0 max-w-[24ch] text-balance"><?php echo esc_html( $starter_media_heading ); ?></h2>
	<?php endif; ?>

	<?php if ( $starter_media_items ) : ?>
		<ul class="m-0 flex list-none flex-col gap-xl p-0">
			<?php foreach ( $starter_media_items as $starter_media_index => $starter_media_item ) : ?>
				<?php
				$starter_media_image = \Starter\Blocks\attachment_id( $starter_media_item, 'image' );
				$starter_media_link  = \Starter\Blocks\link_value( $starter_media_item, 'link' );
				?>
				<li class="grid items-center gap-m lg:grid-cols-2 lg:gap-xl">
					<figure class="<?php echo 1 === ( $starter_media_index + $starter_media_flip ) % 2 ? 'm-0 lg:order-last' : 'm-0'; ?>">
						<?php if ( $starter_media_image ) : ?>
							<?php echo wp_get_attachment_image( $starter_media_image, 'large', false, [ 'class' => 'block aspect-[3/2] h-auto w-full rounded-lg object-cover', 'sizes' => '(min-width: 64rem) 36rem, 100vw' ] ); ?>
						<?php elseif ( '' !== \Starter\Blocks\text( $starter_media_item, 'art' ) ) : ?>
							<?php
							bs_render_block(
								[
									'name' => 'starter/demo-art',
									'data' => [ 'scene' => \Starter\Blocks\text( $starter_media_item, 'art' ) ],
								]
							);
							?>
						<?php else : ?>
							<?php
							bs_render_block(
								[
									'name' => 'starter/placeholder',
									'data' => [
										'label' => \Starter\Blocks\text( $starter_media_item, 'imageLabel' ),
										'ratio' => 'landscape',
									],
								]
							);
							?>
						<?php endif; ?>
					</figure>
					<div class="flex flex-col items-start gap-s">
						<h3 class="m-0 text-x-large"><?php echo esc_html( \Starter\Blocks\text( $starter_media_item, 'heading' ) ); ?></h3>
						<?php if ( '' !== \Starter\Blocks\text( $starter_media_item, 'text' ) ) : ?>
							<p class="m-0 text-large text-muted"><?php echo esc_html( \Starter\Blocks\text( $starter_media_item, 'text' ) ); ?></p>
						<?php endif; ?>
						<?php if ( $starter_media_link ) : ?>
							<a class="font-semibold" href="<?php echo esc_url( $starter_media_link['url'] ); ?>"<?php echo $starter_media_link['blank'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $starter_media_link['label'] ); ?></a>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
