<?php
/**
 * Abstract class for registering tools.
 *
 * @package di-abilities
 */

declare( strict_types = 1 );

namespace Impulse\Abilities\Tools;

use Impulse\Abilities\Tools_Registry;

/**
 * Abstract Tool class
 */
abstract class Tool {
	/**
	 * Label
	 *
	 * @var string
	 */
	protected $label = '';

	/**
	 * Description
	 *
	 * @var string
	 */
	protected $description = '';

	/**
	 * Category
	 *
	 * @var string
	 */
	protected $category = '';

	/**
	 * Input schema
	 *
	 * @var array
	 */
	protected $input_schema = array();

	/**
	 * Output schema
	 *
	 * @var array
	 */
	protected $output_schema = array();

	/**
	 * Register the tool with the ToolsRegistry.
	 */
	public static function register() {
		$instance  = new static();
		$schema    = $instance->get_schema();
		$tool_name = 'imp/' . sanitize_title( $instance->label );

		// Register the tool.
		Tools_Registry::get_instance()->register_tool( $tool_name, $schema );
	}

	/**
	 * Get the schema for the tool.
	 *
	 * @return array
	 */
	public function get_schema() {
		$schema = array(
			'label'               => $this->label,
			'description'         => $this->description,
			'category'            => $this->category,
			'input_schema'        => $this->input_schema,
			'output_schema'       => $this->output_schema,
			'execute_callback'    => function ( $params ) {
				return $this->execute( $params );
			},
			'permission_callback' => function () {
				return $this->permission_callback();
			},
		);

		return $schema;
	}

	/**
	 * Execute callback
	 *
	 * @param array $params The parameters for the tool.
	 * @return array
	 */
	abstract protected function execute( $params ): array;

	/**
	 * Permission callback
	 *
	 * Important security check to prevent unauthorized access to the tool.
	 *
	 * @return void
	 */
	abstract protected function permission_callback();
}
