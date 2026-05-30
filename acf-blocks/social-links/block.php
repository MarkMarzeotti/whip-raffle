<?php
/**
 * Social Links Block
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

$acf_block = new Impulse\ACF_Block( $block, $wp_block, $context );


// Set block classes.
$block_classes  = 'block-social-links';
$block_classes .= $acf_block->get_settings_classes( true );

$links = get_field( 'socials' );
?>

<div class="<?= esc_attr( $block_classes ); ?>" id="<?= esc_attr( $acf_block->get_id() ); ?>">
	<?php
	if ( ! empty( $links ) ) {
		get_component( 'social-links', array( 'links' => $links ) );
	}
	?>
</div>
