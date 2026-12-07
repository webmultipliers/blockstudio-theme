<?php
/**
 * Starter/list-intro: one list, many voices.
 *
 * The blog, archives and search share one list (parts/post-list); what
 * changes is this introduction, read from the request:
 *
 * - blog: the posts page's title, or "Latest posts";
 * - category, tag or other term: its name and description;
 * - author: the person first (avatar, display name, biography), never the
 *   username; without a biography, a sentence that still reads as a person;
 * - date: the year, month or day in words, in the site's language;
 * - post type archive: its name;
 * - search: what was searched for and how many results;
 * - a missing page (404): says so, before starter/empty-state offers a way on.
 *
 * That is why the theme has no category, tag, author or date templates:
 * they would be copies of the archive with a different heading. The 404
 * heading lives here too, because words written in a template's markup are
 * never translated.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_intro_title  = '';
$starter_intro_text   = '';
$starter_intro_avatar = 0;
$starter_intro_note   = '';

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
} elseif ( is_author() ) {
	$starter_intro_user = get_queried_object();
	if ( $starter_intro_user instanceof WP_User ) {
		$starter_intro_title  = $starter_intro_user->display_name;
		$starter_intro_text   = (string) get_the_author_meta( 'description', $starter_intro_user->ID );
		$starter_intro_avatar = $starter_intro_user->ID;
		$starter_intro_note   = '' === trim( $starter_intro_text )
			? sprintf(
				/* translators: %s: author's name. */
				__( 'Everything %s has written here, newest first.', 'blockstudio-theme' ),
				$starter_intro_user->display_name
			)
			: '';
	}
} elseif ( is_category() || is_tag() || is_tax() ) {
	$starter_intro_title = single_term_title( '', false );
	$starter_intro_text  = term_description();
} elseif ( is_year() ) {
	/* translators: %s: a year. */
	$starter_intro_title = sprintf( _x( 'Posts from %s', 'yearly archive title', 'blockstudio-theme' ), get_the_date( _x( 'Y', 'yearly archives date format', 'blockstudio-theme' ) ) );
} elseif ( is_month() ) {
	/* translators: %s: a month and year. */
	$starter_intro_title = sprintf( _x( 'Posts from %s', 'monthly archive title', 'blockstudio-theme' ), get_the_date( _x( 'F Y', 'monthly archives date format', 'blockstudio-theme' ) ) );
} elseif ( is_day() ) {
	/* translators: %s: a date. */
	$starter_intro_title = sprintf( _x( 'Posts from %s', 'daily archive title', 'blockstudio-theme' ), get_the_date() );
} elseif ( is_post_type_archive() ) {
	$starter_intro_title = post_type_archive_title( '', false );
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
	<?php if ( $starter_intro_avatar ) : ?>
		<?php echo wp_kses_post( (string) get_avatar( $starter_intro_avatar, 96, '', '', [ 'class' => 'shrink-0 rounded-full' ] ) ); ?>
	<?php endif; ?>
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
