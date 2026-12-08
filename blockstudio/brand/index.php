<?php
/**
 * Starter/brand: the custom logo (Appearance > Editor > Site Identity, or the
 * Customizer) or the site name, linking home.
 *
 * It sets no type and no colour of its own: the name is written in the
 * font, size, weight and colour of the block that renders it, so each
 * site's header decides how its name looks.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_brand_logo = get_theme_mod( 'custom_logo' );
$starter_brand_logo = is_numeric( $starter_brand_logo ) ? (int) $starter_brand_logo : 0;
$starter_brand_name = get_bloginfo( 'name' );
?>
<a useBlockProps class="starter-brand inline-flex min-h-11 items-center gap-2 text-inherit no-underline" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"<?php echo is_front_page() ? ' aria-current="page"' : ''; ?>>
	<?php if ( $starter_brand_logo ) : ?>
		<?php
		echo wp_get_attachment_image(
			$starter_brand_logo,
			'medium',
			false,
			[
				'class'   => 'block h-10 w-auto',
				'alt'     => $starter_brand_name,
				'loading' => 'eager',
			]
		);
		?>
	<?php else : ?>
		<?php echo esc_html( $starter_brand_name ); ?>
	<?php endif; ?>
</a>
