<?php
/**
 * Breadcrumbs partial.
 *
 * @param array $args  Args passed to template partial.
 *
 * @package imp
 */

if ( function_exists( 'rank_math_the_breadcrumbs' ) ) {
	rank_math_the_breadcrumbs();
} elseif ( function_exists( 'yoast_breadcrumb' ) ) {
	yoast_breadcrumb( '<div class="breadcrumbs" id="breadcrumbs">', '</div>' );
} elseif ( is_admin() ) {
	echo '<p>This block requires <strong>Rank Math</strong> or <strong>Yoast SEO</strong> to display breadcrumbs.</p>';
}
