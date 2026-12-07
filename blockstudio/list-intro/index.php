<?php
/**
 * Starter/list-intro: one list, many voices.
 *
 * The blog, search and post type archives share one list
 * (parts/post-list) and this introduction, read from the request:
 *
 * - blog: the posts page's title, or "Latest posts";
 * - post type archive: its name;
 * - search: what was searched for and how many results;
 * - a missing page (404): says so, before starter/empty-state offers a way on;
 * - a post format archive (/type/aside/), or any other archive a site
 *   routes to `archive`: core's title and description.
 *
 * Authors, hierarchical terms, flat terms and dates are different visits
 * and have their own templates and introductions (inc/archives.php). The
 * 404 heading lives here because words written in a template's markup are
 * never translated.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_intro_title = '';
$starter_intro_text  = '';
$starter_intro_note  = '';

if ( is_404() ) {
	$starter_intro_title = __( 'Page not found', 'blockstudio-theme' );
	$starter_intro_note  = __( 'The page you asked for is not here. It may have moved, or the address may be mistyped.', 'blockstudio-theme' );
} elseif ( is_search() ) {
	$starter_intro_query = $GLOBALS['wp_query'] ?? null;
	$starter_intro_found = $starter_intro_query instanceof WP_Query ? $starter_intro_query->found_posts : 0;
	/* translators: %s: the search terms. */
	$starter_intro_title = sprintf( __( 'Results for “%s”', 'blockstudio-theme' ), get_search_query() );
	if ( $starter_intro_found ) {
		/* translators: %s: number of results. */
		$starter_intro_note = sprintf( _n( '%s result', '%s results', $starter_intro_found, 'blockstudio-theme' ), number_format_i18n( $starter_intro_found ) );
	}
} elseif ( is_post_type_archive() ) {
	$starter_intro_title = post_type_archive_title( '', false );
} elseif ( is_archive() ) {
	// Post format archives, and any archive a site sends here.
	$starter_intro_title = wp_strip_all_tags( get_the_archive_title() );
	$starter_intro_text  = get_the_archive_description();
} elseif ( is_home() ) {
	$starter_intro_page  = get_option( 'page_for_posts' );
	$starter_intro_page  = is_numeric( $starter_intro_page ) ? (int) $starter_intro_page : 0;
	$starter_intro_title = $starter_intro_page ? get_the_title( $starter_intro_page ) : __( 'Latest posts', 'blockstudio-theme' );
}

if ( '' === trim( (string) $starter_intro_title ) ) {
	$starter_intro_title = __( 'Posts', 'blockstudio-theme' );
}
?>
<header useBlockProps class="starter-list-intro flex items-start gap-m">
	<div class="flex min-w-0 flex-col gap-2">
		<h1 class="m-0"><?php echo esc_html( (string) $starter_intro_title ); ?></h1>
		<?php if ( '' !== trim( (string) $starter_intro_text ) ) : ?>
			<div class="text-large text-muted [&>p]:m-0"><?php echo wp_kses_post( wpautop( (string) $starter_intro_text ) ); ?></div>
		<?php endif; ?>
		<?php if ( '' !== $starter_intro_note ) : ?>
			<p class="m-0 text-muted"><?php echo esc_html( $starter_intro_note ); ?></p>
		<?php endif; ?>
	</div>
</header>
