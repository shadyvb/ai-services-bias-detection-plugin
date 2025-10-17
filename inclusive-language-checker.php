<?php
/**
 * WP Inclusive Language Checker
 *
 * A WordPress plugin that leverages AI to analyze post content for unconscious bias,
 * non-inclusive language, and cultural sensitivity issues using Google Gemini.
 *
 * @package WPInclusiveLanguageChecker
 * @since 1.0.0
 * @version 1.0.0
 *
 * Plugin Name: WP Inclusive Language Checker
 * Plugin URI: https://github.com/shadyvb/wp-inclusive-language-checker
 * Description: AI-powered inclusive language checker for WordPress posts. Analyzes content for bias and suggests more inclusive alternatives using Google Gemini.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Tested up to: 6.5
 * Requires PHP: 8.0
 * Author: Shady Sharaf
 * Author URI: https://github.com/shadyvb
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: inclusive-language-checker
 * Domain Path: /languages
 *
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'INCLUSIVE_LANGUAGE_CHECKER_VERSION', '1.0.0' );
define( 'INCLUSIVE_LANGUAGE_CHECKER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'INCLUSIVE_LANGUAGE_CHECKER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'INCLUSIVE_LANGUAGE_CHECKER_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Autoload PHP classes.
require_once INCLUSIVE_LANGUAGE_CHECKER_PLUGIN_DIR . 'includes/class-autoloader.php';

/**
 * Main plugin class.
 *
 * Handles plugin initialization and coordination of all components.
 *
 * @since 1.0.0
 */
class Inclusive_Language_Checker {

	/**
	 * Single instance of the plugin.
	 *
	 * @since 1.0.0
	 * @var Inclusive_Language_Checker
	 */
	private static $instance = null;

	/**
	 * Get single instance of the plugin.
	 *
	 * @since 1.0.0
	 * @return Inclusive_Language_Checker
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * Initialize the plugin.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize plugin hooks.
	 *
	 * @since 1.0.0
	 */
	private function init_hooks() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'init' ) );
	}

	/**
	 * Load plugin textdomain for internationalization.
	 *
	 * @since 1.0.0
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'inclusive-language-checker',
			false,
			dirname( INCLUSIVE_LANGUAGE_CHECKER_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Initialize the plugin.
	 *
	 * @since 1.0.0
	 */
	public function init() {
		// Initialize components.
		$this->init_rest_api();
		$this->init_editor_integration();
	}

	/**
	 * Initialize REST API endpoints.
	 *
	 * @since 1.0.0
	 */
	private function init_rest_api() {
		$rest_controller = new Inclusive_Language_Checker_REST_Controller();
		$rest_controller->register_routes();
	}

	/**
	 * Initialize editor integration.
	 *
	 * @since 1.0.0
	 */
	private function init_editor_integration() {
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
	}

	/**
	 * Enqueue editor assets.
	 *
	 * @since 1.0.0
	 */
	public function enqueue_editor_assets() {
		// Enqueue the built JavaScript file.
		$asset_file = include INCLUSIVE_LANGUAGE_CHECKER_PLUGIN_DIR . 'build/index.asset.php';

		wp_enqueue_script(
			'inclusive-language-checker-editor',
			INCLUSIVE_LANGUAGE_CHECKER_PLUGIN_URL . 'build/index.js',
			$asset_file['dependencies'],
			$asset_file['version'],
			true
		);

		// Enqueue the built CSS file.
		wp_enqueue_style(
			'inclusive-language-checker-editor',
			INCLUSIVE_LANGUAGE_CHECKER_PLUGIN_URL . 'build/style-index.css',
			array(),
			$asset_file['version']
		);

		// Localize script with necessary data.
		wp_localize_script(
			'inclusive-language-checker-editor',
			'inclusiveLanguageChecker',
			array(
				'apiUrl'   => rest_url( 'inclusive-checker/v1/analyze' ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'messages' => array(
					'checkContent'  => __( 'Check for Inclusive Language', 'inclusive-language-checker' ),
					'checking'      => __( 'Checking...', 'inclusive-language-checker' ),
					'clearResults'  => __( 'Clear Results', 'inclusive-language-checker' ),
					'errorGeneric'  => __( 'Unable to check content. Please try again.', 'inclusive-language-checker' ),
				),
			)
		);
	}
}

// Initialize the plugin.
Inclusive_Language_Checker::get_instance();
