<?php
/**
 * Formidable partial.
 *
 * @param array $args  Args passed to template partial.
 *
 * @package imp
 */

$args = wp_parse_args(
	$args,
	array(
		'form' => '',
	)
);

echo FrmFormsController::get_form_shortcode( array( 'id' => $args['form'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
