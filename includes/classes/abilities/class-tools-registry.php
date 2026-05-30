<?php
/**
 * Tools Registry Class
 *
 * Handles discovery, registration, and management of all tools.
 * TODO: add ability to create resources
 *
 * @package imp
 */

declare( strict_types = 1 );

namespace Impulse\Abilities;

/**
 * Tools_Registry class
 */
class Tools_Registry {
	/**
	 * Instance of self
	 *
	 * @var self
	 */
	private static $instance = null;

	/**
	 * Registered tools
	 *
	 * @var array
	 */
	private $registered_tools = array();

	/**
	 * Constructor
	 */
	private function __construct() {
		add_action( 'wp_abilities_api_categories_init', array( $this, 'register_categories' ) );
		add_action( 'wp_abilities_api_init', array( $this, 'register_abilities' ) );
		add_action( 'init', array( $this, 'discover_tools' ) );
	}

	/**
	 * Get instance - singleton pattern
	 *
	 * @return self
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Discover tools
	 *
	 * @return void
	 */
	public function discover_tools() {
		$tools_dir = __DIR__ . '/tools';
		$files     = glob( $tools_dir . '/*.php' );

		foreach ( $files as $file ) {
			$class_name = $this->get_class_name( $file );
			if (
				class_exists( $class_name ) &&
				is_subclass_of( $class_name, '\Impulse\Abilities\Tools\Tool' )
			) {
				$class_name::register();
			}
		}
	}

	/**
	 * Get class name from file.
	 *
	 * @param string $file The file to get the class name from.
	 * @return string
	 */
	protected function get_class_name( $file ) {
		$file_name = basename( $file, '.php' );

		// Remove 'class-' prefix.
		$file_name = str_replace( 'class-', '', $file_name );

		// Convert kebab-case to PascalCase (gutenberg-post -> Gutenberg_Post).
		$parts            = explode( '-', $file_name );
		$class_name_parts = array_map( 'ucfirst', $parts );
		$class_name       = implode( '_', $class_name_parts );

		return '\\Impulse\\Abilities\\Tools\\' . $class_name;
	}

	/**
	 * Register a tool in the registry
	 *
	 * @param string $tool_name The tool identifier.
	 * @param array  $schema The tool schema.
	 * @return void
	 */
	public function register_tool( $tool_name, $schema ) {
		// Check if tool is already registered to prevent duplicates.
		if ( isset( $this->registered_tools[ $tool_name ] ) ) {
			return;
		}

		$this->registered_tools[ $tool_name ] = $schema;
	}

	/**
	 * Register ability categories (called on wp_abilities_api_categories_init)
	 *
	 * @return void
	 */
	public function register_categories() {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}

		wp_register_ability_category(
			'content-management',
			array(
				'label'       => __( 'Content Management', 'impulse-wp' ),
				'description' => __( 'Abilities for managing and organizing content.', 'impulse-wp' ),
			)
		);
	}

	/**
	 * Register all tools with WordPress abilities API (called once on abilities_api_init)
	 *
	 * @return void
	 */
	public function register_abilities() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		foreach ( $this->registered_tools as $tool_name => $schema ) {
			$data = wp_register_ability( $tool_name, $schema );
		}
	}

	/**
	 * Get all registered tools
	 *
	 * @return array Array of registered tools
	 */
	public function get_registered_tools() {
		return $this->registered_tools;
	}

	/**
	 * Get tool names (keys) for MCP adapter
	 *
	 * @return array Array of tool names
	 */
	public function get_registered_tools_names() {
		return array_keys( $this->registered_tools );
	}
}
