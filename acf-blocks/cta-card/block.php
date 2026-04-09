<?php
/**
 * CTA Card Block
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

$acf_block = new Impulse\ACF_Block( $block, $wp_block, $context );

$image       = get_field( 'image' );
$use_overlay = get_field( 'use_overlay' );

// InnerBlocks templating.
$allowed_blocks = array(
	'core/heading',
	'acf/buttons',
	'core/list',
	'core/paragraph',
);

$template = array(
	array(
		'core/heading',
		array(
			'placeholder' => 'Lorem ipsum dolor sit amet',
			'fontSize'    => 't4',
		),
	),
	array(
		'core/paragraph',
		array(
			'placeholder' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Aliquam egestas turpis at lacus sollicitudin lobortis. Vivamus in risus non quam cursus vehicula. Suspendisse maximus maximus efficitur.',
			'fontSize'    => 'body-small',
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
							'target' => '_self',
						),
						'style' => 'btn-primary',
					),
				),
			),
		),
	),
);

// Set block classes.
$block_classes = 'block-cta-card';
if ( $use_overlay ) {
	$block_classes .= ' block-cta-card--has-overlay';
}
$block_classes .= $acf_block->get_settings_classes( true );
?>

<div
	class="<?= esc_attr( $block_classes ); ?>"
	id="<?= esc_attr( $acf_block->get_id() ); ?>"
	data-theme="dark"
>
	<div class="block-cta-card__content cms">
		<InnerBlocks
			template="<?= esc_attr( $acf_block->format_template( $template ) ); ?>"
			allowedBlocks="<?= esc_attr( wp_json_encode( $allowed_blocks ) ); ?>"
		/>
	</div>
	<?php if ( ! empty( $image ) ) : ?>
		<figure class="block-cta-card-link__img-container">
			<?= wp_get_attachment_image( $image, '10x7-md' ); ?>
		</figure>
	<?php endif; ?>
	</div>
