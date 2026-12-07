<?php
/**
 * Starter/author-intro: the person behind an author archive.
 *
 * A person, not a username: avatar, display name, biography (Users >
 * Profile > Biographical Info), then what a reader weighs before reading
 * on: how many posts, writing here since when, and their own website. An
 * author without a biography still gets a sentence that reads as a person.
 * The first-post date is one cached query (Starter\Archives).
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_author = get_queried_object();

if ( ! $starter_author instanceof WP_User ) {
	return;
}

$starter_author_bio   = trim( (string) get_the_author_meta( 'description', $starter_author->ID ) );
$starter_author_url   = (string) $starter_author->user_url;
$starter_author_query = $GLOBALS['wp_query'] ?? null;
$starter_author_count = $starter_author_query instanceof WP_Query ? (int) $starter_author_query->found_posts : 0;
$starter_author_since = \Starter\Archives\first_post_time( $starter_author->ID );
$starter_author_host  = '' === $starter_author_url ? '' : (string) wp_parse_url( $starter_author_url, PHP_URL_HOST );
?>
<header useBlockProps class="starter-author-intro flex flex-col items-start gap-m sm:flex-row">
	<?php echo wp_kses_post( (string) get_avatar( $starter_author->ID, 120, '', '', [ 'class' => 'shrink-0 rounded-full' ] ) ); ?>
	<div class="flex min-w-0 flex-col gap-2">
		<p class="m-0 text-small font-semibold uppercase tracking-wide text-muted"><?php echo esc_html_x( 'Author', 'author archive label', 'blockstudio-theme' ); ?></p>
		<h1 class="m-0"><?php echo esc_html( $starter_author->display_name ); ?></h1>
		<?php if ( '' !== $starter_author_bio ) : ?>
			<div class="starter-author-bio text-large [&>p]:m-0"><?php echo wp_kses_post( wpautop( $starter_author_bio ) ); ?></div>
		<?php else : ?>
			<p class="m-0 text-large text-muted">
				<?php
				/* translators: %s: author's name. */
				echo esc_html( sprintf( __( 'Everything %s has written here, newest first.', 'blockstudio-theme' ), $starter_author->display_name ) );
				?>
			</p>
		<?php endif; ?>
		<p class="starter-author-facts m-0 flex flex-wrap gap-x-m gap-y-1 text-small text-muted">
			<?php if ( $starter_author_count ) : ?>
				<span>
					<?php
					/* translators: %s: number of posts. */
					echo esc_html( sprintf( _n( '%s post', '%s posts', $starter_author_count, 'blockstudio-theme' ), number_format_i18n( $starter_author_count ) ) );
					?>
				</span>
			<?php endif; ?>
			<?php if ( $starter_author_since ) : ?>
				<span>
					<?php
					/* translators: %s: a month and year. */
					echo esc_html( sprintf( __( 'Writing here since %s', 'blockstudio-theme' ), (string) wp_date( _x( 'F Y', 'monthly archives date format', 'blockstudio-theme' ), $starter_author_since ) ) );
					?>
				</span>
			<?php endif; ?>
			<?php if ( '' !== $starter_author_host ) : ?>
				<a class="text-muted" href="<?php echo esc_url( $starter_author_url ); ?>" rel="me"><?php echo esc_html( $starter_author_host ); ?></a>
			<?php endif; ?>
		</p>
	</div>
</header>
