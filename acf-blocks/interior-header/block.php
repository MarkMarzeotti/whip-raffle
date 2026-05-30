<?php
/**
 * Interior Header Block
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

$acf_block       = new Impulse\ACF_Block( $block, $wp_block, $context );
$show_breadcrumb = get_field( 'show_breadcrumb' );
$image           = get_field( 'image' );
$video_source    = get_field( 'video_source' );
$video           = get_field( 'video' );
$media_type      = ! empty( $video ) ? 'video' : 'image';

$template = array(
	array(
		'core/heading',
		array(
			'placeholder' => 'Nisi ut mauris mauris erat',
			'level'       => 1,
		),
	),
	array(
		'core/paragraph',
		array(
			'placeholder' => 'Massa vel sapien pellentesque vulputate lectus. Ut semper sit morbi tempus porta elementum. Elementum sed sed mauris semper faucibus pretium leo.',
		),
	),
	array(
		'acf/buttons',
		array(
			'data' => array(
				'buttons' => array(
					array(
						'link'  => array(
							'title'  => 'Learn More',
							'url'    => '#',
							'target' => '',
						),
						'style' => 'btn-primary',
					),
					array(
						'link'  => array(
							'title'  => 'Learn More',
							'url'    => '#',
							'target' => '',
						),
						'style' => 'btn-secondary',
					),
				),
			),
		),
	),
);

$allowed_blocks = get_allowed_content_blocks();

$block_classes  = 'acf-block block-interior-header';
$block_classes .= $acf_block->get_settings_classes( true );
$block_classes .= ! empty( $image ) ? ' block-interior-header--has-media' : '';
?>

<section class="<?= esc_attr( $block_classes ); ?>" id="<?= esc_attr( $acf_block->get_id() ); ?>" data-theme="<?= esc_attr( $acf_block->get_theme() ); ?>" data-preserve-padding>
	<div class="block-interior-header__wrapper">
		<div class="block-interior-header__content-container">
			<div class="block-interior-header__content">
				<?php if ( 'enabled' === $show_breadcrumb ) : ?>
					<div class="block-interior-header__breadcrumb">
						<?php get_component( 'breadcrumbs' ); ?>
					</div>
				<?php endif; ?>
				<div class="block-interior-header__content-inner cms">
					<InnerBlocks
						template="<?= esc_attr( $acf_block->format_template( $template ) ); ?>"
						allowedBlocks="<?= esc_attr( wp_json_encode( $allowed_blocks ) ); ?>"
					/>
				</div>
			</div>
		</div>
	</div>
	<?php if ( ! empty( $image ) || $acf_block->is_preview ) : ?>
		<div class="block-interior-header__media">
			<?php
			get_component(
				'media',
				array(
					'image_size'   => '16x9-lg',
					'media_type'   => $media_type,
					'image'        => $image,
					'video_type'   => 'lightbox',
					'video_source' => $video_source,
					'video'        => $video,
					'is_preview'   => $acf_block->is_preview,
				)
			);
			?>
		</div>
	<?php endif; ?>
</section>
