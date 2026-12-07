<?php
/**
 * Starter/faq: each question a native <details>, from Word Ricochet's FAQ.
 *
 * <details> opens and closes with no script, by mouse or keyboard, and the
 * browser opens one whose id is in the URL fragment, so an answer can be
 * linked to (#what-is-the-first-thing-people-ask). The question is an h3
 * inside the summary so the page outline keeps it. Answers allow links,
 * bold and italics only. Questions without text are skipped.
 *
 * Structured data (FAQPage) is the SEO plugin's job, as everywhere else.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_faq_items = array_filter(
	$a['items'],
	static fn ( array $item ): bool => '' !== trim( $item['question'] )
);
$starter_faq_kses  = [
	'a'      => [ 'href' => true ],
	'strong' => [],
	'em'     => [],
];
?>
<div useBlockProps class="starter-faq mx-auto flex max-w-content flex-col gap-m">
	<?php if ( '' !== trim( $a['heading'] ) ) : ?>
		<h2 class="m-0"><?php echo esc_html( $a['heading'] ); ?></h2>
	<?php endif; ?>

	<?php if ( $starter_faq_items ) : ?>
		<div class="border-0 border-t border-solid border-line">
			<?php foreach ( $starter_faq_items as $starter_faq_item ) : ?>
				<details id="<?php echo esc_attr( sanitize_title( $starter_faq_item['question'] ) ); ?>" class="group border-0 border-b border-solid border-line">
					<summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-s py-s [&::-webkit-details-marker]:hidden">
						<h3 class="m-0 text-large"><?php echo esc_html( $starter_faq_item['question'] ); ?></h3>
						<svg class="size-5 shrink-0 text-primary transition-transform group-open:rotate-45" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
					</summary>
					<div class="flex flex-col gap-2 pb-m text-muted [&>p]:m-0"><?php echo wp_kses( wpautop( $starter_faq_item['answer'] ), $starter_faq_kses + [ 'p' => [], 'br' => [] ] ); ?></div>
				</details>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
