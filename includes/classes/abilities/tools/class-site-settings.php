<?php
/**
 * Site Settings tool
 *
 * Updates core WordPress settings (General, Reading, Permalinks).
 *
 * @package imp
 */

declare( strict_types = 1 );

namespace Impulse\Abilities\Tools;

/**
 * Update core WordPress site settings
 */
class Site_Settings extends Tool {
	/**
	 * Label
	 *
	 * @var string
	 */
	protected $label = 'Site Settings';

	/**
	 * Description
	 *
	 * @var string
	 */
	protected $description = 'Update core WordPress settings such as site title, tagline, static front page, blog page, and permalink structure';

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
			'front_page_id'   => array(
				'type'        => 'integer',
				'description' => 'Set this page as the static front page. Also sets show_on_front to page.',
			),
			'blogname'        => array(
				'type'        => 'string',
				'description' => 'Site title.',
			),
			'blogdescription' => array(
				'type'        => 'string',
				'description' => 'Site tagline.',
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
			'success' => array( 'type' => 'boolean' ),
			'updated' => array(
				'type'        => 'array',
				'items'       => array( 'type' => 'string' ),
				'description' => 'List of settings that were updated.',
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
		$updated = array();

		// Bail early if no parameters provided.
		if ( empty( $params ) ) {
			return array(
				'success' => false,
				'error'   => 'No settings provided',
			);
		}

		// Handle front_page_id.
		if ( isset( $params['front_page_id'] ) ) {
			$page = get_post( $params['front_page_id'] );

			if ( ! $page || 'page' !== $page->post_type ) {
				return array(
					'success' => false,
					'error'   => 'front_page_id does not reference a valid page.',
				);
			}

			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $params['front_page_id'] );
			$updated[] = 'front_page_id';
		}

		// Handle blog_page_id.
		if ( isset( $params['blog_page_id'] ) ) {
			$page = get_post( $params['blog_page_id'] );

			if ( ! $page || 'page' !== $page->post_type ) {
				return array(
					'success' => false,
					'error'   => 'blog_page_id does not reference a valid page.',
				);
			}

			update_option( 'page_for_posts', $params['blog_page_id'] );
			$updated[] = 'blog_page_id';
		}

		// Handle permalink_structure.
		if ( isset( $params['permalink_structure'] ) ) {
			$current_structure = get_option( 'permalink_structure' );

			if ( $current_structure !== $params['permalink_structure'] ) {
				update_option( 'permalink_structure', $params['permalink_structure'] );
				flush_rewrite_rules();
			}

			$updated[] = 'permalink_structure';
		}

		// Handle blogname.
		if ( isset( $params['blogname'] ) ) {
			update_option( 'blogname', $params['blogname'] );
			$updated[] = 'blogname';
		}

		// Handle blogdescription.
		if ( isset( $params['blogdescription'] ) ) {
			update_option( 'blogdescription', $params['blogdescription'] );
			$updated[] = 'blogdescription';
		}

		// If nothing was actually provided in params (all keys missing).
		if ( empty( $updated ) ) {
			return array(
				'success' => false,
				'error'   => 'No settings provided',
			);
		}

		return array(
			'success' => true,
			'updated' => $updated,
		);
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
