<?php
/**
 * Starter/site-header: brand, primary navigation, colour scheme switch.
 *
 * Under the lg breakpoint the links fold into a <details> disclosure, which
 * opens and closes without JavaScript. script.js only adds what a disclosure
 * cannot do by itself: Escape closes it and returns focus to the button.
 * Links come from inc/nav.php, so they appear as their pages are published.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_header_items  = \Starter\Nav\menu( 'primary' );
$starter_header_toggle = $starter_header_items ? 'hidden lg:block' : 'ml-auto';
$starter_header_link   = 'rounded-md px-3 py-2 font-semibold text-contrast no-underline hover:bg-surface aria-[current=page]:text-primary';
?>
<div useBlockProps class="starter-header relative border-0 border-b border-solid border-line bg-base" data-wp-interactive="starter/site-header">
	<div class="mx-auto flex min-h-16 max-w-wide items-center gap-s px-m">
		<?php bs_render_block( [ 'name' => 'starter/brand' ] ); ?>

		<?php if ( $starter_header_items ) : ?>
			<nav class="ml-auto hidden lg:block" aria-label="<?php esc_attr_e( 'Main', 'blockstudio-theme' ); ?>">
				<ul class="m-0 flex list-none items-center gap-1 p-0">
					<?php foreach ( $starter_header_items as $starter_header_item ) : ?>
						<li><a class="<?php echo esc_attr( $starter_header_link ); ?>" href="<?php echo esc_url( $starter_header_item['url'] ); ?>"<?php echo $starter_header_item['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $starter_header_item['label'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>

		<div class="<?php echo esc_attr( $starter_header_toggle ); ?>">
			<?php bs_render_block( [ 'name' => 'starter/theme-toggle' ] ); ?>
		</div>

		<?php if ( $starter_header_items ) : ?>
			<details class="starter-menu ml-auto lg:hidden" data-wp-on-document--keydown="actions.closeOnEscape">
				<summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-md px-3 font-semibold hover:bg-surface"><?php esc_html_e( 'Menu', 'blockstudio-theme' ); ?></summary>
				<nav class="absolute inset-x-0 z-10 border-0 border-b border-solid border-line bg-base px-m pb-m shadow-md" aria-label="<?php esc_attr_e( 'Main', 'blockstudio-theme' ); ?>">
					<ul class="m-0 flex list-none flex-col p-0">
						<?php foreach ( $starter_header_items as $starter_header_item ) : ?>
							<li><a class="flex min-h-12 items-center border-0 border-b border-solid border-line text-large font-semibold text-contrast no-underline aria-[current=page]:text-primary" href="<?php echo esc_url( $starter_header_item['url'] ); ?>"<?php echo $starter_header_item['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $starter_header_item['label'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
					<div class="pt-s">
						<?php bs_render_block( [ 'name' => 'starter/theme-toggle' ] ); ?>
					</div>
				</nav>
			</details>
		<?php endif; ?>
	</div>
</div>
