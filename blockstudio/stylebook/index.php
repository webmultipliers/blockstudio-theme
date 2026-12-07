<?php
/**
 * Starter/stylebook: the design system, read back from theme.json.
 *
 * Contrast pairs come from `settings.custom.contrast`; scripts/check.php fails
 * CI on the same pairs, so a failing row here is a failing build there.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_book_json     = wp_json_file_decode( STARTER_PATH . '/theme.json', [ 'associative' => true ] );
$starter_book_json     = is_array( $starter_book_json ) ? $starter_book_json : [];
$starter_book_settings = wp_get_global_settings();
$starter_book_palette  = $starter_book_settings['color']['palette']['theme'] ?? [];
$starter_book_dark     = starter_dark_palette();
$starter_book_sizes    = $starter_book_settings['typography']['fontSizes']['theme'] ?? [];
$starter_book_spacing  = $starter_book_settings['spacing']['spacingSizes']['theme'] ?? [];
$starter_book_radii    = $starter_book_settings['custom']['radius'] ?? [];
$starter_book_shadows  = $starter_book_settings['shadow']['presets']['theme'] ?? [];
$starter_book_report   = starter_contrast_report( $starter_book_json );
?>
<div useBlockProps class="starter-stylebook flex flex-col gap-xl">
	<section class="flex flex-col gap-s" aria-labelledby="stylebook-colour">
		<h2 id="stylebook-colour" class="m-0"><?php esc_html_e( 'Colour', 'blockstudio-theme' ); ?></h2>
		<ul class="m-0 grid list-none gap-s p-0 sm:grid-cols-2 lg:grid-cols-4">
			<?php foreach ( $starter_book_palette as $starter_book_color ) : ?>
				<li class="flex flex-col gap-1">
					<span class="block h-16 rounded-md border border-solid border-line" style="background: var(--wp--preset--color--<?php echo esc_attr( sanitize_key( $starter_book_color['slug'] ) ); ?>)"></span>
					<strong><?php echo esc_html( $starter_book_color['name'] ); ?></strong>
					<code class="text-small"><?php echo esc_html( $starter_book_color['slug'] . ' ' . $starter_book_color['color'] . ( isset( $starter_book_dark[ $starter_book_color['slug'] ] ) ? ' / ' . $starter_book_dark[ $starter_book_color['slug'] ] : '' ) ); ?></code>
				</li>
			<?php endforeach; ?>
		</ul>

		<?php if ( $starter_book_report ) : ?>
			<table class="w-full border-collapse text-small">
				<caption class="text-left"><?php esc_html_e( 'Contrast pairs from theme.json (custom.contrast). CI fails on any row marked Fails.', 'blockstudio-theme' ); ?></caption>
				<thead>
					<tr>
						<th scope="col" class="border-0 border-b border-solid border-line py-2 text-left"><?php esc_html_e( 'Scheme', 'blockstudio-theme' ); ?></th>
						<th scope="col" class="border-0 border-b border-solid border-line py-2 text-left"><?php esc_html_e( 'Text on background', 'blockstudio-theme' ); ?></th>
						<th scope="col" class="border-0 border-b border-solid border-line py-2 text-left"><?php esc_html_e( 'Ratio', 'blockstudio-theme' ); ?></th>
						<th scope="col" class="border-0 border-b border-solid border-line py-2 text-left"><?php esc_html_e( 'Needs', 'blockstudio-theme' ); ?></th>
						<th scope="col" class="border-0 border-b border-solid border-line py-2 text-left"><?php esc_html_e( 'Result', 'blockstudio-theme' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $starter_book_report as $starter_book_row ) : ?>
						<tr>
							<td class="border-0 border-b border-solid border-line py-2"><?php echo esc_html( $starter_book_row['scheme'] ); ?></td>
							<td class="border-0 border-b border-solid border-line py-2"><?php echo esc_html( $starter_book_row['fg'] . ' on ' . $starter_book_row['bg'] ); ?></td>
							<td class="border-0 border-b border-solid border-line py-2"><?php echo esc_html( null === $starter_book_row['ratio'] ? '?' : number_format( $starter_book_row['ratio'], 2 ) . ':1' ); ?></td>
							<td class="border-0 border-b border-solid border-line py-2"><?php echo esc_html( number_format( $starter_book_row['min'], 1 ) . ':1' ); ?></td>
							<td class="border-0 border-b border-solid border-line py-2 font-semibold"><?php echo $starter_book_row['ok'] ? esc_html__( 'Passes', 'blockstudio-theme' ) : esc_html__( 'Fails', 'blockstudio-theme' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</section>

	<section class="flex flex-col gap-s" aria-labelledby="stylebook-type">
		<h2 id="stylebook-type" class="m-0"><?php esc_html_e( 'Type scale', 'blockstudio-theme' ); ?></h2>
		<?php foreach ( array_reverse( $starter_book_sizes ) as $starter_book_size ) : ?>
			<p class="m-0 leading-tight" style="font-size: var(--wp--preset--font-size--<?php echo esc_attr( sanitize_key( $starter_book_size['slug'] ) ); ?>)">
				<?php echo esc_html( $starter_book_size['name'] ); ?>
				<code class="text-small text-muted"><?php echo esc_html( 'text-' . $starter_book_size['slug'] ); ?></code>
			</p>
		<?php endforeach; ?>
	</section>

	<section class="flex flex-col gap-s" aria-labelledby="stylebook-space">
		<h2 id="stylebook-space" class="m-0"><?php esc_html_e( 'Spacing, radii and shadows', 'blockstudio-theme' ); ?></h2>
		<ul class="m-0 flex list-none flex-col gap-2 p-0">
			<?php foreach ( $starter_book_spacing as $starter_book_step ) : ?>
				<li class="flex items-center gap-s">
					<code class="w-24 text-small"><?php echo esc_html( 'p-' . $starter_book_step['slug'] ); ?></code>
					<span class="block h-4 bg-primary" style="width: var(--wp--preset--spacing--<?php echo esc_attr( sanitize_key( $starter_book_step['slug'] ) ); ?>)"></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<ul class="m-0 flex list-none flex-wrap gap-m p-0">
			<?php foreach ( array_keys( $starter_book_radii ) as $starter_book_radius ) : ?>
				<li class="flex size-24 items-center justify-center border border-solid border-line bg-surface text-small" style="border-radius: var(--wp--custom--radius--<?php echo esc_attr( sanitize_key( (string) $starter_book_radius ) ); ?>)"><code><?php echo esc_html( 'rounded-' . $starter_book_radius ); ?></code></li>
			<?php endforeach; ?>
			<?php foreach ( $starter_book_shadows as $starter_book_shadow ) : ?>
				<li class="flex size-24 items-center justify-center rounded-md bg-base text-small" style="box-shadow: var(--wp--preset--shadow--<?php echo esc_attr( sanitize_key( $starter_book_shadow['slug'] ) ); ?>)"><code><?php echo esc_html( 'shadow-' . $starter_book_shadow['slug'] ); ?></code></li>
			<?php endforeach; ?>
		</ul>
	</section>

	<section class="flex flex-col gap-s" aria-labelledby="stylebook-elements">
		<h2 id="stylebook-elements" class="m-0"><?php esc_html_e( 'Elements', 'blockstudio-theme' ); ?></h2>
		<p class="m-0 flex flex-wrap gap-s">
			<a class="wp-element-button" href="#stylebook-elements"><?php esc_html_e( 'Button', 'blockstudio-theme' ); ?></a>
			<a class="wp-element-button starter-button--outline" href="#stylebook-elements"><?php esc_html_e( 'Outline button', 'blockstudio-theme' ); ?></a>
		</p>
		<p class="m-0"><?php esc_html_e( 'Body text with', 'blockstudio-theme' ); ?> <a href="#stylebook-elements"><?php esc_html_e( 'a link', 'blockstudio-theme' ); ?></a>, <strong><?php esc_html_e( 'bold', 'blockstudio-theme' ); ?></strong>, <em><?php esc_html_e( 'italic', 'blockstudio-theme' ); ?></em> <?php esc_html_e( 'and', 'blockstudio-theme' ); ?> <code>code</code>.</p>
	</section>
</div>
