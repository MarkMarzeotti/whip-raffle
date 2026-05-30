<?php
/**
 * Promo Cards Block
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

$acf_block = new Impulse\ACF_Block( $block, $wp_block, $context );

$block_classes  = 'acf-block block-promo-cards';
$block_classes .= $acf_block->get_settings_classes( true );

$template = array(
	array( 'acf/promo-card' ),
	array( 'acf/promo-card' ),
);
?>

<section class="<?= esc_attr( $block_classes ); ?>" id="<?= esc_attr( $acf_block->get_id() ); ?>">
	<div class="container">
		<div class="block-promo-cards__grid">
			<InnerBlocks
				allowedBlocks="<?= esc_attr( wp_json_encode( array( 'acf/promo-card' ) ) ); ?>"
				template="<?= esc_attr( $acf_block->format_template( $template ) ); ?>"
			/>
		</div>
	</div>
</section>
