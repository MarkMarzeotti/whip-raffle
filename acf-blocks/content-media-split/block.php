<?php
/**
 * Content & Media Split
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

$acf_block = new Impulse\ACF_Block( $block, $wp_block, $context );

// InnerBlocks templating.
$allowed_blocks = array( 'acf/content', 'acf/media' );

$template = array(
	array(
		'acf/content',
		array(
			'lock' => array(
				'move'   => false,
				'remove' => true,
			),
		),
		array(
			array(
				'core/paragraph',
				array(
					'placeholder' => 'Optional preheading',
					'fontSize'    => 'supertext',
				),
			),
			array(
				'core/heading',
				array(
					'level'       => 2,
					'placeholder' => 'This is where the title goes.',
				),
			),
			array(
				'core/paragraph',
				array(
					'placeholder' => 'Lorem ipsum dolor sit amet, consectetur adipiscing elit.',
				),
			),
		),
	),
	array(
		'acf/media',
		array(
			'lock' => array(
				'move'   => false,
				'remove' => true,
			),
		),
	),
);

// Show theme if it isn't in a tabs block.
$show_theme = ! isset( $context['tabs_fields'] );

// Block classes.
$block_classes  = 'acf-block block-content-media-split';
$block_classes .= $acf_block->get_settings_classes( true );
?>

<section
	class="<?= esc_attr( $block_classes ); ?>"
	id="<?= esc_attr( $acf_block->get_id() ); ?>"
	<?= $show_theme ? 'data-theme="' . esc_attr( $acf_block->get_theme() ) . '"' : ''; ?>
>
	<div class="container">
		<InnerBlocks
			template="<?= esc_attr( $acf_block->format_template( $template ) ); ?>"
			allowedBlocks="<?= esc_attr( wp_json_encode( $allowed_blocks ) ); ?>"
		/>
	</div>
</section>
