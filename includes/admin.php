<?php
/**
 * Customizations to the admin interface
 *
 * @package imp
 */

/**
 * Customize login logo URL
 *
 * @return string
 */
function imp_login_logo_url() {
	return home_url();
}

add_filter( 'login_headerurl', 'imp_login_logo_url' );

/**
 * Customize login logo title
 *
 * @return string
 */
function imp_login_logo_title() {
	return get_bloginfo( 'name' );
}

add_filter( 'login_headertext', 'imp_login_logo_title' );

/**
 * Customize login page with logo from theme settings
 */
function imp_login_head() {
	$header_logo = get_field( 'header_logo', 'options' );

	if ( $header_logo ) {
		$logo_url = wp_get_attachment_image_url( $header_logo, 'full' );
		if ( $logo_url ) {
			echo '<style>
				.login h1 a {
					background-image: url(' . esc_url( $logo_url ) . ') !important;
					background-size: contain !important;
					background-repeat: no-repeat !important;
					background-position: center center !important;
					width: 320px !important;
					height: 100px !important;
					text-indent: -9999px !important;
				}
			</style>';
		}
	}
}

add_action( 'login_head', 'imp_login_head' );


/**
 * Add custom homepage menu item
 */
function imp_add_homepage_menu() {
	$homepage_id = get_option( 'page_on_front' );
	if ( $homepage_id ) {
		$homepage_url = "post.php?post={$homepage_id}&action=edit";

		add_menu_page(
			esc_html__( 'Homepage', 'impulse' ),
			esc_html__( 'Homepage', 'impulse' ),
			'edit_pages',
			$homepage_url,
			'',
			'dashicons-admin-home',
			1
		);
	}
}
add_action( 'admin_menu', 'imp_add_homepage_menu', 999 );

/**
 * Add custom Menus parent menu
 */
function imp_add_menus_parent_menu() {
	add_menu_page(
		esc_html__( 'Menus', 'impulse' ),
		esc_html__( 'Menus', 'impulse' ),
		'edit_theme_options',
		'nav-menus.php',
		'',
		'dashicons-menu-alt3',
		60
	);

	// Add Mega Menus as submenu.
	add_submenu_page(
		'nav-menus.php',
		esc_html__( 'Mega Menus', 'impulse' ),
		esc_html__( 'Mega Menus', 'impulse' ),
		'edit_posts',
		'edit.php?post_type=mega_menu'
	);
}
add_action( 'admin_menu', 'imp_add_menus_parent_menu', 999 );

/**
 * Remove Menus from Appearance menu
 */
function imp_remove_menus_from_appearance() {
	remove_submenu_page( 'themes.php', 'nav-menus.php' );
}
add_action( 'admin_menu', 'imp_remove_menus_from_appearance', 999 );

/**
 * Enable custom menu order
 *
 * @return bool
 */
add_filter( 'custom_menu_order', '__return_true' );

/**
 * Customize admin menu order
 *
 * @param array $menu_order Menu order.
 * @return array
 */
function imp_custom_menu_order( $menu_order ) {
	if ( ! $menu_order ) {
		return true;
	}

	$homepage_id  = get_option( 'page_on_front' );
	$custom_order = array();

	$custom_order[] = 'index.php';

	if ( $homepage_id ) {
		$custom_order[] = 'post.php?post=' . $homepage_id . '&action=edit';
		$custom_order[] = 'separator1';
	}

	$custom_order[] = 'edit.php';
	$custom_order[] = 'edit.php?post_type=page';

	$post_types = get_post_types(
		array(
			'public'             => true,
			'publicly_queryable' => true,
		),
		'objects'
	);

	foreach ( $post_types as $post_type ) {
		if ( 'page' !== $post_type->name && false !== $post_type->show_in_menu && $post_type->public ) {
			$menu_slug = 'edit.php?post_type=' . $post_type->name;
			if ( ! in_array( $menu_slug, $custom_order, true ) ) {
				$custom_order[] = $menu_slug;
			}
		}
	}

	$custom_order[] = 'separator2';

	$post_types_no_single_pages = get_post_types(
		array(
			'public'             => true,
			'publicly_queryable' => false,
		),
		'objects'
	);

	foreach ( $post_types_no_single_pages as $post_type ) {
		if ( 'post' !== $post_type->name && false !== $post_type->show_in_menu ) {
			$menu_slug = 'edit.php?post_type=' . $post_type->name;
			if ( ! in_array( $menu_slug, $custom_order, true ) && 'mega_menu' !== $post_type->name ) {
				$custom_order[] = $menu_slug;
			}
		}
	}

	$specific_non_single_types = array( 'wp_block' );
	foreach ( $specific_non_single_types as $post_type_name ) {
		$menu_slug = 'edit.php?post_type=' . $post_type_name;
		if ( ! in_array( $menu_slug, $custom_order, true ) ) {
			$custom_order[] = $menu_slug;
		}
	}

	$custom_order[] = 'separator3';

	$custom_order[] = 'nav-menus.php';
	$custom_order[] = 'site-settings';
	$custom_order[] = 'upload.php';
	$custom_order[] = 'users.php';

	$custom_order[] = 'separator4';

	$custom_order[] = 'edit.php?post_type=module';
	$custom_order[] = 'separator-last';

	foreach ( $menu_order as $menu_item ) {
		if ( ! in_array( $menu_item, $custom_order, true ) && 'separator-last' !== $menu_item ) {
			$custom_order[] = $menu_item;
		}
	}

	return $custom_order;
}
add_filter( 'menu_order', 'imp_custom_menu_order', 10 );

/**
 * Register additional menu separators
 */
function imp_register_additional_separators() {
	global $menu;

	// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited
	$menu['separator3'] = array( '', 'read', 'separator3', '', 'wp-menu-separator' );
	$menu['separator4'] = array( '', 'read', 'separator4', '', 'wp-menu-separator' );
}
add_action( 'admin_menu', 'imp_register_additional_separators', 5 );
