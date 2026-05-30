<?php
/**
 * Media Import tool
 *
 * Downloads an image from a URL and uploads it to the WordPress media library.
 *
 * @package imp
 */

declare( strict_types = 1 );

namespace Impulse\Abilities\Tools;

/**
 * Import media from a URL into the WordPress media library
 */
class Media_Import extends Tool {
	/**
	 * Media Import
	 *
	 * @var string
	 */
	protected $label = 'Media Import';

	/**
	 * Description
	 *
	 * @var string
	 */
	protected $description = 'Download one or more images from URLs and upload them to the WordPress media library. Accepts a single image or an array of images for bulk uploads.';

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
			'url'      => array(
				'type'        => 'string',
				'description' => 'The source URL of the image to download. Use this for single image imports.',
			),
			'alt'      => array(
				'type'        => 'string',
				'description' => 'Alt text to set on the attachment (single image mode).',
			),
			'title'    => array(
				'type'        => 'string',
				'description' => 'Title for the attachment (single image mode). If not provided, derived from filename.',
			),
			'filename' => array(
				'type'        => 'string',
				'description' => 'Override the filename (single image mode). If not provided, uses the filename from the URL.',
			),
			'images'   => array(
				'type'        => 'array',
				'description' => 'Array of images for bulk upload. Each item should have a url, and optionally alt, title, and filename.',
				'items'       => array(
					'type'       => 'object',
					'properties' => array(
						'url'      => array(
							'type'        => 'string',
							'description' => 'The source URL of the image to download.',
						),
						'alt'      => array(
							'type'        => 'string',
							'description' => 'Alt text to set on the attachment.',
						),
						'title'    => array(
							'type'        => 'string',
							'description' => 'Title for the attachment. If not provided, derived from filename.',
						),
						'filename' => array(
							'type'        => 'string',
							'description' => 'Override the filename. If not provided, uses the filename from the URL.',
						),
					),
					'required'   => array( 'url' ),
				),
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
			'success'       => array( 'type' => 'boolean' ),
			'attachment_id' => array( 'type' => 'integer' ),
			'url'           => array(
				'type'        => 'string',
				'description' => 'Local WordPress URL of the uploaded image.',
			),
			'duplicate'     => array(
				'type'        => 'boolean',
				'description' => 'True if this was already imported.',
			),
			'results'       => array(
				'type'        => 'array',
				'description' => 'Array of results when using bulk upload mode.',
				'items'       => array(
					'type'       => 'object',
					'properties' => array(
						'success'       => array( 'type' => 'boolean' ),
						'attachment_id' => array( 'type' => 'integer' ),
						'url'           => array( 'type' => 'string' ),
						'source_url'    => array( 'type' => 'string' ),
						'duplicate'     => array( 'type' => 'boolean' ),
						'error'         => array( 'type' => 'string' ),
					),
				),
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
		// Bulk upload mode.
		if ( ! empty( $params['images'] ) && is_array( $params['images'] ) ) {
			return $this->execute_bulk( $params['images'] );
		}

		// Single image mode.
		return $this->import_single( $params );
	}

	/**
	 * Execute bulk import for an array of images.
	 *
	 * @param array $images Array of image parameter sets.
	 * @return array
	 */
	protected function execute_bulk( array $images ): array {
		// Ensure required WordPress media functions are available once.
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$results     = array();
		$all_success = true;

		foreach ( $images as $image ) {
			$result = $this->import_single( $image );

			$result['source_url'] = isset( $image['url'] ) ? $image['url'] : '';

			if ( ! $result['success'] ) {
				$all_success = false;
			}

			$results[] = $result;
		}

		return array(
			'success' => $all_success,
			'results' => $results,
		);
	}

	/**
	 * Strip WordPress crop suffixes from a URL to get the original full-size URL.
	 *
	 * Converts URLs like image-768x1024.jpg to image.jpg.
	 *
	 * @param string $url The image URL that may contain a crop suffix.
	 * @return string|null The full-size URL, or null if no suffix was found.
	 */
	protected function get_full_size_url( string $url ): ?string {
		$path = wp_parse_url( $url, PHP_URL_PATH );

		if ( ! $path ) {
			return null;
		}

		if ( ! preg_match( '/-\d+x\d+(\.[a-zA-Z]{3,4})$/', $path ) ) {
			return null;
		}

		$full_size_url = preg_replace( '/-\d+x\d+(\.[a-zA-Z]{3,4})$/', '$1', $url );

		if ( $full_size_url === $url ) {
			return null;
		}

		// Verify the full-size URL exists with a HEAD request.
		$response = wp_remote_head( $full_size_url, array( 'timeout' => 10 ) );

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		return $full_size_url;
	}

	/**
	 * Import a single image from a URL.
	 *
	 * @param array $params The parameters for the image.
	 * @return array
	 */
	protected function import_single( array $params ): array {
		$url = isset( $params['url'] ) ? trim( $params['url'] ) : '';

		if ( empty( $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return array(
				'success' => false,
				'error'   => 'A valid URL is required.',
			);
		}

		// Try to resolve the full-size URL by stripping WordPress crop suffixes.
		$full_size_url = $this->get_full_size_url( $url );

		if ( $full_size_url ) {
			$url = $full_size_url;
		}

		// Check for duplicate by searching for existing import with this source URL.
		// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		$existing = get_posts(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'any',
				'meta_key'    => '_source_url',
				'meta_value'  => $url,
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);
		// phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value

		if ( ! empty( $existing ) ) {
			$attachment_id = $existing[0];

			return array(
				'success'       => true,
				'attachment_id' => $attachment_id,
				'url'           => wp_get_attachment_url( $attachment_id ),
				'duplicate'     => true,
			);
		}

		// Ensure required WordPress media functions are available.
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// Download the file to a temp location.
		$tmp_file = download_url( $url );

		if ( is_wp_error( $tmp_file ) ) {
			return array(
				'success' => false,
				'error'   => $tmp_file->get_error_message(),
			);
		}

		// Determine filename.
		$url_path     = wp_parse_url( $url, PHP_URL_PATH );
		$url_filename = $url_path ? basename( $url_path ) : 'imported-image';
		$file_name    = ! empty( $params['filename'] ) ? sanitize_file_name( $params['filename'] ) : sanitize_file_name( $url_filename );

		// Build the file array for media_handle_sideload.
		$file_array = array(
			'name'     => $file_name,
			'tmp_name' => $tmp_file,
		);

		// Sideload the file into the media library.
		$attachment_id = media_handle_sideload( $file_array, 0, $params['title'] ?? null );

		if ( is_wp_error( $attachment_id ) ) {
			// Clean up temp file on failure.
			if ( file_exists( $tmp_file ) ) {
				wp_delete_file( $tmp_file );
			}

			return array(
				'success' => false,
				'error'   => $attachment_id->get_error_message(),
			);
		}

		// Set alt text if provided.
		if ( ! empty( $params['alt'] ) ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $params['alt'] ) );
		}

		// Store the source URL for deduplication.
		update_post_meta( $attachment_id, '_source_url', esc_url_raw( $url ) );

		return array(
			'success'       => true,
			'attachment_id' => $attachment_id,
			'url'           => wp_get_attachment_url( $attachment_id ),
			'duplicate'     => false,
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
