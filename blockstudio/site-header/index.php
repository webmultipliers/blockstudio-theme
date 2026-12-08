<?php
/**
 * Starter/site-header: brand, primary navigation, an action, the colour
 * scheme switch, in one of three layouts.
 *
 * - bar: brand left, links and action right.
 * - centred: brand centred over a row of links (from lg up).
 * - minimal: brand and a Menu button at every width; the links live only
 *   in the menu.
 *
 * The menu is a <details> disclosure, which opens and closes without
 * JavaScript. script.js only adds what a disclosure cannot do by itself:
 * Escape closes it and returns focus to the button. The action button stays
 * on screen at every width, beside the Menu button on phones: a site whose
 * header carries an action has made it the one thing to do. Links come from
 * inc/nav.php, so they appear as their pages are published. Layout classes
 * are literal ternaries, so Blockstudio's PHPStan checks every one.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_header_items  = \Starter\Nav\menu( 'primary' );
$starter_header_layout = \Starter\Blocks\text( $a, 'layout' );
$starter_header_layout = in_array( $starter_header_layout, [ 'bar', 'centred', 'minimal' ], true ) ? $starter_header_layout : 'bar';
$starter_header_action = \Starter\Blocks\link_value( $a, 'action' );
$starter_header_label  = \Starter\Blocks\text( $a, 'label' );
$starter_header_label  = '' !== $starter_header_label ? $starter_header_label : __( 'Main', 'blockstudio-theme' );
$starter_header_inline = $starter_header_items && 'minimal' !== $starter_header_layout;
$starter_header_menu   = $starter_header_items || ( $starter_header_action && 'minimal' === $starter_header_layout );
?>
<div useBlockProps class="starter-header relative border-0 border-b border-solid border-line bg-base" data-layout="<?php echo esc_attr( $starter_header_layout ); ?>" data-wp-interactive="starter/site-header">
	<div class="<?php echo 'centred' === $starter_header_layout ? 'mx-auto flex min-h-16 max-w-wide items-center gap-s px-m lg:flex-col lg:flex-wrap lg:gap-0 lg:py-s' : 'mx-auto flex min-h-16 max-w-wide items-center gap-s px-m'; ?>">
		<div class="text-large font-bold text-contrast"><?php bs_render_block( [ 'name' => 'starter/brand' ] ); ?></div>

		<?php if ( $starter_header_inline ) : ?>
			<div class="<?php echo 'centred' === $starter_header_layout ? 'hidden w-full items-center justify-center gap-s border-0 border-t border-solid border-line pt-xs lg:mt-xs lg:flex' : 'ml-auto hidden items-center gap-s lg:flex'; ?>">
				<nav aria-label="<?php echo esc_attr( $starter_header_label ); ?>">
					<ul class="m-0 flex list-none items-center gap-1 p-0">
						<?php foreach ( $starter_header_items as $starter_header_item ) : ?>
							<li><a class="rounded-md px-3 py-2 font-semibold text-contrast no-underline hover:bg-surface aria-[current=page]:text-primary" href="<?php echo esc_url( $starter_header_item['url'] ); ?>"<?php echo $starter_header_item['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $starter_header_item['label'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
				<?php if ( $starter_header_action ) : ?>
					<a data-header-action class="wp-element-button" href="<?php echo esc_url( $starter_header_action['url'] ); ?>"<?php echo $starter_header_action['blank'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $starter_header_action['label'] ); ?></a>
				<?php endif; ?>
				<?php bs_render_block( [ 'name' => 'starter/theme-toggle' ] ); ?>
			</div>
		<?php endif; ?>

		<?php if ( ! $starter_header_inline ) : ?>
			<div class="ml-auto flex items-center gap-s">
				<?php if ( $starter_header_action ) : ?>
					<a data-header-action class="wp-element-button" href="<?php echo esc_url( $starter_header_action['url'] ); ?>"<?php echo $starter_header_action['blank'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $starter_header_action['label'] ); ?></a>
				<?php endif; ?>
				<div class="<?php echo $starter_header_menu ? 'hidden lg:block' : ''; ?>">
					<?php bs_render_block( [ 'name' => 'starter/theme-toggle' ] ); ?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( $starter_header_action && $starter_header_inline ) : ?>
			<a data-header-action class="wp-element-button ml-auto shrink-0 px-3! py-2! text-small! lg:hidden" href="<?php echo esc_url( $starter_header_action['url'] ); ?>"<?php echo $starter_header_action['blank'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( $starter_header_action['label'] ); ?></a>
		<?php endif; ?>

		<?php if ( $starter_header_menu ) : ?>
			<details class="<?php echo 'minimal' === $starter_header_layout ? 'starter-menu' : ( $starter_header_action ? 'starter-menu lg:hidden' : 'starter-menu ml-auto lg:hidden' ); ?>" data-wp-on-document--keydown="actions.closeOnEscape">
				<summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-md px-3 font-semibold hover:bg-surface"><?php esc_html_e( 'Menu', 'blockstudio-theme' ); ?></summary>
				<nav class="absolute inset-x-0 z-10 border-0 border-b border-solid border-line bg-base px-m pb-m shadow-md" aria-label="<?php echo esc_attr( $starter_header_label ); ?>">
					<ul class="m-0 mx-auto flex max-w-wide list-none flex-col p-0">
						<?php foreach ( $starter_header_items as $starter_header_item ) : ?>
							<li><a class="flex min-h-12 items-center border-0 border-b border-solid border-line text-large font-semibold text-contrast no-underline aria-[current=page]:text-primary" href="<?php echo esc_url( $starter_header_item['url'] ); ?>"<?php echo $starter_header_item['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $starter_header_item['label'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
					<div class="mx-auto flex max-w-wide flex-wrap items-center gap-s pt-s">
						<?php bs_render_block( [ 'name' => 'starter/theme-toggle' ] ); ?>
					</div>
				</nav>
			</details>
		<?php endif; ?>
	</div>
</div>
