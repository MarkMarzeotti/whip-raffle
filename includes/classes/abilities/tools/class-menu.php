<?php
/**
 * Create Menu tool
 *
 * Creates a WordPress nav menu with nested items and assigns it to a theme menu location.
 *
 * @package imp
 */

declare( strict_types = 1 );

namespace Impulse\Abilities\Tools;

/**
 * Create a nav menu and assign it to a theme location
 */
class Menu extends Tool {
	/**
	 * Menu
	 *
	 * @var string
	 */
	protected $label = 'Menu';

	/**
	 * Description
	 *
	 * @var string
	 */
	protected $description = 'Get, create, or replace a WordPress nav menu with nested items and assign it to a theme menu location';

	/**
	 * Category
	 *
	 * @var string
	 */
	protected $category = 'content-management';

	/**
	 * Input schema
	 *
	 * @var array
	 */
	protected $input_schema = array(
		'type'       => 'object',
		'properties' => array(
			'action'    => array(
				'type'        => 'string',
				'enum'        => array( 'get', 'set' ),
				'default'     => 'set',
				'description' => 'Use "get" to retrieve a menu by location or name. Use "set" to create/replace a menu.',
			),
			'menu_name' => array(
				'type'        => 'string',
				'description' => 'Display name for the menu (e.g., "Main Nav", "Footer 1"). For "set": if a menu with this name already exists, it will be replaced. For "get": optional, used to find a menu by name.',
			),
			'location'  => array(
				'type'        => 'string',
				'description' => 'Theme location slug (e.g., header_nav, footer_nav_1, footer_nav_2, footer_nav_3, footer_nav_4, footer_utility). For "get": returns the menu assigned to this location.',
			),
			'items'     => array(
				'type'        => 'array',
				'description' => 'Array of menu item objects. Required for "set" action.',
				'items'       => array( '$ref' => '#/$defs/menu_item' ),
				'minItems'    => 1,
			),
		),
		'required'   => array(),
		'$defs'      => array(
			'menu_item' => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'properties'           => array(
					'label'    => array(
						'type'        => 'string',
						'description' => 'Menu item text',
					),
					'url'      => array(
						'type'        => 'string',
						'description' => 'URL/path for a custom link. Required unless "post" is provided.',
					),
					'post'     => array(
						'type'        => 'string',
						'description' => 'Post title or slug to link to (any post type including page, post, mega_menu, etc.). When provided, "url" is ignored and WordPress creates a proper post_type menu item.',
					),
					'children' => array(
						'type'        => 'array',
						'items'       => array( '$ref' => '#/$defs/menu_item' ),
						'default'     => array(),
						'description' => 'Nested menu item objects (same shape, recursive)',
					),
				),
				'required'             => array( 'label' ),
			),
		),
	);

	/**
	 * Output schema
	 *
	 * @var array
	 */
	protected $output_schema = array(
		'type'       => 'object',
		'properties' => array(
			'success'    => array( 'type' => 'boolean' ),
			'menu_id'    => array( 'type' => 'integer' ),
			'menu_name'  => array( 'type' => 'string' ),
			'location'   => array( 'type' => 'string' ),
			'item_count' => array(
				'type'        => 'integer',
				'description' => 'Total items including nested',
			),
			'items'      => array(
				'type'        => 'array',
				'description' => 'For "get": the menu items with nested children',
			),
		),
		'required'   => array( 'success' ),
	);

	/**
	 * Execute callback function.
	 *
	 * @param array $params The parameters for the tool.
	 * @return array
	 */
	protected function execute( $params ): array {
		$action = $params['action'] ?? 'set';

		if ( 'get' === $action ) {
			return $this->get_menu( $params );
		}

		return $this->set_menu( $params );
	}

	/**
	 * Get a menu by location or name.
	 *
	 * @param array $params The parameters for the tool.
	 * @return array
	 */
	protected function get_menu( $params ): array {
		$menu = false;

		// Find menu by location first, then by name.
		if ( ! empty( $params['location'] ) ) {
			$locations = get_nav_menu_locations();
			if ( isset( $locations[ $params['location'] ] ) ) {
				$menu = wp_get_nav_menu_object( $locations[ $params['location'] ] );
			}
		}

		if ( ! $menu && ! empty( $params['menu_name'] ) ) {
			$menu = wp_get_nav_menu_object( $params['menu_name'] );
		}

		if ( ! $menu ) {
			return array(
				'success' => false,
				'error'   => 'Menu not found. Provide a valid location or menu_name.',
			);
		}

		$menu_items = wp_get_nav_menu_items( $menu->term_id );
		if ( ! $menu_items ) {
			$menu_items = array();
		}

		// Build nested tree from flat menu items.
		$items = $this->build_menu_tree( $menu_items );

		return array(
			'success'    => true,
			'menu_id'    => $menu->term_id,
			'menu_name'  => $menu->name,
			'location'   => $params['location'] ?? '',
			'item_count' => count( $menu_items ),
			'items'      => $items,
		);
	}

	/**
	 * Build a nested menu tree from flat menu items.
	 *
	 * @param array $menu_items Flat array of WP_Post menu items.
	 * @return array Nested menu item tree.
	 */
	private function build_menu_tree( array $menu_items ): array {
		$items_by_id = array();
		$tree        = array();

		// Index items by ID.
		foreach ( $menu_items as $item ) {
			$items_by_id[ $item->ID ] = array(
				'label'    => $item->title,
				'url'      => $item->url,
				'type'     => $item->type,
				'children' => array(),
			);

			if ( 'post_type' === $item->type ) {
				$items_by_id[ $item->ID ]['post'] = $item->object_id ? get_the_title( (int) $item->object_id ) : '';
			}
		}

		// Build tree by assigning children to parents.
		foreach ( $menu_items as $item ) {
			$parent_id = (int) $item->menu_item_parent;

			if ( $parent_id && isset( $items_by_id[ $parent_id ] ) ) {
				$items_by_id[ $parent_id ]['children'][] = &$items_by_id[ $item->ID ];
			} else {
				$tree[] = &$items_by_id[ $item->ID ];
			}
		}

		return $tree;
	}

	/**
	 * Create or replace a menu and assign it to a theme location.
	 *
	 * @param array $params The parameters for the tool.
	 * @return array
	 */
	protected function set_menu( $params ): array {
		if ( empty( $params['menu_name'] ) || empty( $params['location'] ) || empty( $params['items'] ) ) {
			return array(
				'success' => false,
				'error'   => 'The "set" action requires menu_name, location, and items.',
			);
		}

		$menu_name = $params['menu_name'];
		$location  = $params['location'];
		$items     = $params['items'];

		// Delete existing menu if it exists (replace behavior).
		$existing_menu = wp_get_nav_menu_object( $menu_name );
		if ( $existing_menu ) {
			wp_delete_nav_menu( $existing_menu->term_id );
		}

		// Create the menu.
		$menu_id = wp_create_nav_menu( $menu_name );
		if ( is_wp_error( $menu_id ) ) {
			return array(
				'success' => false,
				'error'   => $menu_id->get_error_message(),
			);
		}

		// Add menu items recursively.
		$item_count = 0;
		$result     = $this->add_menu_items( $menu_id, $items, 0, $item_count );
		if ( is_wp_error( $result ) ) {
			return array(
				'success' => false,
				'error'   => $result->get_error_message(),
			);
		}

		// Assign to theme location.
		$locations              = get_theme_mod( 'nav_menu_locations', array() );
		$locations[ $location ] = $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );

		return array(
			'success'    => true,
			'menu_id'    => $menu_id,
			'item_count' => $item_count,
			'location'   => $location,
		);
	}

	/**
	 * Recursively add menu items to a menu.
	 *
	 * @param int   $menu_id    The menu ID.
	 * @param array $items      Array of menu item data.
	 * @param int   $parent_id  Parent menu item ID (0 for top-level).
	 * @param int   $item_count Running count of items added (passed by reference).
	 * @return true|\WP_Error True on success, WP_Error on failure.
	 */
	private function add_menu_items( int $menu_id, array $items, int $parent_id, int &$item_count ) {
		foreach ( $items as $item ) {
			$menu_item_args = array(
				'menu-item-title'     => $item['label'],
				'menu-item-status'    => 'publish',
				'menu-item-parent-id' => $parent_id,
			);

			if ( ! empty( $item['post'] ) ) {
				$post = $this->find_post( $item['post'] );
				if ( is_wp_error( $post ) ) {
					return $post;
				}
				$menu_item_args['menu-item-type']      = 'post_type';
				$menu_item_args['menu-item-object']    = $post->post_type;
				$menu_item_args['menu-item-object-id'] = $post->ID;
			} else {
				$menu_item_args['menu-item-type'] = 'custom';
				$menu_item_args['menu-item-url']  = $item['url'] ?? '#';
			}

			$menu_item_id = wp_update_nav_menu_item( $menu_id, 0, $menu_item_args );

			if ( is_wp_error( $menu_item_id ) ) {
				return $menu_item_id;
			}

			++$item_count;

			// Add children recursively.
			if ( ! empty( $item['children'] ) && is_array( $item['children'] ) ) {
				$result = $this->add_menu_items( $menu_id, $item['children'], $menu_item_id, $item_count );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
			}
		}

		return true;
	}

	/**
	 * Find a post by title or slug across all public post types.
	 *
	 * @param string $identifier Post title or slug.
	 * @return \WP_Post|\WP_Error
	 */
	private function find_post( string $identifier ) {
		$post_types = get_post_types( array( 'public' => true ), 'names' );

		// Try by slug first.
		$query = new \WP_Query(
			array(
				'name'           => sanitize_title( $identifier ),
				'post_type'      => array_values( $post_types ),
				'post_status'    => 'publish',
				'posts_per_page' => 1,
			)
		);

		if ( $query->have_posts() ) {
			return $query->posts[0];
		}

		// Fall back to title search.
		$query = new \WP_Query(
			array(
				'title'          => $identifier,
				'post_type'      => array_values( $post_types ),
				'post_status'    => 'publish',
				'posts_per_page' => 1,
			)
		);

		if ( $query->have_posts() ) {
			return $query->posts[0];
		}

		return new \WP_Error( 'post_not_found', "No published post found matching: {$identifier}" );
	}

	/**
	 * Permission callback - Only allow admins.
	 *
	 * @return bool
	 */
	protected function permission_callback() {
		return current_user_can( 'manage_options' );
	}
}
