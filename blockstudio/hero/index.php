<?php
/**
 * Starter/hero: heading, text, up to two links.
 *
 * Links are `.wp-element-button`, so they take theme.json's button styles and
 * look like core buttons. A link with no URL is left out.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_hero_tag   = 'h2' === $a['level'] ? 'h2' : 'h1';
$starter_hero_links = [];

foreach ( [ 'primary', 'secondary' ] as $starter_hero_key ) {
	$starter_hero_link = $a[ $starter_hero_key ] ?? null;

	if ( is_array( $starter_hero_link ) && ! empty( $starter_hero_link['url'] ) ) {
		$starter_hero_links[ $starter_hero_key ] = [
			'url'   => (string) $starter_hero_link['url'],
			'label' => (string) ( $starter_hero_link['title'] ?? '' ),
			'blank' => ! empty( $starter_hero_link['opensInNewTab'] ),
		];
	}
}
?>
<div useBlockProps class="starter-hero flex flex-col items-start gap-m py-l">
	<<?php echo tag_escape( $starter_hero_tag ); ?> class="m-0 max-w-[20ch] text-huge"><?php echo esc_html( $a['heading'] ); ?></<?php echo tag_escape( $starter_hero_tag ); ?>>

	<?php if ( '' !== trim( $a['text'] ) ) : ?>
		<p class="m-0 max-w-[60ch] text-large text-muted"><?php echo esc_html( $a['text'] ); ?></p>
	<?php endif; ?>

	<?php if ( $starter_hero_links ) : ?>
		<div class="flex flex-wrap gap-s">
			<?php foreach ( $starter_hero_links as $starter_hero_key => $starter_hero_link ) : ?>
				<a class="wp-element-button<?php echo 'secondary' === $starter_hero_key ? ' starter-button--outline' : ''; ?>" href="<?php echo esc_url( $starter_hero_link['url'] ); ?>"<?php echo $starter_hero_link['blank'] ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo esc_html( '' !== $starter_hero_link['label'] ? $starter_hero_link['label'] : $starter_hero_link['url'] ); ?></a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
