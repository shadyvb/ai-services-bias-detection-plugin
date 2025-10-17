<?php
/**
 * Autoloader for WP Inclusive Language Checker plugin classes.
 *
 * Handles automatic loading of PHP classes following WordPress naming conventions.
 *
 * @package WPInclusiveLanguageChecker
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Autoloader class.
 *
 * @since 1.0.0
 */
class Inclusive_Language_Checker_Autoloader {

	/**
	 * Register the autoloader.
	 *
	 * @since 1.0.0
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Autoload classes.
	 *
	 * @since 1.0.0
	 *
	 * @param string $class_name The class name to load.
	 */
	public static function autoload( $class_name ) {
		// Only handle classes with our prefix.
		if ( 0 !== strpos( $class_name, 'Inclusive_Language_Checker_' ) ) {
			return;
		}

		// Remove prefix and convert to file path.
		$class_file = str_replace( 'Inclusive_Language_Checker_', '', $class_name );
		$class_file = str_replace( '_', '-', $class_file );
		$class_file = strtolower( $class_file );

		// Build file path.
		$file_path = INCLUSIVE_LANGUAGE_CHECKER_PLUGIN_DIR . 'includes/class-' . $class_file . '.php';

		// Load the file if it exists.
		if ( file_exists( $file_path ) ) {
			require_once $file_path;
		}
	}
}

// Register the autoloader.
Inclusive_Language_Checker_Autoloader::register();
