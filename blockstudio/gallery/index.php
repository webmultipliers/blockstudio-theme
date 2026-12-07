<?php
/**
 * Starter/gallery: an image band.
 *
 * Three or five images lead with the first one large (two columns and two
 * rows from md up), so the band reads as one composition; two, four or six
 * sit in an even grid. No count leaves an empty cell.
 * Images go through wp_get_attachment_image() (srcset, sizes, lazy loading);
 * empty slots render starter/placeholder with the caption as its label.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_gallery_heading = \Starter\Blocks\text( $a, 'heading' );
$starter_gallery_items   = array_slice( \Starter\Blocks\rows( $a, 'items' ), 0, 6 );
$starter_gallery_count   = count( $starter_gallery_items );
// An odd count leads with one large image and fills the grid around it; an
// even count is an even grid. Either way no cell is left empty.
$starter_gallery_lead    = 1 === $starter_gallery_count % 2 && $starter_gallery_count > 1;
?>
<div useBlockProps class="starter-gallery flex flex-col gap-m">
	<?php if ( '' !== $starter_gallery_heading ) : ?>
		<h2 class="m-0 max-w-[24ch] text-balance"><?php echo esc_html( $starter_gallery_heading ); ?></h2>
	<?php endif; ?>

	<?php if ( $starter_gallery_items ) : ?>
		<ul class="<?php echo 5 === $starter_gallery_count || 4 === $starter_gallery_count ? 'm-0 grid list-none grid-cols-2 gap-s p-0 md:grid-cols-4' : ( 3 === $starter_gallery_count || 6 === $starter_gallery_count ? 'm-0 grid list-none grid-cols-2 gap-s p-0 md:grid-cols-3' : 'm-0 grid list-none grid-cols-2 gap-s p-0' ); ?>">
			<?php foreach ( $starter_gallery_items as $starter_gallery_index => $starter_gallery_item ) : ?>
				<?php
				$starter_gallery_image   = \Starter\Blocks\attachment_id( $starter_gallery_item, 'image' );
				$starter_gallery_caption = \Starter\Blocks\text( $starter_gallery_item, 'caption' );
				$starter_gallery_big     = 0 === $starter_gallery_index && $starter_gallery_lead;
				?>
				<li class="<?php echo $starter_gallery_big ? 'col-span-2 md:row-span-2' : ''; ?>">
					<figure class="m-0 flex h-full flex-col gap-2">
						<?php if ( $starter_gallery_image ) : ?>
							<?php
							// The lead image fills the height of the two rows beside it from md up.
							echo wp_get_attachment_image(
								$starter_gallery_image,
								'large',
								false,
								[
									'class' => $starter_gallery_big ? 'block aspect-[4/3] w-full rounded-lg object-cover md:aspect-auto md:h-0 md:flex-1' : 'block aspect-square h-auto w-full rounded-lg object-cover',
									'sizes' => $starter_gallery_big ? '(min-width: 48rem) 66vw, 100vw' : '(min-width: 48rem) 33vw, 50vw',
								]
							);
							?>
							<?php if ( '' !== $starter_gallery_caption ) : ?>
								<figcaption class="text-small text-muted"><?php echo esc_html( $starter_gallery_caption ); ?></figcaption>
							<?php endif; ?>
						<?php else : ?>
							<div class="<?php echo $starter_gallery_big ? 'aspect-[4/3] md:aspect-auto md:flex-1' : 'aspect-square'; ?>">
								<?php
								bs_render_block(
									[
										'name' => 'starter/placeholder',
										'data' => [
											'label' => $starter_gallery_caption,
											'ratio' => 'fill',
										],
									]
								);
								?>
							</div>
						<?php endif; ?>
					</figure>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
