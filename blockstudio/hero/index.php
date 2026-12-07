<?php
/**
 * Starter/hero: the page's opening, in one of four layouts.
 *
 * - stack: eyebrow, heading, paragraph and links, left-aligned.
 * - split: the words beside an image (either side from lg up).
 * - cover: the image fills the block; the words sit on a base-coloured
 *   panel over it, so their contrast never depends on the photograph.
 * - statement: an oversized heading in the display face and one action.
 *
 * Split and cover render starter/placeholder until an image is chosen, so
 * the layout is finished before the owner sends photographs. Links are
 * `.wp-element-button` and take theme.json's button styles; a link with no
 * URL is left out.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_hero_tag     = 'h2' === \Starter\Blocks\text( $a, 'level' ) ? 'h2' : 'h1';
$starter_hero_heading = \Starter\Blocks\text( $a, 'heading' );
$starter_hero_text    = \Starter\Blocks\text( $a, 'text' );
$starter_hero_eyebrow = \Starter\Blocks\text( $a, 'eyebrow' );
$starter_hero_layout  = \Starter\Blocks\text( $a, 'layout' );
$starter_hero_layout  = in_array( $starter_hero_layout, [ 'stack', 'split', 'cover', 'statement' ], true ) ? $starter_hero_layout : 'stack';
$starter_hero_image   = \Starter\Blocks\attachment_id( $a, 'image' );
$starter_hero_label   = \Starter\Blocks\text( $a, 'imageLabel' );
$starter_hero_start   = 'start' === \Starter\Blocks\text( $a, 'side' );
$starter_hero_links   = array_filter(
	[
		'primary'   => \Starter\Blocks\link_value( $a, 'primary' ),
		'secondary' => 'statement' === $starter_hero_layout ? null : \Starter\Blocks\link_value( $a, 'secondary' ),
	]
);
?>
<div useBlockProps class="<?php echo 'cover' === $starter_hero_layout ? 'starter-hero relative isolate flex min-h-[30rem] items-end overflow-hidden rounded-lg p-s md:p-l lg:min-h-[38rem]' : ( 'split' === $starter_hero_layout ? 'starter-hero grid items-center gap-l py-l lg:grid-cols-2' : 'starter-hero py-l' ); ?>" data-layout="<?php echo esc_attr( $starter_hero_layout ); ?>">
	<?php if ( 'cover' === $starter_hero_layout ) : ?>
		<div class="absolute inset-0 -z-10">
			<?php if ( $starter_hero_image ) : ?>
				<?php
				echo wp_get_attachment_image(
					$starter_hero_image,
					'full',
					false,
					[
						'class'         => 'size-full object-cover',
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'sizes'         => '100vw',
					]
				);
				?>
			<?php else : ?>
				<?php
				bs_render_block(
					[
						'name' => 'starter/placeholder',
						'data' => [
							'label' => $starter_hero_label,
							'ratio' => 'fill',
						],
					]
				);
				?>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="<?php echo 'cover' === $starter_hero_layout ? 'flex max-w-[38rem] flex-col items-start gap-s rounded-lg bg-base p-m shadow-md md:p-l' : ( $starter_hero_start ? 'flex flex-col items-start gap-m lg:order-last' : 'flex flex-col items-start gap-m' ); ?>">
		<?php if ( '' !== $starter_hero_eyebrow ) : ?>
			<p class="m-0 text-small font-semibold uppercase tracking-wider text-accent"><?php echo esc_html( $starter_hero_eyebrow ); ?></p>
		<?php endif; ?>

		<?php if ( '' !== $starter_hero_heading ) : ?>
			<<?php echo tag_escape( $starter_hero_tag ); ?> class="<?php echo 'statement' === $starter_hero_layout ? 'm-0 max-w-[16ch] text-[length:calc(var(--wp--preset--font-size--huge)*1.3)] leading-none text-balance' : ( 'cover' === $starter_hero_layout ? 'm-0 max-w-[20ch] text-xx-large text-balance' : 'm-0 max-w-[20ch] text-huge text-balance' ); ?>"><?php echo esc_html( $starter_hero_heading ); ?></<?php echo tag_escape( $starter_hero_tag ); ?>>
		<?php endif; ?>

		<?php if ( '' !== $starter_hero_text ) : ?>
			<p class="<?php echo 'statement' === $starter_hero_layout ? 'm-0 max-w-[48ch] text-x-large text-muted' : 'm-0 max-w-[60ch] text-large text-muted'; ?>"><?php echo esc_html( $starter_hero_text ); ?></p>
		<?php endif; ?>

		<?php if ( $starter_hero_links ) : ?>
			<div class="flex flex-wrap gap-s pt-xs">
				<?php foreach ( $starter_hero_links as $starter_hero_key => $starter_hero_link ) : ?>
					<a class="wp-element-button<?php echo 'secondary' === $starter_hero_key ? ' starter-button--outline' : ''; ?>" href="<?php echo esc_url( $starter_hero_link['url'] ); ?>"<?php echo $starter_hero_link['blank'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $starter_hero_link['label'] ); ?></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( 'split' === $starter_hero_layout ) : ?>
		<figure class="m-0">
			<?php if ( $starter_hero_image ) : ?>
				<?php
				echo wp_get_attachment_image(
					$starter_hero_image,
					'large',
					false,
					[
						'class'         => 'block aspect-[4/3] h-auto w-full rounded-lg object-cover',
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'sizes'         => '(min-width: 64rem) 36rem, 100vw',
					]
				);
				?>
			<?php else : ?>
				<?php
				bs_render_block(
					[
						'name' => 'starter/placeholder',
						'data' => [
							'label' => $starter_hero_label,
							'ratio' => 'landscape',
						],
					]
				);
				?>
			<?php endif; ?>
		</figure>
	<?php endif; ?>
</div>
