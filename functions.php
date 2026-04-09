<?php
/**
 * WP theme functions file.
 *
 * Includes PHP assets. Additional functionality should not be added in the file.
 *
 * @package imp
 */

/**
 * Register PSR-4 autoloader for theme classes
 */
spl_autoload_register(
	function ( $class_name ) {
		// Only handle classes in the Impulse namespace.
		if ( strpos( $class_name, 'Impulse\\' ) !== 0 ) {
			return;
		}

		// Remove the namespace prefix.
		$class_name = substr( $class_name, strlen( 'Impulse\\' ) );

		// Convert namespace separators to directory separators.
		$class_name = str_replace( '\\', '/', $class_name );

		// Convert class name from PascalCase to kebab-case for file naming.
		$class_parts = explode( '/', $class_name );
		$class_name  = array_pop( $class_parts );
		$class_name  = strtolower( str_replace( '_', '-', $class_name ) );

		// Build the file path.
		$base_path      = get_stylesheet_directory() . '/includes/classes/';
		$namespace_path = ! empty( $class_parts ) ? implode( '/', array_map( 'strtolower', $class_parts ) ) . '/' : '';
		$file_path      = $base_path . $namespace_path . 'class-' . $class_name . '.php';

		// Include the file if it exists.
		if ( file_exists( $file_path ) ) {
			require_once $file_path;
		}
	}
);

/**
 * Include non-class PHP files from the includes folder
 */
try {
	$dir_iterator = new \RecursiveDirectoryIterator( get_stylesheet_directory() . '/includes/' );
	$it           = new \RecursiveIteratorIterator( $dir_iterator );

	foreach ( $it as $file ) {
		if ( $file->isFile() && $file->isReadable() && $file->getExtension() === 'php' ) {
			$file_path = $file->getPathname();

			// Skip class files - they will be autoloaded.
			if ( strpos( $file_path, '/classes/' ) === false ) {
				require $file_path;
			}
		}
	}
} catch ( \Exception $e ) {
	throw $e;
}
