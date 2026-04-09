<?php
/**
 * Content & Sidebar Block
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
	'acf/supertext',
	'acf/content',
	'acf/sidebar',
);

$template = array(
	array(
		'acf/supertext',
		array(
			'lock' => array(
				'move'   => true,
				'remove' => true,
			),
		),
		array(
			array(
				'core/paragraph',
				array(
					'placeholder' => 'Lorem Ipsum Dolor',
					'fontSize'    => 'supertext',
				),
			),
		),
	),
	array(
		'acf/content',
		array(
			'lock' => array(
				'move'   => true,
				'remove' => true,
			),
		),
		array(
			array(
				'core/heading',
				array(
					'placeholder' => 'Elementum sed sed mauris semper faucibus pretium leo justo',
					'level'       => 3,
				),
			),
		),
	),
	array(
		'acf/sidebar',
		array(
			'lock' => array(
				'move'   => true,
				'remove' => true,
			),
		),
		array(
			array(
				'core/paragraph',
				array(
					'placeholder' => 'Massa vel sapien pellentesque vulputate lectus. Ut semper sit morbi tempus porta elementum. Elementum sed sed mauris semper faucibus pretium leo justo. Viverra sed proin odio elementum aliquet urna neque ultrices. Massa vel sapien pellentesque vulputate lectus.',
				),
			),
		),
	),
);

$sticky_sidebar = get_field( 'sticky_sidebar' ) ?? false;

// Set block classes.
$block_classes  = 'acf-block block-content-sidebar';
$block_classes .= $acf_block->get_settings_classes( true );
if ( ! empty( $sticky_sidebar ) ) {
	$block_classes .= ' block-content-sidebar--sticky-sidebar';
}
?>

<section class="<?= esc_attr( $block_classes ); ?>" id="<?= esc_attr( $acf_block->get_id() ); ?>" data-theme="<?= esc_attr( $acf_block->get_theme() ); ?>">
	<div class="container">
		<div class="block-content-sidebar__wrapper">
			<InnerBlocks
				template="<?= esc_attr( $acf_block->format_template( $template ) ); ?>"
				allowedBlocks="<?= esc_attr( wp_json_encode( $allowed_blocks ) ); ?>"
			/>
		</div>
	</div>
</section>
