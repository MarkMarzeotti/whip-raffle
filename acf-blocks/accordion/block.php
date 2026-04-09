<?php
/**
 * Accordion Block
 *
 * @param array      $block      The block settings and attributes.
 * @param string     $content    The block inner HTML (empty).
 * @param int|string $post_id    The post ID this block is saved to.
 *
 * @package imp
 */

$acf_block = new Impulse\ACF_Block( $block, $wp_block, $context );

// Block classes.
$block_classes  = 'block-tabs block-tabs--accordion';
$block_classes .= $acf_block->get_settings_classes( true );

get_block_partial(
	'tabs',
	array(
		'section_id'    => $acf_block->get_id(),
		'block_classes' => $block_classes,
		'theme'         => '',
	)
);
