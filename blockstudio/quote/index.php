<?php
/**
 * Starter/quote: one quotation, large, with its source.
 *
 * Renders nothing without the quote, so an empty block never prints an
 * empty frame. The quotation mark is decoration in the accent colour.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_quote_text = \Starter\Blocks\text( $a, 'quote' );
$starter_quote_name = \Starter\Blocks\text( $a, 'name' );
$starter_quote_role = \Starter\Blocks\text( $a, 'role' );
?>
<?php if ( '' !== $starter_quote_text ) : ?>
	<figure useBlockProps class="starter-quote m-0 flex flex-col gap-s">
		<span class="font-display text-huge leading-none text-accent" aria-hidden="true">&ldquo;</span>
		<blockquote class="m-0 border-0 p-0">
			<p class="m-0 font-display text-x-large leading-snug text-balance"><?php echo esc_html( $starter_quote_text ); ?></p>
		</blockquote>
		<?php if ( '' !== $starter_quote_name ) : ?>
			<figcaption class="flex flex-col">
				<span class="font-semibold"><?php echo esc_html( $starter_quote_name ); ?></span>
				<?php if ( '' !== $starter_quote_role ) : ?>
					<span class="text-small text-muted"><?php echo esc_html( $starter_quote_role ); ?></span>
				<?php endif; ?>
			</figcaption>
		<?php endif; ?>
	</figure>
<?php endif; ?>
