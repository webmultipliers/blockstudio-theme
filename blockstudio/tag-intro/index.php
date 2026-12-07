<?php
/**
 * Starter/tag-intro: a term that runs across the posts.
 *
 * Tags, and terms of any taxonomy without parents. A flat term has no
 * place in a tree, so its neighbours are the terms that appear on the same
 * posts: "Often with", read from its newest posts and cached
 * (Starter\Archives\related_terms()). Above the name, the taxonomy's own
 * label; below it, the description and how many posts there are.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_tag = get_queried_object();

if ( ! $starter_tag instanceof WP_Term ) {
	return;
}

$starter_tag_label   = \Starter\Archives\taxonomy_label( $starter_tag->taxonomy );
$starter_tag_text    = trim( (string) term_description( $starter_tag->term_id ) );
$starter_tag_query   = $GLOBALS['wp_query'] ?? null;
$starter_tag_count   = $starter_tag_query instanceof WP_Query ? (int) $starter_tag_query->found_posts : 0;
$starter_tag_related = \Starter\Archives\related_terms( $starter_tag );
?>
<header useBlockProps class="starter-tag-intro flex flex-col gap-2">
	<?php if ( '' !== $starter_tag_label ) : ?>
		<p class="m-0 text-small font-semibold uppercase tracking-wide text-muted"><?php echo esc_html( $starter_tag_label ); ?></p>
	<?php endif; ?>
	<h1 class="m-0"><?php echo esc_html( $starter_tag->name ); ?></h1>
	<?php if ( '' !== $starter_tag_text ) : ?>
		<div class="text-large text-muted [&>p]:m-0"><?php echo wp_kses_post( wpautop( $starter_tag_text ) ); ?></div>
	<?php endif; ?>
	<?php if ( $starter_tag_count ) : ?>
		<p class="m-0 text-small text-muted">
			<?php
			/* translators: %s: number of posts. */
			echo esc_html( sprintf( _n( '%s post', '%s posts', $starter_tag_count, 'blockstudio-theme' ), number_format_i18n( $starter_tag_count ) ) );
			?>
		</p>
	<?php endif; ?>
	<?php if ( $starter_tag_related ) : ?>
		<nav class="starter-term-related mt-s flex flex-wrap items-center gap-2" aria-label="<?php echo esc_attr_x( 'Often with', 'related tags', 'blockstudio-theme' ); ?>">
			<p class="m-0 text-small font-semibold"><?php echo esc_html_x( 'Often with', 'related tags', 'blockstudio-theme' ); ?></p>
			<ul class="m-0 flex list-none flex-wrap gap-2 p-0">
				<?php foreach ( $starter_tag_related as $starter_tag_other ) : ?>
					<li><a class="inline-block rounded-full border border-solid border-line px-3 py-1 text-small no-underline hover:border-contrast" href="<?php echo esc_url( \Starter\Archives\term_url( $starter_tag_other ) ); ?>" rel="tag"><?php echo esc_html( $starter_tag_other->name ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endif; ?>
</header>
