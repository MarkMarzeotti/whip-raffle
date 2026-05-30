<?php
/**
 * Registers abilities for AI tools
 *
 * @package imp
 */

if ( ! function_exists( 'wp_register_ability' ) ) {
	return;
}

require_once get_template_directory() . '/vendor/autoload.php';

// Initialize the abilities server.
Impulse\Abilities\Server::get_instance();
Impulse\Abilities\Tools_Registry::get_instance();
