<?php
/**
 * Starter/post-meta: date, author, Pinned, categories; or the tags.
 *
 * Reads the current post, which core/post-template sets for each item of a
 * list and WordPress sets on a single post. The author is the display name,
 * linked to their archive, never the username. A sticky post says "Pinned"
 * in words, not only by sorting first: but only where it is pinned, the blog
 * list, since an archive or search does not lift it. Pages have none of this
 * (templates/page never places it).
 *
 * `context="tags"` prints only the post's tags, for under the content
 * (templates/single), and nothing when it has none. It stands in for
 * core/post-terms there, whose label would be an attribute in the
 * template's markup, and words in a template are never translated.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_meta_id = get_the_ID();

if ( ! $starter_meta_id || 'post' !== get_post_type( $starter_meta_id ) ) {
	return;
}

$starter_meta_context   = \Starter\Blocks\text( $a, 'context' );
$starter_meta_tags_only = 'tags' === $starter_meta_context;
$starter_meta_tags      = $starter_meta_tags_only ? get_the_tags( $starter_meta_id ) : false;

if ( $starter_meta_tags_only && ( ! is_array( $starter_meta_tags ) || ! $starter_meta_tags ) ) {
	return;
}

$starter_meta_list   = 'list' === $starter_meta_context;
$starter_meta_pinned = $starter_meta_list && is_home() && ! is_paged() && is_sticky( $starter_meta_id );
$starter_meta_author = $starter_meta_tags_only ? 0 : (int) get_post_field( 'post_author', $starter_meta_id );
$starter_meta_cats   = $starter_meta_list || $starter_meta_tags_only ? [] : get_the_category( $starter_meta_id );
?>
<p useBlockProps class="starter-post-meta m-0 flex flex-wrap items-center gap-x-s gap-y-1 text-small text-muted">
	<?php if ( is_array( $starter_meta_tags ) ) : ?>
		<span>
			<?php
			printf(
				/* translators: %s: comma-separated tag links. */
				esc_html__( 'Tagged %s', 'blockstudio-theme' ),
				implode( ', ', array_map( static fn ( WP_Term $tag ): string => '<a class="text-muted" href="' . esc_url( (string) get_tag_link( $tag ) ) . '" rel="tag">' . esc_html( $tag->name ) . '</a>', $starter_meta_tags ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each part is escaped as it is built.
			);
			?>
		</span>
	<?php else : ?>
		<?php if ( $starter_meta_pinned ) : ?>
			<span class="rounded-sm bg-primary px-2 py-0.5 font-semibold text-on-primary"><?php esc_html_e( 'Pinned', 'blockstudio-theme' ); ?></span>
		<?php endif; ?>
		<time datetime="<?php echo esc_attr( (string) get_the_date( 'c', $starter_meta_id ) ); ?>"><?php echo esc_html( (string) get_the_date( '', $starter_meta_id ) ); ?></time>
		<?php if ( $starter_meta_author ) : ?>
			<span>
				<?php
				printf(
					/* translators: %s: author's name, linked to their posts. */
					esc_html__( 'by %s', 'blockstudio-theme' ),
					'<a class="text-muted" href="' . esc_url( get_author_posts_url( $starter_meta_author ) ) . '">' . esc_html( get_the_author_meta( 'display_name', $starter_meta_author ) ) . '</a>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped as it is built.
				);
				?>
			</span>
		<?php endif; ?>
		<?php if ( $starter_meta_cats ) : ?>
			<span>
				<?php
				printf(
					/* translators: %s: comma-separated category links. */
					esc_html__( 'in %s', 'blockstudio-theme' ),
					implode( ', ', array_map( static fn ( WP_Term $cat ): string => '<a class="text-muted" href="' . esc_url( (string) get_category_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a>', $starter_meta_cats ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each part is escaped as it is built.
				);
				?>
			</span>
		<?php endif; ?>
	<?php endif; ?>
</p>
