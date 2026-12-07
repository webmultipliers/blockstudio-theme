<?php
/**
 * Starter/cards: a grid of cards, each optionally a link.
 *
 * The whole card is clickable without nesting it in an <a>: the title's link
 * stretches its ::after over the card (`relative` on the <li>). Screen readers hear one link per card, named by
 * the title, and the focus ring is drawn inside the card's edge.
 *
 * Images go through wp_get_attachment_image(), so they get srcset, sizes,
 * dimensions and lazy loading from WordPress. Cards without a title are
 * skipped. The column count is `data-columns`, styled by literal variants
 * below so Blockstudio's PHPStan checks every class.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_cards_items   = \Starter\Blocks\rows( $a, 'items', 'title' );
$starter_cards_heading = \Starter\Blocks\text( $a, 'heading' );
$starter_cards_columns = \Starter\Blocks\text( $a, 'columns' );
$starter_cards_columns = in_array( $starter_cards_columns, [ '2', '3', '4' ], true ) ? $starter_cards_columns : '3';
?>
<div useBlockProps class="starter-cards flex flex-col gap-m">
	<?php if ( '' !== $starter_cards_heading ) : ?>
		<h2 class="m-0"><?php echo esc_html( $starter_cards_heading ); ?></h2>
	<?php endif; ?>

	<?php if ( $starter_cards_items ) : ?>
		<ul class="m-0 grid list-none gap-s p-0 md:grid-cols-2 lg:data-[columns=3]:grid-cols-3 lg:data-[columns=4]:grid-cols-4" data-columns="<?php echo esc_attr( $starter_cards_columns ); ?>">
			<?php foreach ( $starter_cards_items as $starter_cards_item ) : ?>
				<?php
				$starter_cards_link  = \Starter\Blocks\link_value( $starter_cards_item, 'link' );
				$starter_cards_image = \Starter\Blocks\attachment_id( $starter_cards_item, 'image' );
				?>
				<li class="relative flex flex-col overflow-hidden rounded-lg border border-solid border-line bg-base">
					<?php if ( $starter_cards_image ) : ?>
						<?php echo wp_get_attachment_image( $starter_cards_image, 'medium_large', false, [ 'class' => 'aspect-[3/2] h-auto w-full object-cover' ] ); ?>
					<?php endif; ?>
					<div class="flex flex-1 flex-col gap-2 p-m">
						<h3 class="m-0 text-large">
							<?php if ( $starter_cards_link ) : ?>
								<a class="text-contrast no-underline outline-none after:absolute after:inset-0 after:content-[''] hover:underline focus-visible:after:outline-2 focus-visible:after:outline-offset-[-4px] focus-visible:after:outline-primary focus-visible:after:outline-solid" href="<?php echo esc_url( $starter_cards_link['url'] ); ?>"<?php echo $starter_cards_link['blank'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( \Starter\Blocks\text( $starter_cards_item, 'title' ) ); ?></a>
							<?php else : ?>
								<?php echo esc_html( \Starter\Blocks\text( $starter_cards_item, 'title' ) ); ?>
							<?php endif; ?>
						</h3>
						<?php if ( '' !== \Starter\Blocks\text( $starter_cards_item, 'text' ) ) : ?>
							<p class="m-0 text-muted"><?php echo esc_html( \Starter\Blocks\text( $starter_cards_item, 'text' ) ); ?></p>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
