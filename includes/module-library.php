<?php
/**
 * Module Library
 *
 * @package imp
 */

/**
 * Register module category meta
 *
 * @return void
 */
function imp_register_module_category_meta() {
	register_post_meta(
		'module',
		'_module_cats',
		array(
			'single'        => true,
			'type'          => 'array',
			'auth_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
			'show_in_rest'  => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array(
						'type' => 'string',
					),
				),
			),
		)
	);

	register_post_meta(
		'module',
		'_module_types',
		array(
			'single'        => true,
			'type'          => 'array',
			'auth_callback' => function () {
				return current_user_can( 'edit_posts' );
			},
			'show_in_rest'  => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array(
						'type' => 'string',
					),
				),
			),
		)
	);
}

add_action( 'init', 'imp_register_module_category_meta', 0 );

/**
 * Add noindex, nofollow to single module views.
 *
 * Modules are only publicly viewable on local environments for previewing,
 * but should never be indexed. Covers the core wp_robots filter as well as
 * Yoast SEO and Rank Math, which replace WordPress's native robots output.
 *
 * @param array $robots Robots meta tag values.
 * @return array Modified robots meta tag values.
 */
function imp_module_single_noindex( $robots ) {
	if ( is_singular( 'module' ) ) {
		$robots = array(
			'noindex'  => true,
			'nofollow' => true,
		);
	}

	return $robots;
}
add_filter( 'wp_robots', 'imp_module_single_noindex', PHP_INT_MAX );

/**
 * Force noindex/nofollow for single module views in Yoast SEO.
 *
 * @param string $robots The robots meta tag value.
 * @return string
 */
function imp_module_yoast_robots( $robots ) {
	if ( is_singular( 'module' ) ) {
		return 'noindex,nofollow';
	}

	return $robots;
}
add_filter( 'wpseo_robots', 'imp_module_yoast_robots', PHP_INT_MAX );

/**
 * Force noindex/nofollow for single module views in Rank Math.
 *
 * @param array $robots Robots meta tag values.
 * @return array
 */
function imp_module_rank_math_robots( $robots ) {
	if ( is_singular( 'module' ) ) {
		$robots['index']  = 'noindex';
		$robots['follow'] = 'nofollow';
	}

	return $robots;
}
add_filter( 'rank_math/frontend/robots', 'imp_module_rank_math_robots', PHP_INT_MAX );


/**
 * Init block patterns
 *
 * Remove all core block patterns and add new ones here.
 * Documentation: https://developer.wordpress.org/block-editor/reference-guides/block-api/block-patterns/
 *
 * @return void
 */
function imp_init_block_patterns() {
	remove_theme_support( 'core-block-patterns' );

	$pattern_cats_registry = WP_Block_Pattern_Categories_Registry::get_instance();

	// Unregister all existing pattern categories.
	$all_categories = $pattern_cats_registry->get_all_registered();
	foreach ( $all_categories as $category_data ) {
		$pattern_cats_registry->unregister( $category_data['name'] );
	}

	// Define and register only the categories we want.
	$categories = array(
		'dynamic'          => array(
			'label'       => esc_html__( 'Dynamic', 'impulse' ),
			'description' => esc_html__( 'Dynamic populated patterns.', 'impulse' ),
		),
		'featured'         => array(
			'label'       => esc_html__( 'Featured', 'impulse' ),
			'description' => esc_html__( 'Featured content and highlighted sections.', 'impulse' ),
		),
		'layout'           => array(
			'label'       => esc_html__( 'Layout', 'impulse' ),
			'description' => esc_html__( 'Layout-based patterns and content blocks.', 'impulse' ),
		),
		'starter-template' => array(
			'label'       => esc_html__( 'Starter Template', 'impulse' ),
			'description' => esc_html__( 'Starter templates for new pages.', 'impulse' ),
		),
	);

	foreach ( $categories as $category_name => $category_args ) {
		$pattern_cats_registry->register( $category_name, $category_args );
	}

	$modules = get_posts(
		array(
			'post_type'      => 'module',
			'posts_per_page' => -1,
		)
	);

	foreach ( $modules as $module ) {
		$module_cats = get_post_meta( $module->ID, '_module_cats', true );
		$module_cats = ! empty( $module_cats ) ? $module_cats : array( 'module' );

		$args = array(
			'title'         => $module->post_title,
			'content'       => $module->post_content,
			'viewportWidth' => 1440,
			'categories'    => $module_cats,
		);

		// If post types check off, limit the pattern to the post types specified.
		$post_types = get_post_meta( $module->ID, '_module_types', true );
		if ( ! empty( $post_types ) ) {
			$args['postTypes'] = $post_types;
		}

		// If category is set to starter template, add core/post-content as the block type.
		if ( in_array( 'starter-template', $module_cats, true ) ) {
			$args['blockTypes'] = array( 'core/post-content' );
		}

		register_block_pattern(
			'module/' . $module->post_name,
			$args
		);
	}
}

add_action( 'init', 'imp_init_block_patterns', PHP_INT_MAX );
