<?php
/**
 * Creates the themes MCP server
 *
 * @package imp
 */

declare( strict_types = 1 );

namespace Impulse\Abilities;

use WP\MCP\Core\McpAdapter;

/**
 * Main plugin class - proper singleton pattern
 */
class Server {
	/**
	 * Instance of self
	 *
	 * @var self
	 */
	private static $instance = null;

	/**
	 * Constructor
	 */
	private function __construct() {
		if ( ! class_exists( McpAdapter::class ) ) {
			return;
		}

		McpAdapter::instance();

		add_action( 'mcp_adapter_init', array( $this, 'setup_mcp_server' ) );
	}

	/**
	 * Get instance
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
	 * Setup the MCP server
	 *
	 * @param \WP\MCP\Core\McpAdapter $adapter MCP adapter.
	 * @return void
	 */
	public function setup_mcp_server( $adapter ) {
		$tool_names = Tools_Registry::get_instance()->get_registered_tools_names();

		$adapter->create_server(
			'demanddrive',
			'impulse',
			'mcp',
			'dD MCP Server',
			'Enables abilities for the dD framework',
			'v0.1.0',
			array(
				\WP\MCP\Transport\HttpTransport::class,
			),
			\WP\MCP\Infrastructure\ErrorHandling\ErrorLogMcpErrorHandler::class,
			\WP\MCP\Infrastructure\Observability\NullMcpObservabilityHandler::class,
			$tool_names,
			array(),
			array(),
		);
	}
}
