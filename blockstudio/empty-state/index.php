<?php
/**
 * Starter/empty-state: nothing to show, said kindly, with a way on.
 *
 * Placed inside core/query-no-results in parts/post-list, and in the 404
 * template. It reads the request, so one block speaks for every case:
 *
 * - a search with no results: names the search (the search template already
 *   shows the form above the list);
 * - a missing page (404): the search form and the way home;
 * - an empty blog or archive: says nothing is published yet.
 *
 * Every case links home, and to the blog when the blog is elsewhere.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_empty_blog = get_option( 'page_for_posts' );
$starter_empty_blog = is_numeric( $starter_empty_blog ) ? (int) $starter_empty_blog : 0;
$starter_empty_blog = $starter_empty_blog && ! is_home() ? (string) get_permalink( $starter_empty_blog ) : '';

if ( is_search() ) {
	/* translators: %s: the search terms. */
	$starter_empty_text = sprintf( __( 'Nothing matched “%s”. Try fewer or different words.', 'blockstudio-theme' ), get_search_query() );
} elseif ( is_404() ) {
	$starter_empty_text = __( 'Try a search, or start again from the home page.', 'blockstudio-theme' );
} else {
	$starter_empty_text = __( 'Nothing has been published here yet.', 'blockstudio-theme' );
}
?>
<div useBlockProps class="starter-empty-state flex flex-col gap-m">
	<p class="m-0 text-large"><?php echo esc_html( $starter_empty_text ); ?></p>

	<?php if ( is_404() ) : ?>
		<?php bs_render_block( [ 'name' => 'starter/search-form' ] ); ?>
	<?php endif; ?>

	<ul class="m-0 flex list-none flex-wrap gap-x-m gap-y-2 p-0">
		<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home page', 'blockstudio-theme' ); ?></a></li>
		<?php if ( '' !== $starter_empty_blog ) : ?>
			<li><a href="<?php echo esc_url( $starter_empty_blog ); ?>"><?php esc_html_e( 'Latest posts', 'blockstudio-theme' ); ?></a></li>
		<?php endif; ?>
	</ul>
</div>
