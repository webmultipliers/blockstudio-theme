<?php
/**
 * Starter/hero: heading, text, up to two links.
 *
 * Links are `.wp-element-button`, so they take theme.json's button styles and
 * look like core buttons. A link with no URL is left out.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_hero_tag     = 'h2' === \Starter\Blocks\text( $a, 'level' ) ? 'h2' : 'h1';
$starter_hero_heading = \Starter\Blocks\text( $a, 'heading' );
$starter_hero_text    = \Starter\Blocks\text( $a, 'text' );
$starter_hero_links   = array_filter(
	[
		'primary'   => \Starter\Blocks\link_value( $a, 'primary' ),
		'secondary' => \Starter\Blocks\link_value( $a, 'secondary' ),
	]
);
?>
<div useBlockProps class="starter-hero flex flex-col items-start gap-m py-l">
	<?php if ( '' !== $starter_hero_heading ) : ?>
		<<?php echo tag_escape( $starter_hero_tag ); ?> class="m-0 max-w-[20ch] text-huge"><?php echo esc_html( $starter_hero_heading ); ?></<?php echo tag_escape( $starter_hero_tag ); ?>>
	<?php endif; ?>

	<?php if ( '' !== $starter_hero_text ) : ?>
		<p class="m-0 max-w-[60ch] text-large text-muted"><?php echo esc_html( $starter_hero_text ); ?></p>
	<?php endif; ?>

	<?php if ( $starter_hero_links ) : ?>
		<div class="flex flex-wrap gap-s">
			<?php foreach ( $starter_hero_links as $starter_hero_key => $starter_hero_link ) : ?>
				<a class="wp-element-button<?php echo 'secondary' === $starter_hero_key ? ' starter-button--outline' : ''; ?>" href="<?php echo esc_url( $starter_hero_link['url'] ); ?>"<?php echo $starter_hero_link['blank'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $starter_hero_link['label'] ); ?></a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
