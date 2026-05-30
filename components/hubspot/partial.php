<?php
/**
 * Hubspot partial.
 *
 * @param array $args  Args passed to template partial.
 *
 * @package imp
 */

$args = wp_parse_args(
	$args,
	array(
		'block_id'  => '',
		'portal_id' => '',
		'form_id'   => '',
	)
);
wp_enqueue_script(
	'hubspot-forms-v3-' . $args['portal_id'],
	'https://js.hsforms.net/forms/embed/developer/' . $args['portal_id'] . '.js',
	array(),
	null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	array( 'strategy' => 'defer' )
);
?>
<div class="hs-form-html" data-region="na1" data-form-id="<?= esc_attr( $args['form_id'] ); ?>" data-portal-id="<?= esc_attr( $args['portal_id'] ); ?>"></div>
