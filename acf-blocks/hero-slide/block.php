<?php
/**
 * Hero Slide Block
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

$acf_block = new Impulse\ACF_Block( $block, $wp_block, $context );

$background_image = get_field( 'background_image' );

$block_classes  = 'acf-block block-hero-slide swiper-slide slider-item';
$block_classes .= $acf_block->get_settings_classes( true );

$allowed_blocks = array(
	'core/heading',
	'core/paragraph',
	'core/buttons',
);

$template = array(
	array(
		'core/heading',
		array(
			'level'       => 1,
			'placeholder' => __( 'Hero heading', 'impulse' ),
		),
	),
	array(
		'core/paragraph',
		array(
			'placeholder' => __( 'Supporting text for the hero slide.', 'impulse' ),
		),
	),
);

if ( $background_image ) :
	?>
	<div class="<?= esc_attr( $block_classes ); ?>" id="<?= esc_attr( $acf_block->get_id() ); ?>">
		<div class="img-slider">
			<?= wp_get_attachment_image( $background_image, 'full-width', false, array( 'class' => 'img-item', 'loading' => 'eager' ) ); ?>
		</div>
		<div class="container-full relative">
			<div class="content po-content-two">
				<div class="heading cms">
					<InnerBlocks
						template="<?= esc_attr( $acf_block->format_template( $template ) ); ?>"
						allowedBlocks="<?= esc_attr( wp_json_encode( $allowed_blocks ) ); ?>"
					/>
				</div>
			</div>
		</div>
	</div>
<?php elseif ( is_admin() ) : ?>
	<div class="<?= esc_attr( $block_classes ); ?>" id="<?= esc_attr( $acf_block->get_id() ); ?>">
		<div class="container-full relative">
			<div class="content po-content-two">
				<div class="heading cms">
					<InnerBlocks
						template="<?= esc_attr( $acf_block->format_template( $template ) ); ?>"
						allowedBlocks="<?= esc_attr( wp_json_encode( $allowed_blocks ) ); ?>"
					/>
				</div>
			</div>
		</div>
		<?php get_component( 'edit-acf-block', array( 'title' => __( 'Hero Slide', 'impulse' ) ) ); ?>
	</div>
<?php endif; ?>
