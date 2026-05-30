<?php
/**
 * Wide Media Block
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

$acf_block = new Impulse\ACF_Block( $block, $wp_block, $context );

$is_style_full_width = ! empty( $wp_block->attributes['className'] ) && 'is-style-full-width' === $wp_block->attributes['className'] ?? '';

// Set block classes.
$block_classes  = 'acf-block block-wide-media';
$block_classes .= $acf_block->get_settings_classes( true );
?>

<section
	class="<?= esc_attr( $block_classes ); ?>"
	id="<?= esc_attr( $acf_block->get_id() ); ?>"
	data-theme="<?= esc_attr( $acf_block->get_theme() ); ?>"
	<?= $is_style_full_width ? 'data-preserve-padding' : ''; ?>
>
	<div class="block-wide-media__wrapper">
		<?php
		get_component(
			'media',
			array(
				'media_type'   => get_field( 'media_type' ),
				'image'        => get_field( 'image' ),
				'image_size'   => '21x9-lg',
				'caption'      => get_field( 'caption' ),
				'video_source' => get_field( 'video_source' ),
				'video_type'   => get_field( 'video_type' ),
				'video'        => get_field( 'video' ),
				'slider'       => get_field( 'slider' ),
			)
		);
		?>
	</div>
</section>
