<?php
/**
 * Starter/site-footer: brand, links and small print, in one of three layouts.
 *
 * - compact: brand and tagline beside the footer links.
 * - columns: brand and tagline, then the header's links and the footer's
 *   links as two named groups, for sites with more pages. A footer link the
 *   header already has is left out of the second group, and the group is
 *   left out when nothing remains.
 * - statement: a closing line in the display face and the main action,
 *   above the brand and links; the last thing a visitor reads is the ask.
 *
 * The privacy link is WordPress's own (Settings > Privacy) and shows only
 * once that page is published.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_footer_items     = \Starter\Nav\menu( 'footer' );
$starter_footer_primary   = \Starter\Nav\menu( 'primary' );
$starter_footer_tagline   = get_bloginfo( 'description' );
$starter_footer_privacy   = get_the_privacy_policy_link( '', '' );
$starter_footer_layout    = \Starter\Blocks\text( $a, 'layout' );
$starter_footer_layout    = in_array( $starter_footer_layout, [ 'compact', 'columns', 'statement' ], true ) ? $starter_footer_layout : 'compact';
$starter_footer_statement = \Starter\Blocks\text( $a, 'statement' );
$starter_footer_statement = '' !== $starter_footer_statement ? $starter_footer_statement : $starter_footer_tagline;
$starter_footer_action    = \Starter\Blocks\link_value( $a, 'action' );
$starter_footer_label     = \Starter\Blocks\text( $a, 'label' );
$starter_footer_label     = '' !== $starter_footer_label ? $starter_footer_label : __( 'Footer', 'blockstudio-theme' );
// The columns layout shows the header's links as their own group, so the
// footer group leaves out any link already there (most sites list the same
// pages in both menus).
$starter_footer_more      = array_values(
	array_filter(
		$starter_footer_items,
		static fn ( array $item ): bool => ! in_array( $item['url'], array_column( $starter_footer_primary, 'url' ), true )
	)
);
?>
<div useBlockProps class="starter-footer mt-auto border-0 border-t border-solid border-line bg-surface" data-layout="<?php echo esc_attr( $starter_footer_layout ); ?>">
	<?php if ( 'statement' === $starter_footer_layout && '' !== $starter_footer_statement ) : ?>
		<div class="mx-auto flex max-w-wide flex-col items-start gap-m border-0 border-b border-solid border-line px-m py-xl">
			<p class="m-0 max-w-[22ch] font-display text-xx-large font-bold leading-tight text-balance"><?php echo esc_html( $starter_footer_statement ); ?></p>
			<?php if ( $starter_footer_action ) : ?>
				<a class="wp-element-button" href="<?php echo esc_url( $starter_footer_action['url'] ); ?>"<?php echo $starter_footer_action['blank'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $starter_footer_action['label'] ); ?></a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( 'columns' === $starter_footer_layout ) : ?>
		<div class="mx-auto grid max-w-wide gap-l px-m py-xl md:grid-cols-[2fr_1fr_1fr]">
			<div class="flex flex-col gap-2">
				<div class="text-large font-bold text-contrast"><?php bs_render_block( [ 'name' => 'starter/brand' ] ); ?></div>
				<?php if ( '' !== $starter_footer_tagline ) : ?>
					<p class="m-0 max-w-[32rem] text-muted"><?php echo esc_html( $starter_footer_tagline ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( $starter_footer_primary ) : ?>
				<nav class="flex flex-col gap-xs" aria-label="<?php echo esc_attr( $starter_footer_label . ': ' . __( 'Explore', 'blockstudio-theme' ) ); ?>">
					<p class="m-0 text-small font-semibold uppercase tracking-wider text-muted"><?php esc_html_e( 'Explore', 'blockstudio-theme' ); ?></p>
					<ul class="m-0 flex list-none flex-col gap-2 p-0">
						<?php foreach ( $starter_footer_primary as $starter_footer_item ) : ?>
							<li><a class="font-semibold text-contrast" href="<?php echo esc_url( $starter_footer_item['url'] ); ?>"<?php echo $starter_footer_item['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $starter_footer_item['label'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>
			<?php if ( $starter_footer_more ) : ?>
				<nav class="flex flex-col gap-xs" aria-label="<?php echo esc_attr( $starter_footer_label ); ?>">
					<p class="m-0 text-small font-semibold uppercase tracking-wider text-muted"><?php echo esc_html_x( 'More', 'footer link group', 'blockstudio-theme' ); ?></p>
					<ul class="m-0 flex list-none flex-col gap-2 p-0">
						<?php foreach ( $starter_footer_more as $starter_footer_item ) : ?>
							<li><a class="font-semibold text-contrast" href="<?php echo esc_url( $starter_footer_item['url'] ); ?>"<?php echo $starter_footer_item['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $starter_footer_item['label'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<div class="mx-auto flex max-w-wide flex-col gap-m px-m py-xl md:flex-row md:items-start md:justify-between">
			<div class="flex flex-col gap-2">
				<div class="text-large font-bold text-contrast"><?php bs_render_block( [ 'name' => 'starter/brand' ] ); ?></div>
				<?php if ( '' !== $starter_footer_tagline && 'statement' !== $starter_footer_layout ) : ?>
					<p class="m-0 max-w-[32rem] text-muted"><?php echo esc_html( $starter_footer_tagline ); ?></p>
				<?php endif; ?>
			</div>

			<?php if ( $starter_footer_items ) : ?>
				<nav aria-label="<?php echo esc_attr( $starter_footer_label ); ?>">
					<ul class="m-0 flex list-none flex-wrap gap-x-m gap-y-2 p-0">
						<?php foreach ( $starter_footer_items as $starter_footer_item ) : ?>
							<li><a class="font-semibold text-contrast" href="<?php echo esc_url( $starter_footer_item['url'] ); ?>"<?php echo $starter_footer_item['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $starter_footer_item['label'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="mx-auto flex max-w-wide flex-wrap gap-x-m gap-y-2 border-0 border-t border-solid border-line px-m py-s text-small text-muted">
		<p class="m-0">&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
		<?php if ( '' !== $starter_footer_privacy ) : ?>
			<p class="m-0"><?php echo wp_kses_post( $starter_footer_privacy ); ?></p>
		<?php endif; ?>
	</div>
</div>
