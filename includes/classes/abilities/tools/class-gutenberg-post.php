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
	 * Input schema
	 *
	 * @var array
	 */
	protected $input_schema = array(
		'type'       => 'object',
		'properties' => array(
			'post_id'     => array(
				'type'        => 'integer',
				'description' => 'The ID of the post to update. If not provided, a new post will be created.',
			),
			'post_title'  => array( 'type' => 'string' ),
			'post_type'   => array( 'type' => 'string' ),
			'post_status' => array(
				'type'    => 'string',
				'enum'    => array( 'draft', 'publish', 'pending' ),
				'default' => 'publish',
			),
			'blocks'      => array(
				'type'     => 'array',
				'items'    => array( '$ref' => '#/$defs/block' ),
				'minItems' => 0,
			),
		),
		'required'   => array( 'post_title', 'post_type' ),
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
			'success' => array( 'type' => 'boolean' ),
			'post_id' => array( 'type' => 'integer' ),
			'url'     => array( 'type' => 'string' ),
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
		// Process blocks to ensure proper HTML formatting.
		$processed_blocks = $this->normalize_blocks( $params['blocks'] );

		$args = array(
			'post_title'   => $params['post_title'],
			'post_status'  => $params['post_status'],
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

			// Handle different field types.
			if ( 'repeater' === $field_type && is_array( $field_value ) ) {
				$normalized_data[ $field_key ] = $this->normalize_repeater_field( $field_object, $field_value );
			} else {
				// For non-repeater fields, just use the field name.
				$normalized_data[ $field_name ] = $field_value;
			}
		}

		return $normalized_data;
	}

	/**
	 * Normalize repeater field data.
	 *
	 * @param array $field_object The field object from ACF.
	 * @param array $field_value The field value to normalize.
	 * @return array
	 */
	protected function normalize_repeater_field( array $field_object, array $field_value ): array {
		$normalized_repeater = array();

		foreach ( $field_value as $row_data ) {
			if ( ! is_array( $row_data ) ) {
				continue;
			}

			// Generate a unique row ID (similar to ACF's format).
			$row_id = uniqid();

			$normalized_row = array();

			// Process each sub-field in the row.
			foreach ( $row_data as $sub_field_name => $sub_field_value ) {
				// Find the sub-field object.
				$sub_field_object = $this->get_sub_field_object( $field_object, $sub_field_name );
				if ( $sub_field_object ) {
					$sub_field_key                    = $sub_field_object['key'];
					$normalized_row[ $sub_field_key ] = $sub_field_value;
				} else {
					// If we can't find the sub-field, keep the original name.
					$normalized_row[ $sub_field_name ] = $sub_field_value;
				}
			}

			$normalized_repeater[ $row_id ] = $normalized_row;
		}

		return $normalized_repeater;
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
