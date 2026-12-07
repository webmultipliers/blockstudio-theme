<?php
/**
 * Starter/attachment: the file an attachment page is about.
 *
 * WordPress turns attachment pages off on new installs
 * (`wp_attachment_pages_enabled`) and sends their URLs to the file. A site
 * that turns them back on, or was installed before 6.4, gets this: the image
 * at a large size or a link to the file, the caption, the description, the
 * file's type, size and dimensions, and a link back to the post it was
 * uploaded to. Core has no block for any of these on an attachment.
 *
 * @package blockstudio-theme
 */

defined( 'ABSPATH' ) || exit;

$starter_file_id = get_the_ID();

if ( ! is_attachment() || ! $starter_file_id ) {
	return;
}

$starter_file_url     = (string) wp_get_attachment_url( $starter_file_id );
$starter_file_image   = wp_attachment_is_image( $starter_file_id );
$starter_file_caption = (string) wp_get_attachment_caption( $starter_file_id );
$starter_file_text    = (string) get_post_field( 'post_content', $starter_file_id );
$starter_file_parent  = (int) wp_get_post_parent_id( $starter_file_id );
$starter_file_meta    = wp_get_attachment_metadata( $starter_file_id );
$starter_file_path    = get_attached_file( $starter_file_id );
$starter_file_type    = (string) get_post_mime_type( $starter_file_id );
$starter_file_bytes   = is_array( $starter_file_meta ) && isset( $starter_file_meta['filesize'] ) ? (int) $starter_file_meta['filesize'] : 0;

if ( ! $starter_file_bytes && is_string( $starter_file_path ) && is_readable( $starter_file_path ) ) {
	$starter_file_bytes = (int) wp_filesize( $starter_file_path );
}

$starter_file_details = [];

if ( '' !== $starter_file_type ) {
	$starter_file_details[ __( 'Type', 'blockstudio-theme' ) ] = $starter_file_type;
}

if ( $starter_file_bytes ) {
	$starter_file_details[ __( 'Size', 'blockstudio-theme' ) ] = size_format( $starter_file_bytes );
}

if ( is_array( $starter_file_meta ) && ! empty( $starter_file_meta['width'] ) && ! empty( $starter_file_meta['height'] ) ) {
	$starter_file_details[ __( 'Dimensions', 'blockstudio-theme' ) ] = sprintf(
		/* translators: 1: width in pixels, 2: height in pixels. */
		__( '%1$d × %2$d pixels', 'blockstudio-theme' ),
		(int) $starter_file_meta['width'],
		(int) $starter_file_meta['height']
	);
}
?>
<div useBlockProps class="starter-attachment flex flex-col gap-m">
	<figure class="m-0 flex flex-col gap-2">
		<?php if ( $starter_file_image ) : ?>
			<a href="<?php echo esc_url( $starter_file_url ); ?>">
				<?php echo wp_get_attachment_image( $starter_file_id, 'large', false, [ 'class' => 'block h-auto max-w-full rounded-md' ] ); ?>
			</a>
		<?php else : ?>
			<a class="wp-element-button self-start" href="<?php echo esc_url( $starter_file_url ); ?>" download>
				<?php
				/* translators: %s: file name. */
				echo esc_html( sprintf( __( 'Download %s', 'blockstudio-theme' ), wp_basename( $starter_file_url ) ) );
				?>
			</a>
		<?php endif; ?>
		<?php if ( '' !== $starter_file_caption ) : ?>
			<figcaption class="text-small text-muted"><?php echo wp_kses_post( $starter_file_caption ); ?></figcaption>
		<?php endif; ?>
	</figure>

	<?php if ( '' !== trim( $starter_file_text ) ) : ?>
		<div class="flex flex-col gap-s"><?php echo wp_kses_post( wpautop( $starter_file_text ) ); ?></div>
	<?php endif; ?>

	<?php if ( $starter_file_details ) : ?>
		<dl class="m-0 grid grid-cols-[auto_1fr] gap-x-m gap-y-1 text-small">
			<?php foreach ( $starter_file_details as $starter_file_label => $starter_file_value ) : ?>
				<dt class="font-semibold"><?php echo esc_html( $starter_file_label ); ?></dt>
				<dd class="m-0"><?php echo esc_html( $starter_file_value ); ?></dd>
			<?php endforeach; ?>
		</dl>
	<?php endif; ?>

	<?php if ( $starter_file_parent ) : ?>
		<p class="m-0">
			<a href="<?php echo esc_url( (string) get_permalink( $starter_file_parent ) ); ?>">
				<?php
				/* translators: %s: title of the post the file was uploaded to. */
				echo esc_html( sprintf( __( 'Back to “%s”', 'blockstudio-theme' ), get_the_title( $starter_file_parent ) ) );
				?>
			</a>
		</p>
	<?php endif; ?>
</div>
