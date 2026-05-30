<?php
/**
 * Content Card Block
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

$acf_block = new Impulse\ACF_Block( $block, $wp_block, $context );

// InnerBlocks templating.
$allowed_blocks = get_allowed_content_blocks();
$template       = array(
	array(
		'core/heading',
		array(
			'placeholder' => 'Nisi ut mauris mauris',
			'level'       => 2,
			'fontSize'    => 't5',
		),
	),
	array(
		'core/paragraph',
		array(
			'placeholder' => 'Massa vel sapien pellentesque vulputate lectus. Ut semper sit morbi tempus porta elementum. Ut semper sit morbi tempus porta elementum.',
		),
	),
);

$media_type         = get_field( 'media_type' ) ?: 'image';
$icon_type          = get_field( 'icon_type' ) ?: 'icon_font';
$icon               = get_field( 'icon' ) ?? '';
$image              = get_field( 'image' ) ?? 0;
$show_icon_bg_color = get_field( 'show_icon_bg_color' ) ?? false;
$display            = get_field( 'display' ) ?? 'default';
$video_source       = get_field( 'video_source' ) ?? 'hosted';
$video              = get_field( 'video' ) ?? '';

// Set block classes.
$block_classes  = 'block-content-card';
$block_classes .= $acf_block->get_settings_classes( true );

if ( 'icon' === $media_type && $show_icon_bg_color ) {
	$block_classes .= ' block-content-card--show-icon-bg-color';
}
$block_classes .= ' block-content-card--display-' . $display;
$unique_id      = wp_unique_id();
?>

<div class="<?= esc_attr( $block_classes ); ?>" id="<?= esc_attr( $acf_block->get_id() ); ?>">
	<?php if ( 'image' === $media_type && ( ! empty( $image ) || $acf_block->is_preview ) ) : ?>
		<figure class="block-content-card__img-container">
			<?php
			if ( $acf_block->is_preview ) {
				echo imp_get_placeholder_img( '', '3/2' );
			} else {
				echo wp_get_attachment_image(
					$image,
					'3x2-md',
					false,
					array(
						'class' => 'block-content-card__img',
					)
				);
				if ( ! empty( $video ) ) {
					get_component(
						'video-control',
						array(
							'hover_text' => false,
							'sr_text'    => __( 'Play Video', 'impulse' ),
							'atts'       => array(
								'data-micromodal-trigger' => 'modal-' . $unique_id,
							),
						)
					);

					get_component(
						'video-lightbox',
						array(
							'video_source' => $video_source,
							'video_url'    => $video,
							'id'           => 'modal-' . $unique_id,
						)
					);
				}
			}
			?>
		</figure>
	<?php endif; ?>
	<div class="block-content-card__content cms">
		<?php if ( 'icon' === $media_type && 'image' === $icon_type && ! empty( $image ) ) : ?>
			<div class="block-content-card__icon block-content-card__icon--has-image" data-theme="dark">
				<?php
				echo wp_get_attachment_image(
					$image,
					'medium',
					false,
					array(
						'class' => 'block-content-card__icon-img',
					)
				);
				?>
			</div>
		<?php elseif ( 'icon' === $media_type && 'icon_font' === $icon_type && ! empty( $icon ) ) : ?>
			<div class="block-content-card__icon" data-theme="dark">
				<span class="icon-<?= esc_attr( $icon ); ?>"></span>
			</div>
		<?php endif; ?>
		<InnerBlocks
			template="<?= esc_attr( $acf_block->format_template( $template ) ); ?>"
			allowedBlocks="<?= esc_attr( wp_json_encode( $allowed_blocks ) ); ?>"
		/>
	</div>
</div>
