<?php
/**
 * Breadcrumbs.
 *
 * @package imp
 */

/**
 * Customize Yoast breadcrumb separator.
 *
 * @return string The modified separator.
 */
function imp_yoast_breadcrumb_separator() {
	return '<span class="breadcrumbs__separator"></span>';
}
add_filter( 'wpseo_breadcrumb_separator', 'imp_yoast_breadcrumb_separator', 100 );

/**
 * Customize Rank Math breadcrumb settings.
 *
 * @param array $settings The existing breadcrumb settings.
 * @return array The modified breadcrumb settings.
 */
function imp_rank_math_breadcrumb_settings( $settings ) {
	$settings['separator'] = '<span class="breadcrumbs__separator"></span>';
	return $settings;
}
add_filter( 'rank_math/frontend/breadcrumb/settings', 'imp_rank_math_breadcrumb_settings', 100 );

/**
 * Customize Rank Math breadcrumb args.
 *
 * @param array $args The existing breadcrumb args.
 * @return array The modified breadcrumb args.
 */
function imp_rank_math_breadcrumb_args( $args ) {
	$args['wrap_before'] = '<div class="breadcrumbs" id="breadcrumbs">';
	$args['wrap_after']  = '</div>';
	return $args;
}
add_filter( 'rank_math/frontend/breadcrumb/args', 'imp_rank_math_breadcrumb_args', 100 );
