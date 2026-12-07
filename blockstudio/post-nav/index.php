<?php
/**
 * Starter/post-nav: the previous and next post, by date.
 *
 * A block rather than core/post-navigation-link inside a group, because a
 * template's markup cannot make a group render as <nav> (the parser keeps
 * `tagName` only for main, header, footer, article and aside). Prints
 * nothing when the post has no neighbours, and only the side that exists
 * otherwise. Posts only; pages have no order to walk.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_singular( 'post' ) ) {
	return;
}

// VIP's sniff predates core caching these: on the WordPress this theme
// requires, the adjacent post query is stored in the object cache
// (get_adjacent_post() in wp-includes/link-template.php).
$starter_nav_prev = get_previous_post(); // phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.get_adjacent_post_get_previous_post -- cached by core, see above.
$starter_nav_next = get_next_post(); // phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.get_adjacent_post_get_next_post -- cached by core, see above.

if ( ! $starter_nav_prev instanceof WP_Post && ! $starter_nav_next instanceof WP_Post ) {
	return;
}
?>
<nav useBlockProps class="starter-post-nav grid gap-s border-0 border-t border-solid border-line pt-m md:grid-cols-2" aria-label="<?php esc_attr_e( 'Posts', 'blockstudio-theme' ); ?>">
	<?php if ( $starter_nav_prev instanceof WP_Post ) : ?>
		<a class="flex flex-col gap-1 no-underline" href="<?php echo esc_url( (string) get_permalink( $starter_nav_prev ) ); ?>" rel="prev">
			<span class="text-small text-muted"><?php esc_html_e( 'Previous post', 'blockstudio-theme' ); ?></span>
			<span class="font-semibold underline"><?php echo esc_html( get_the_title( $starter_nav_prev ) ); ?></span>
		</a>
	<?php endif; ?>
	<?php if ( $starter_nav_next instanceof WP_Post ) : ?>
		<a class="flex flex-col gap-1 no-underline md:col-start-2 md:text-right" href="<?php echo esc_url( (string) get_permalink( $starter_nav_next ) ); ?>" rel="next">
			<span class="text-small text-muted"><?php esc_html_e( 'Next post', 'blockstudio-theme' ); ?></span>
			<span class="font-semibold underline"><?php echo esc_html( get_the_title( $starter_nav_next ) ); ?></span>
		</a>
	<?php endif; ?>
</nav>
