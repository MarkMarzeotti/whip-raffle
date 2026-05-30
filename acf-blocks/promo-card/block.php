<?php
/**
 * Promo Card Block
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

$acf_block  = new Impulse\ACF_Block( $block, $wp_block, $context );
$background = get_field( 'background' ) ?: 'neutral';
$image      = get_field( 'image' );
$link       = get_field( 'link' );

$bg_class_map = array(
	'neutral'   => 'bg-one',
	'blue-tint' => 'bg-two',
	'primary'   => 'bg-primary',
	'dark'      => 'bg-black',
);

$block_classes  = 'acf-block block-promo-card tf-image-box flex-one align-end';
$block_classes .= ' ' . ( $bg_class_map[ $background ] ?? 'bg-one' );
$block_classes .= $acf_block->get_settings_classes( true );

$allowed_blocks = array( 'core/heading', 'core/paragraph' );

$template = array(
	array(
		'core/heading',
		array(
			'level'       => 3,
			'placeholder' => __( 'Card heading', 'impulse' ),
		),
	),
	array(
		'core/paragraph',
		array(
			'placeholder' => __( 'Supporting text for this card.', 'impulse' ),
		),
	),
);
?>

<div class="<?= esc_attr( $block_classes ); ?>" id="<?= esc_attr( $acf_block->get_id() ); ?>">
	<div class="content">
		<div class="cms">
			<InnerBlocks
				template="<?= esc_attr( $acf_block->format_template( $template ) ); ?>"
				allowedBlocks="<?= esc_attr( wp_json_encode( $allowed_blocks ) ); ?>"
			/>
		</div>
		<?php if ( $link ) : ?>
			<?= array_to_link( $link, 'find-cars' ); ?>
		<?php endif; ?>
	</div>
	<?php if ( $image ) : ?>
		<div class="image">
			<?= wp_get_attachment_image( $image, 'medium', false, array( 'loading' => 'lazy' ) ); ?>
		</div>
	<?php endif; ?>
</div>
