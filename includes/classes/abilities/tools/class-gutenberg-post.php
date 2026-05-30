<?php
/**
 * Create Gutenberg Post tools
 *
 * Generates pages and discovers the most relevant blocks to use.
 *
 * @package imp
 */

declare( strict_types = 1 );

namespace Impulse\Abilities\Tools;

/**
 * Create a post using gutenberg blocks
 */
class Gutenberg_Post extends Tool {
	/**
	 * Create Gutenberg Post
	 *
	 * @var string
	 */
	protected $label = 'Gutenberg Post';

	/**
	 * Description
	 *
	 * @var string
	 */
	protected $description = 'Create or update a post with a template of blocks';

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
			'action'      => array(
				'type'        => 'string',
				'enum'        => array( 'get', 'set' ),
				'default'     => 'set',
				'description' => 'Use "get" to retrieve a post and its blocks. Use "set" to create/update a post.',
			),
			'post_id'     => array(
				'type'        => 'integer',
				'description' => 'The ID of the post. For "get": retrieves this post. For "set": updates this post (omit to create new).',
			),
			'post_title'  => array(
				'type'        => 'string',
				'description' => 'For "get": find a post by title (requires post_type). For "set": the post title.',
			),
			'post_type'   => array(
				'type'        => 'string',
				'description' => 'The post type (e.g. "page", "post"). Required for "set" and for "get" when using post_title.',
			),
			'post_status' => array(
				'type'    => 'string',
				'enum'    => array( 'draft', 'publish', 'pending' ),
				'default' => 'publish',
			),
			'blocks'      => array(
				'type'        => 'array',
				'items'       => array( '$ref' => '#/$defs/block' ),
				'minItems'    => 0,
				'description' => 'Array of blocks. Required for "set" action.',
			),
		),
		'required'   => array(),
		'$defs'      => array(
			'block' => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'properties'           => array(
					'blockName'    => array(
						'type'        => 'string',
						'pattern'     => '^[a-z0-9-]+\/[a-z0-9-]+$',
						'description' => 'e.g. "core/paragraph", "core/heading", "acf/hero"',
					),
					'attrs'        => array(
						'type'                 => 'object',
						'default'              => array(),
						'additionalProperties' => true,
						'description'          => 'Attributes for the block. use attrs.data for ACF fields.',
					),
					// Preferred for leaf content: full HTML string (e.g. "<h1 class=...>Text</h1>").
					'innerContent' => array(
						'type'        => 'array',
						'items'       => array( 'type' => array( 'string', 'null' ) ),
						'default'     => array(),
						'description' => 'MUST use HTML or null (for container blocks). DO NOT use plain text.',
					),
					'innerBlocks'  => array(
						'type'    => 'array',
						'items'   => array( '$ref' => '#/$defs/block' ),
						'default' => array(),
					),
				),
				'required'             => array( 'blockName' ),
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
			'post_id'    => array( 'type' => 'integer' ),
			'post_title' => array( 'type' => 'string' ),
			'post_type'  => array( 'type' => 'string' ),
			'url'        => array( 'type' => 'string' ),
			'blocks'     => array(
				'type'        => 'array',
				'description' => 'For "get": the parsed blocks of the post',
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
			return $this->get_post( $params );
		}

		return $this->set_post( $params );
	}

	/**
	 * Get a post and its parsed blocks.
	 *
	 * @param array $params The parameters for the tool.
	 * @return array
	 */
	protected function get_post( $params ): array {
		$post = null;

		// Find by post_id first.
		if ( ! empty( $params['post_id'] ) ) {
			$post = get_post( $params['post_id'] );
		}

		// Fall back to finding by title + post_type.
		if ( ! $post && ! empty( $params['post_title'] ) ) {
			$post_type = $params['post_type'] ?? 'page';
			$query     = new \WP_Query(
				array(
					'title'          => $params['post_title'],
					'post_type'      => $post_type,
					'post_status'    => array( 'publish', 'draft', 'pending' ),
					'posts_per_page' => 1,
				)
			);

			if ( $query->have_posts() ) {
				$post = $query->posts[0];
			}
		}

		if ( ! $post ) {
			return array(
				'success' => false,
				'error'   => 'Post not found. Provide a valid post_id or post_title with post_type.',
			);
		}

		// Parse the post content into blocks.
		$parsed_blocks = parse_blocks( $post->post_content );
		$blocks        = $this->simplify_blocks( $parsed_blocks );

		return array(
			'success'    => true,
			'post_id'    => $post->ID,
			'post_title' => $post->post_title,
			'post_type'  => $post->post_type,
			'url'        => get_permalink( $post->ID ),
			'blocks'     => $blocks,
		);
	}

	/**
	 * Simplify parsed blocks for clean output.
	 *
	 * Removes empty/whitespace-only blocks and strips null inner content entries.
	 *
	 * @param array $blocks Parsed blocks from parse_blocks().
	 * @return array Simplified block array.
	 */
	private function simplify_blocks( array $blocks ): array {
		$out = array();

		foreach ( $blocks as $block ) {
			// Skip empty blocks (usually whitespace between blocks).
			if ( empty( $block['blockName'] ) ) {
				continue;
			}

			$simplified = array(
				'blockName' => $block['blockName'],
			);

			if ( ! empty( $block['attrs'] ) ) {
				$simplified['attrs'] = $block['attrs'];
			}

			if ( ! empty( $block['innerBlocks'] ) ) {
				$simplified['innerBlocks'] = $this->simplify_blocks( $block['innerBlocks'] );
			}

			// Filter out null entries and keep meaningful HTML content.
			if ( ! empty( $block['innerContent'] ) ) {
				$content = array_values(
					array_filter(
						$block['innerContent'],
						function ( $item ) {
							return null !== $item && '' !== trim( $item );
						}
					)
				);
				if ( ! empty( $content ) ) {
					$simplified['innerContent'] = $content;
				}
			}

			$out[] = $simplified;
		}

		return $out;
	}

	/**
	 * Create or update a post with blocks.
	 *
	 * @param array $params The parameters for the tool.
	 * @return array
	 */
	protected function set_post( $params ): array {
		if ( empty( $params['post_title'] ) || empty( $params['post_type'] ) ) {
			return array(
				'success' => false,
				'error'   => 'The "set" action requires post_title and post_type.',
			);
		}

		// Process blocks to ensure proper HTML formatting.
		$processed_blocks = $this->normalize_blocks( $params['blocks'] ?? array() );

		$args = array(
			'post_title'   => $params['post_title'],
			'post_status'  => $params['post_status'] ?? 'publish',
			'post_type'    => $params['post_type'],
			'post_content' => serialize_blocks( $processed_blocks ),
		);

		if ( isset( $params['post_id'] ) && $params['post_id'] ) {
			$args['ID'] = $params['post_id'];
		}

		$post_id = wp_insert_post( $args );
		if ( is_wp_error( $post_id ) ) {
			return array(
				'success' => false,
				'error'   => $post_id->get_error_message(),
			);
		}

		// Loop through taxonomies and set terms if provided.
		if ( isset( $params['taxonomies'] ) && is_array( $params['taxonomies'] ) ) {
			foreach ( $params['taxonomies'] as $taxonomy => $terms ) {
				if ( taxonomy_exists( $taxonomy ) && ! empty( $terms ) ) {
					// Handle both string and array of terms.
					$term_array = is_array( $terms ) ? $terms : explode( ',', $terms );

					// Trim whitespace from terms.
					$term_array = array_map( 'trim', $term_array );

					// Set the terms for this taxonomy.
					$result = wp_set_post_terms( $post_id, $term_array, $taxonomy );
					if ( is_wp_error( $result ) ) {
						return array(
							'success' => false,
							'error'   => $result->get_error_message(),
						);
					}
				}
			}
		}

		return array(
			'post_id' => $post_id,
			'success' => true,
			'url'     => get_permalink( $post_id ),
		);
	}

	/**
	 * Normalize blocks for post content insertion.
	 *
	 * @param array $blocks The blocks to normalize.
	 * @return array
	 */
	private function normalize_blocks( array $blocks ): array {
		$out = array();
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) || empty( $block['blockName'] ) ) {
				continue;
			}

			$block_name   = $block['blockName'];
			$attrs        = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
			$inner_blocks = ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] )
				? $this->normalize_blocks( $block['innerBlocks'] )
				: array();

			// Set default level for headings.
			if ( 'core/heading' === $block_name ) {
				$attrs['level'] = isset( $attrs['level'] ) ? (int) $attrs['level'] : 2;
			}

			// If ACF Block, we need to handle for repeater and similar fields.
			if ( str_starts_with( $block_name, 'acf/' ) && isset( $attrs['data'] ) ) {
				$attrs['data'] = $this->normalize_acf_block_data( $block_name, $attrs['data'] );
			}

			// innerContent: if leaf → [] (or provided); if container → nulls mirroring children.
			$inner_content = array();
			if ( ! empty( $block['innerContent'] ) && is_array( $block['innerContent'] ) ) {
				$inner_content = $block['innerContent'];
			} elseif ( ! empty( $inner_blocks ) ) {
				$inner_content = array_fill( 0, count( $inner_blocks ), null );
			}

			$out[] = array(
				'blockName'    => $block_name,
				'attrs'        => $attrs,
				'innerBlocks'  => $inner_blocks,
				'innerContent' => $inner_content,
			);
		}
		return $out;
	}

	/**
	 * Permission callback - Only allow admins.
	 *
	 * @return bool
	 */
	protected function permission_callback() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Normalize ACF Block data.
	 *
	 * Handles renaming and building arrays for repeaters and similar fields.
	 *
	 * @param string $block_name The name of the block.
	 * @param array  $data The data to normalize.
	 * @return array
	 */
	protected function normalize_acf_block_data( string $block_name, array $data ): array {
		$normalized_data = array();

		foreach ( $data as $field_name => $field_value ) {
			// Get the field object to determine the field key and type.
			$field_object = $this->get_field_object_by_name( $block_name, $field_name );
			if ( ! $field_object ) {
				// If we can't find the field object, keep the original data.
				$normalized_data[ $field_name ] = $field_value;
				continue;
			}

			$field_key  = $field_object['key'];
			$field_type = $field_object['type'];

			// Handle repeater fields by flattening into ACF's name_N_subfield format.
			if ( 'repeater' === $field_type && is_array( $field_value ) ) {
				$flattened = $this->flatten_repeater_field( $field_name, $field_object, $field_value );
				foreach ( $flattened as $k => $v ) {
					$normalized_data[ $k ] = $v;
				}
			} else {
				// For non-repeater fields, just use the field name.
				$normalized_data[ $field_name ] = $field_value;
			}
		}

		return $normalized_data;
	}

	/**
	 * Flatten repeater field data into ACF's expected format.
	 *
	 * Converts array rows into name_0_subfield, name_1_subfield format
	 * with underscore-prefixed field key references.
	 *
	 * @param string $field_name The repeater field name (may be prefixed for clones).
	 * @param array  $field_object The field object from ACF.
	 * @param array  $field_value The field value (array of row arrays).
	 * @return array Flattened key-value pairs.
	 */
	protected function flatten_repeater_field( string $field_name, array $field_object, array $field_value ): array {
		$flattened = array();
		$row_index = 0;

		foreach ( $field_value as $row_data ) {
			if ( ! is_array( $row_data ) ) {
				continue;
			}

			// Process each sub-field in the row.
			foreach ( $row_data as $sub_field_name => $sub_field_value ) {
				$flat_key               = $field_name . '_' . $row_index . '_' . $sub_field_name;
				$flattened[ $flat_key ] = $sub_field_value;

				// Add underscore-prefixed field key reference.
				$sub_field_object = $this->get_sub_field_object( $field_object, $sub_field_name );
				if ( $sub_field_object ) {
					$flattened[ '_' . $flat_key ] = $sub_field_object['key'];
				}
			}

			++$row_index;
		}

		// Add the row count and field key reference.
		// For clone-expanded fields, the key may be concatenated (e.g. "cloneKey_fieldKey").
		// ACF expects the original cloned field key, so extract it if present.
		$field_key = $field_object['key'];
		if ( preg_match( '/^(field_[a-f0-9]+)_(field_[a-f0-9]+)$/', $field_key, $matches ) ) {
			$field_key = $matches[2];
		}
		$flattened[ $field_name ]       = $row_index;
		$flattened[ '_' . $field_name ] = $field_key;

		return $flattened;
	}

	/**
	 * Get field object by field name and block name.
	 *
	 * @param string $block_name The block name.
	 * @param string $field_name The field name.
	 * @return array|false
	 */
	protected function get_field_object_by_name( string $block_name, string $field_name ) {
		// Try to get the field group for this block.
		$field_groups = acf_get_field_groups( array( 'block' => $block_name ) );
		if ( empty( $field_groups ) ) {
			return false;
		}

		// Get the first field group (assuming one field group per block).
		$field_group = $field_groups[0];
		$fields      = acf_get_fields( $field_group['key'] );

		// Find the field by name.
		foreach ( $fields as $field ) {
			if ( $field['name'] === $field_name ) {
				return $field;
			}
		}

		// Check clone fields with prefix_name for prefixed field names (e.g. "cta_buttons" from clone "cta").
		foreach ( $fields as $field ) {
			if ( 'clone' !== $field['type'] || empty( $field['prefix_name'] ) ) {
				continue;
			}

			$prefix = $field['name'] . '_';
			if ( ! str_starts_with( $field_name, $prefix ) ) {
				continue;
			}

			$unprefixed_name = substr( $field_name, strlen( $prefix ) );

			// Resolve the cloned fields. Use the expanded field from acf_get_fields()
			// but override its key with the original cloned field key so ACF can resolve it.
			foreach ( $field['clone'] as $clone_ref ) {
				$cloned_field = acf_get_field( $clone_ref );
				if ( $cloned_field && $cloned_field['name'] === $unprefixed_name ) {
					// Use the expanded field (which has correct sub_fields) but with the original key.
					$cloned_field['key'] = $clone_ref;
					return $cloned_field;
				}
			}
		}

		return false;
	}

	/**
	 * Get sub-field object from a repeater field.
	 *
	 * @param array  $parent_field The parent repeater field object.
	 * @param string $sub_field_name The sub-field name.
	 * @return array|false
	 */
	protected function get_sub_field_object( array $parent_field, string $sub_field_name ) {
		if ( empty( $parent_field['sub_fields'] ) || ! is_array( $parent_field['sub_fields'] ) ) {
			return false;
		}

		// Find the sub-field by name.
		foreach ( $parent_field['sub_fields'] as $sub_field ) {
			if ( $sub_field['name'] === $sub_field_name ) {
				return $sub_field;
			}
		}

		return false;
	}
}
