<?php
/**
 * Registers abilities for AI tools
 *
 * @package imp
 */

if ( ! function_exists( 'wp_register_ability' ) ) {
	return;
}

// Initialize the abilities server.
Impulse\Abilities\Server::get_instance();
Impulse\Abilities\Tools_Registry::get_instance();
