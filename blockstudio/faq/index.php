<?php
/**
 * Starter/faq: each question a native <details>.
 *
 * <details> opens and closes with no script, by mouse or keyboard. A
 * question can be linked to (#what-is-the-first-thing-people-ask; a repeated
 * question gets `-2`, Starter\Blocks\anchor()): the id sits on the answer,
 * not on <details>, because browsers open a closed <details> only when the
 * fragment points inside its hidden content. The answer's scroll margin
 * keeps the question in view above it. The question is an h3
 * inside the summary so the page outline keeps it. Answers allow links,
 * bold and italics only. Questions without text are skipped.
 *
 * Structured data (FAQPage) is the SEO plugin's job, as everywhere else.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_faq_items   = \Starter\Blocks\rows( $a, 'items', 'question' );
$starter_faq_heading = \Starter\Blocks\text( $a, 'heading' );
$starter_faq_kses    = [
	'a'      => [ 'href' => true ],
	'strong' => [],
	'em'     => [],
];
?>
<div useBlockProps class="starter-faq mx-auto flex max-w-content flex-col gap-m">
	<?php if ( '' !== $starter_faq_heading ) : ?>
		<h2 class="m-0"><?php echo esc_html( $starter_faq_heading ); ?></h2>
	<?php endif; ?>

	<?php if ( $starter_faq_items ) : ?>
		<div class="border-0 border-t border-solid border-line">
			<?php foreach ( $starter_faq_items as $starter_faq_item ) : ?>
				<details class="group border-0 border-b border-solid border-line">
					<summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-s py-s [&::-webkit-details-marker]:hidden">
						<h3 class="m-0 text-large"><?php echo esc_html( \Starter\Blocks\text( $starter_faq_item, 'question' ) ); ?></h3>
						<svg class="size-5 shrink-0 text-primary transition-transform group-open:rotate-45" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
					</summary>
					<div id="<?php echo esc_attr( \Starter\Blocks\anchor( \Starter\Blocks\text( $starter_faq_item, 'question' ), 'question' ) ); ?>" class="flex scroll-mt-24 flex-col gap-2 pb-m text-muted [&>p]:m-0"><?php echo wp_kses( wpautop( \Starter\Blocks\text( $starter_faq_item, 'answer' ) ), $starter_faq_kses + [ 'p' => [], 'br' => [] ] ); ?></div>
				</details>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
