<?php
/**
 * ACF Option tool
 *
 * Gets or updates ACF fields on option pages.
 *
 * @package imp
 */

declare( strict_types = 1 );

namespace Impulse\Abilities\Tools;

/**
 * Get or update ACF fields on option pages
 */
class ACF_Option extends Tool {
	/**
	 * ACF Option
	 *
	 * @var string
	 */
	protected $label = 'ACF Option';

	/**
	 * Description
	 *
	 * @var string
	 */
	protected $description = 'Get or update ACF fields on an options page';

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
			'action' => array(
				'type'        => 'string',
				'enum'        => array( 'get', 'update' ),
				'default'     => 'get',
				'description' => 'Whether to get or update option fields.',
			),
			'fields' => array(
				'description' => 'For "get": an array of field names (e.g. ["header_logo"]). For "update": key-value pairs (e.g. {"header_logo": 123}).',
			),
		),
		'required'   => array( 'action', 'fields' ),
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
			'data'    => array(
				'type'                 => 'object',
				'description'          => 'For "get": key-value pairs of field names and their values',
				'additionalProperties' => true,
			),
			'updated' => array(
				'type'        => 'array',
				'items'       => array( 'type' => 'string' ),
				'description' => 'For "update": field names that were updated',
			),
			'failed'  => array(
				'type'        => 'array',
				'items'       => array( 'type' => 'string' ),
				'description' => 'For "update": field names that failed',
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
		$action = $params['action'] ?? 'get';

		if ( 'get' === $action ) {
			return $this->get_fields( $params );
		}

		return $this->update_fields( $params );
	}

	/**
	 * Get ACF option fields.
	 *
	 * @param array $params The parameters for the tool.
	 * @return array
	 */
	protected function get_fields( $params ): array {
		if ( ! function_exists( 'get_field' ) ) {
			return array(
				'success' => false,
				'error'   => 'ACF is not active. get_field() is unavailable.',
			);
		}

		if ( empty( $params['fields'] ) || ! is_array( $params['fields'] ) ) {
			return array(
				'success' => false,
				'error'   => 'No fields provided. Pass an array of field names.',
			);
		}

		$data    = array();
		$invalid = array();

		foreach ( $params['fields'] as $field_name ) {
			$field_object = acf_get_field( $field_name );
			if ( ! $field_object ) {
				$invalid[] = $field_name;
				continue;
			}

			$data[ $field_name ] = get_field( $field_name, 'option' );
		}

		if ( ! empty( $invalid ) ) {
			return array(
				'success' => false,
				'error'   => 'The following fields do not exist: ' . implode( ', ', $invalid ),
			);
		}

		return array(
			'success' => true,
			'data'    => $data,
		);
	}

	/**
	 * Update ACF option fields.
	 *
	 * @param array $params The parameters for the tool.
	 * @return array
	 */
	protected function update_fields( $params ): array {
		if ( ! function_exists( 'update_field' ) ) {
			return array(
				'success' => false,
				'error'   => 'ACF is not active. update_field() is unavailable.',
			);
		}

		if ( empty( $params['fields'] ) || ! is_array( $params['fields'] ) ) {
			return array(
				'success' => false,
				'error'   => 'No fields provided',
			);
		}

		// Validate all field names exist before updating any.
		$invalid = array();
		foreach ( array_keys( $params['fields'] ) as $field_name ) {
			$field_object = acf_get_field( $field_name );
			if ( ! $field_object ) {
				$invalid[] = $field_name;
			}
		}

		if ( ! empty( $invalid ) ) {
			return array(
				'success' => false,
				'error'   => 'The following fields do not exist: ' . implode( ', ', $invalid ),
			);
		}

		$updated = array();
		$failed  = array();

		foreach ( $params['fields'] as $field_name => $value ) {
			$result = update_field( $field_name, $value, 'option' );

			if ( $result ) {
				$updated[] = $field_name;
			} else {
				$failed[] = $field_name;
			}
		}

		return array(
			'success' => empty( $failed ),
			'updated' => $updated,
			'failed'  => $failed,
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
