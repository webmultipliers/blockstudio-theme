<?php
/**
 * Starter/category-intro: a term that sits in a tree.
 *
 * Categories, and terms of any taxonomy with parents. Above the name, the
 * way up (each parent, linked); below the description, the way on: the
 * terms inside this one, or, for a term with none, the others under the
 * same parent. Without a description, how many posts it holds says what
 * it is. The term lists come from get_terms(), which core caches.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_cat = get_queried_object();

if ( ! $starter_cat instanceof WP_Term ) {
	return;
}

$starter_cat_label     = \Starter\Archives\taxonomy_label( $starter_cat->taxonomy );
$starter_cat_text      = trim( (string) term_description( $starter_cat->term_id ) );
$starter_cat_query     = $GLOBALS['wp_query'] ?? null;
$starter_cat_count     = $starter_cat_query instanceof WP_Query ? (int) $starter_cat_query->found_posts : 0;
$starter_cat_ancestors = array_reverse( get_ancestors( $starter_cat->term_id, $starter_cat->taxonomy, 'taxonomy' ) );
$starter_cat_parent    = $starter_cat->parent ? get_term( $starter_cat->parent, $starter_cat->taxonomy ) : null;

$starter_cat_children = get_terms(
	[
		'taxonomy'   => $starter_cat->taxonomy,
		'parent'     => $starter_cat->term_id,
		'hide_empty' => true,
		'number'     => 24,
	]
);
$starter_cat_children = is_array( $starter_cat_children ) ? $starter_cat_children : [];
$starter_cat_heading  = '';

if ( $starter_cat_children ) {
	/* translators: %s: a category or other term name. */
	$starter_cat_heading = sprintf( __( 'Inside %s', 'blockstudio-theme' ), $starter_cat->name );
} elseif ( $starter_cat_parent instanceof WP_Term ) {
	$starter_cat_children = get_terms(
		[
			'taxonomy'   => $starter_cat->taxonomy,
			'parent'     => $starter_cat_parent->term_id,
			'hide_empty' => true,
			'number'     => 25,
		]
	);
	// Leaves this term out here rather than with `exclude`, which VIP flags.
	$starter_cat_children = is_array( $starter_cat_children ) ? array_slice( array_filter( $starter_cat_children, static fn ( WP_Term $other ): bool => $other->term_id !== $starter_cat->term_id ), 0, 24 ) : [];
	/* translators: %s: the parent category or term name. */
	$starter_cat_heading = sprintf( __( 'More in %s', 'blockstudio-theme' ), $starter_cat_parent->name );
}
?>
<header useBlockProps class="starter-category-intro flex flex-col gap-2">
	<?php if ( $starter_cat_ancestors ) : ?>
		<nav class="starter-term-trail text-small" aria-label="<?php echo esc_attr_x( 'Parents', 'parent terms navigation', 'blockstudio-theme' ); ?>">
			<ol class="m-0 flex list-none flex-wrap gap-x-2 p-0">
				<?php foreach ( $starter_cat_ancestors as $starter_cat_ancestor_id ) : ?>
					<?php $starter_cat_ancestor = get_term( (int) $starter_cat_ancestor_id, $starter_cat->taxonomy ); ?>
					<?php if ( $starter_cat_ancestor instanceof WP_Term ) : ?>
						<li class="flex gap-2"><a href="<?php echo esc_url( \Starter\Archives\term_url( $starter_cat_ancestor ) ); ?>"><?php echo esc_html( $starter_cat_ancestor->name ); ?></a><span class="text-muted" aria-hidden="true">/</span></li>
					<?php endif; ?>
				<?php endforeach; ?>
			</ol>
		</nav>
	<?php elseif ( '' !== $starter_cat_label ) : ?>
		<p class="m-0 text-small font-semibold uppercase tracking-wide text-muted"><?php echo esc_html( $starter_cat_label ); ?></p>
	<?php endif; ?>
	<h1 class="m-0"><?php echo esc_html( $starter_cat->name ); ?></h1>
	<?php if ( '' !== $starter_cat_text ) : ?>
		<div class="text-large text-muted [&>p]:m-0"><?php echo wp_kses_post( wpautop( $starter_cat_text ) ); ?></div>
	<?php elseif ( $starter_cat_count ) : ?>
		<p class="m-0 text-large text-muted">
			<?php
			/* translators: 1: number of posts, 2: a category or other term name. */
			echo esc_html( sprintf( _n( '%1$s post filed under %2$s.', '%1$s posts filed under %2$s.', $starter_cat_count, 'blockstudio-theme' ), number_format_i18n( $starter_cat_count ), $starter_cat->name ) );
			?>
		</p>
	<?php endif; ?>
	<?php if ( $starter_cat_children ) : ?>
		<nav class="starter-term-children mt-s flex flex-col gap-2" aria-label="<?php echo esc_attr( $starter_cat_heading ); ?>">
			<p class="m-0 text-small font-semibold"><?php echo esc_html( $starter_cat_heading ); ?></p>
			<ul class="m-0 flex list-none flex-wrap gap-2 p-0">
				<?php foreach ( $starter_cat_children as $starter_cat_child ) : ?>
					<li><a class="inline-block rounded-full border border-solid border-line px-3 py-1 text-small no-underline hover:border-contrast" href="<?php echo esc_url( \Starter\Archives\term_url( $starter_cat_child ) ); ?>"><?php echo esc_html( $starter_cat_child->name ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endif; ?>
</header>
