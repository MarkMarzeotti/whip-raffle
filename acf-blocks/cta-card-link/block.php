<?php
/**
 * CTA Card (Link) Block
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

$acf_block = new Impulse\ACF_Block( $block, $wp_block, $context );

// InnerBlocks templating.
$allowed_blocks = array(
	'core/heading',
	'core/list',
	'core/paragraph',
);

$template = array(
	array(
		'core/heading',
		array(
			'placeholder' => 'Massa vel sapien',
			'fontSize'    => 't4',
		),
	),
	array(
		'core/paragraph',
		array(
			'placeholder' => 'Massa vel sapien pellentesque vulputate lectus ut semper sit morbi tempus.',
			'fontSize'    => 'body-small',
		),
	),
);

$image       = get_field( 'image' );
$use_overlay = get_field( 'use_overlay' );
$card_link   = get_field( 'link' );
$href        = $card_link['url'] ?? '';
$target      = $card_link['target'] ?? '_self';
$aria_label  = $card_link['text'] ?? '';

// Set block classes.
$block_classes = 'block-cta-card-link';
if ( $use_overlay ) {
	$block_classes .= ' block-cta-card-link--has-overlay';
}
$block_classes .= $acf_block->get_settings_classes( true );
?>

<a
	href="<?= esc_url( $href ); ?>"
	target="<?= esc_attr( $target ); ?>"
	<?php if ( ! empty( $aria_label ) ) : ?>
		aria-label="<?= esc_attr( $aria_label ); ?>"
	<?php endif; ?>
	class="<?= esc_attr( $block_classes ); ?>"
	id="<?= esc_attr( $acf_block->get_id() ); ?>"
	data-theme="dark"
>
	<div class="block-cta-card-link__content cms">
		<div class="block-cta-card-link__inner-blocks cms">
			<InnerBlocks
				template="<?= esc_attr( $acf_block->format_template( $template ) ); ?>"
				allowedBlocks="<?= esc_attr( wp_json_encode( $allowed_blocks ) ); ?>"
			/>
		</div>
		<div class="block-cta-card-link__icon"></div>
	</div>
	<?php if ( ! empty( $image ) ) : ?>
		<figure class="block-cta-card-link__img-container">
			<?= wp_get_attachment_image( $image, '10x7-md' ); ?>
		</figure>
	<?php endif; ?>
</a>
