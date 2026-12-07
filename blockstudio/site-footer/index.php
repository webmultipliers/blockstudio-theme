<?php
/**
 * Starter/site-footer: brand and tagline, footer links, small print.
 *
 * The privacy link is WordPress's own (Settings > Privacy) and shows only
 * once that page is published.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_footer_items   = \Starter\Nav\menu( 'footer' );
$starter_footer_tagline = get_bloginfo( 'description' );
$starter_footer_privacy = get_the_privacy_policy_link( '', '' );
?>
<div useBlockProps class="starter-footer mt-auto border-0 border-t border-solid border-line bg-surface">
	<div class="mx-auto flex max-w-wide flex-col gap-m px-m py-xl md:flex-row md:items-start md:justify-between">
		<div class="flex flex-col gap-2">
			<?php bs_render_block( [ 'name' => 'starter/brand' ] ); ?>
			<?php if ( '' !== $starter_footer_tagline ) : ?>
				<p class="m-0 max-w-[32rem] text-muted"><?php echo esc_html( $starter_footer_tagline ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( $starter_footer_items ) : ?>
			<nav aria-label="<?php esc_attr_e( 'Footer', 'blockstudio-theme' ); ?>">
				<ul class="m-0 flex list-none flex-wrap gap-x-m gap-y-2 p-0">
					<?php foreach ( $starter_footer_items as $starter_footer_item ) : ?>
						<li><a class="font-semibold text-contrast" href="<?php echo esc_url( $starter_footer_item['url'] ); ?>"<?php echo $starter_footer_item['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $starter_footer_item['label'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>
	</div>

	<div class="mx-auto flex max-w-wide flex-wrap gap-x-m gap-y-2 border-0 border-t border-solid border-line px-m py-s text-small text-muted">
		<p class="m-0">&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
		<?php if ( '' !== $starter_footer_privacy ) : ?>
			<p class="m-0"><?php echo wp_kses_post( $starter_footer_privacy ); ?></p>
		<?php endif; ?>
	</div>
</div>
