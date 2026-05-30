<?php
/**
 * Hubspot Legacy partial.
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
?>
<div id="hbspt-form-<?= esc_attr( $args['block_id'] ); ?>" class="hbspt-form" data-hubspot-portal-id="<?= esc_attr( $args['portal_id'] ); ?>" data-hubspot-form="<?= esc_attr( $args['form_id'] ); ?>"></div>
