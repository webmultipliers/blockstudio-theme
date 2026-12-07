<?php
/**
 * Starter/cta: a centred heading, a sentence and up to two links.
 *
 * It has no background of its own: the Section around it sets the tone, and
 * in an inverted band the links and text follow the repointed colours. Links
 * with no URL are left out (Starter\Blocks\link_value()).
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_cta_heading = \Starter\Blocks\text( $a, 'heading' );
$starter_cta_text    = \Starter\Blocks\text( $a, 'text' );
$starter_cta_links   = array_filter(
	[
		'primary'   => \Starter\Blocks\link_value( $a, 'primary' ),
		'secondary' => \Starter\Blocks\link_value( $a, 'secondary' ),
	]
);
?>
<div useBlockProps class="starter-cta mx-auto flex max-w-content flex-col items-center gap-s text-center">
	<?php if ( '' !== $starter_cta_heading ) : ?>
		<h2 class="m-0 text-balance"><?php echo esc_html( $starter_cta_heading ); ?></h2>
	<?php endif; ?>

	<?php if ( '' !== $starter_cta_text ) : ?>
		<p class="m-0 text-large"><?php echo esc_html( $starter_cta_text ); ?></p>
	<?php endif; ?>

	<?php if ( $starter_cta_links ) : ?>
		<div class="flex flex-wrap justify-center gap-s pt-xs">
			<?php foreach ( $starter_cta_links as $starter_cta_key => $starter_cta_link ) : ?>
				<a class="wp-element-button<?php echo 'secondary' === $starter_cta_key ? ' starter-button--outline' : ''; ?>" href="<?php echo esc_url( $starter_cta_link['url'] ); ?>"<?php echo $starter_cta_link['blank'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $starter_cta_link['label'] ); ?></a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
