<?php
/**
 * Starter/features: a heading over a grid of up to six items.
 *
 * Items without a title are skipped, so an empty row added in the editor
 * never prints an empty card.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_features_items = array_filter(
	is_array( $a['items'] ) ? $a['items'] : [],
	static fn ( $item ): bool => is_array( $item ) && '' !== trim( (string) ( $item['title'] ?? '' ) )
);
?>
<div useBlockProps class="starter-features flex flex-col gap-m">
	<?php if ( '' !== trim( $a['heading'] ) ) : ?>
		<h2 class="m-0"><?php echo esc_html( $a['heading'] ); ?></h2>
	<?php endif; ?>

	<?php if ( $starter_features_items ) : ?>
		<ul class="m-0 grid list-none gap-s p-0 md:grid-cols-2 lg:grid-cols-3">
			<?php foreach ( $starter_features_items as $starter_features_item ) : ?>
				<li class="flex flex-col gap-2 rounded-lg border border-solid border-line bg-base p-m">
					<h3 class="m-0 text-large"><?php echo esc_html( (string) $starter_features_item['title'] ); ?></h3>
					<?php if ( '' !== trim( (string) ( $starter_features_item['text'] ?? '' ) ) ) : ?>
						<p class="m-0 text-muted"><?php echo esc_html( (string) $starter_features_item['text'] ); ?></p>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
