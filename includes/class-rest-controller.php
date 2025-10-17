<?php
/**
 * REST API Controller for WP Inclusive Language Checker.
 *
 * Handles REST API endpoints for content analysis and AI processing.
 *
 * @package WPInclusiveLanguageChecker
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST Controller class.
 *
 * @since 1.0.0
 */
class Inclusive_Language_Checker_REST_Controller {

	/**
	 * REST API namespace.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private $namespace = 'inclusive-checker/v1';

	/**
	 * AI Service instance.
	 *
	 * @since 1.0.0
	 * @var Inclusive_Language_Checker_AI_Service
	 */
	private $ai_service;

	/**
	 * Text Analyzer instance.
	 *
	 * @since 1.0.0
	 * @var Inclusive_Language_Checker_Text_Analyzer
	 */
	private $text_analyzer;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->ai_service = new Inclusive_Language_Checker_AI_Service();
		$this->text_analyzer = new Inclusive_Language_Checker_Text_Analyzer();
	}

	/**
	 * Register REST API routes.
	 *
	 * @since 1.0.0
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/analyze',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'analyze_content' ),
					'permission_callback' => array( $this, 'check_permissions' ),
					'args'                => $this->get_analyze_args(),
				),
			)
		);
	}

	/**
	 * Check user permissions for API access.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return bool|WP_Error
	 */
	public function check_permissions( $request ) {
		// Require edit_posts capability.
		if ( ! current_user_can( 'edit_posts' ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'Sorry, you are not allowed to access this endpoint.', 'inclusive-language-checker' ),
				array( 'status' => 403 )
			);
		}

		// Verify nonce for security.
		$nonce = $request->get_header( 'x-wp-nonce' );
		if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'Invalid nonce.', 'inclusive-language-checker' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Get arguments for the analyze endpoint.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	private function get_analyze_args() {
		return array(
			'title' => array(
				'required'          => false,
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'validate_callback' => array( $this, 'validate_content' ),
				'default'           => '',
			),
			'content' => array(
				'required'          => false,
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_content' ),
				'validate_callback' => array( $this, 'validate_content' ),
				'default'           => '',
			),
			'blocks' => array(
				'required'          => false,
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_blocks_data' ),
				'validate_callback' => array( $this, 'validate_blocks_data' ),
				'default'           => array(),
			),
			'post_id' => array(
				'required'          => false,
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
				'default'           => 0,
			),
		);
	}

	/**
	 * Sanitize content input.
	 *
	 * @since 1.0.0
	 *
	 * @param string $content Content to sanitize.
	 * @return string
	 */
	public function sanitize_content( $content ) {
		// Allow basic HTML but strip potentially dangerous tags.
		$allowed_tags = array(
			'p'      => array(),
			'br'     => array(),
			'strong' => array(),
			'em'     => array(),
			'a'      => array( 'href' => true, 'title' => true ),
			'ul'     => array(),
			'ol'     => array(),
			'li'     => array(),
		);

		return wp_kses( $content, $allowed_tags );
	}

	/**
	 * Validate content input.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value Value to validate.
	 * @return bool|string
	 */
	public function validate_content( $value ) {
		// Allow empty content when blocks are provided.
		if ( empty( $value ) ) {
			return true;
		}

		// Check content length (reasonable limit for API).
		if ( strlen( $value ) > 100000 ) {
			return __( 'Content is too long. Please reduce content size.', 'inclusive-language-checker' );
		}

		return true;
	}

	/**
	 * Sanitize blocks data input.
	 *
	 * @since 1.0.0
	 *
	 * @param array $blocks Blocks data to sanitize.
	 * @return array Sanitized blocks data.
	 */
	public function sanitize_blocks_data( $blocks ) {
		if ( ! is_array( $blocks ) ) {
			return array();
		}

		$sanitized_blocks = array();

		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}

			$sanitized_block = array(
				'clientId' => isset( $block['clientId'] ) ? sanitize_text_field( $block['clientId'] ) : '',
				'name'     => isset( $block['name'] ) ? sanitize_text_field( $block['name'] ) : '',
			);

			// Sanitize attributes if present.
			if ( isset( $block['attributes'] ) && is_array( $block['attributes'] ) ) {
				$sanitized_block['attributes'] = $this->sanitize_block_attributes( $block['attributes'] );
			}

			$sanitized_blocks[] = $sanitized_block;
		}

		return $sanitized_blocks;
	}

	/**
	 * Sanitize block attributes.
	 *
	 * @since 1.0.0
	 *
	 * @param array $attributes Block attributes.
	 * @return array Sanitized attributes.
	 */
	private function sanitize_block_attributes( $attributes ) {
		$sanitized = array();

		foreach ( $attributes as $key => $value ) {
			$key = sanitize_key( $key );

			if ( is_string( $value ) ) {
				$sanitized[ $key ] = $this->sanitize_content( $value );
			} elseif ( is_array( $value ) ) {
				$sanitized[ $key ] = array_map( array( $this, 'sanitize_content' ), $value );
			} else {
				$sanitized[ $key ] = $value;
			}
		}

		return $sanitized;
	}

	/**
	 * Validate blocks data input.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value Value to validate.
	 * @return bool|string
	 */
	public function validate_blocks_data( $value ) {
		if ( ! is_array( $value ) ) {
			return __( 'Blocks data must be an array.', 'inclusive-language-checker' );
		}

		// Check reasonable limit for number of blocks.
		if ( count( $value ) > 100 ) {
			return __( 'Too many blocks provided. Please reduce the number of blocks.', 'inclusive-language-checker' );
		}

		return true;
	}

	/**
	 * Analyze content for inclusive language issues.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public function analyze_content( $request ) {
		try {
			$title   = $request->get_param( 'title' );
			$content = $request->get_param( 'content' );
			$blocks  = $request->get_param( 'blocks' );

			// Validate that we have something to analyze.
			if ( empty( $title ) && empty( $content ) && empty( $blocks ) ) {
				return new WP_Error(
					'empty_content',
					__( 'Please provide content to analyze.', 'inclusive-language-checker' ),
					array( 'status' => 400 )
				);
			}

			// If blocks are provided, extract content from them.
			if ( ! empty( $blocks ) ) {
				$extracted_content = $this->extract_content_from_blocks( $blocks );
				if ( empty( $content ) ) {
					$content = $extracted_content;
				}
			}

			// Call AI service to analyze content.
			$ai_result = $this->ai_service->analyze_content( $title, $content );

			// If we have blocks data, map issues to block positions.
			if ( ! empty( $blocks ) && ! empty( $ai_result['issues'] ) ) {
				$mapped_issues = $this->text_analyzer->map_issues_to_blocks(
					$ai_result['issues'],
					$blocks
				);

				// Build block mapping data.
				$block_mapping = $this->text_analyzer->build_block_mapping(
					$mapped_issues,
					$blocks
				);

				// Update result with mapped issues and block mapping.
				$ai_result['issues'] = $mapped_issues;
				$ai_result['blockMapping'] = $block_mapping;
			}

			// Return formatted response.
			return new WP_REST_Response(
				array(
					'success' => true,
					'data'    => $ai_result,
				),
				200
			);

		} catch ( Exception $e ) {
			// Log error for debugging.
			error_log( 'Inclusive Language Checker API Error: ' . $e->getMessage() );

			// Return error response.
			return new WP_Error(
				'analysis_failed',
				__( 'Unable to analyze content. Please try again.', 'inclusive-language-checker' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Extract content from blocks data.
	 *
	 * @since 1.0.0
	 *
	 * @param array $blocks Blocks data.
	 * @return string Combined content text.
	 */
	private function extract_content_from_blocks( array $blocks ): string {
		$content_parts = array();

		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) || empty( $block['attributes'] ) ) {
				continue;
			}

			$attributes = $block['attributes'];
			$text = '';

			// Extract text based on block type.
			if ( isset( $attributes['content'] ) && is_string( $attributes['content'] ) ) {
				$text = $attributes['content'];
			} elseif ( isset( $attributes['values'] ) && is_string( $attributes['values'] ) ) {
				$text = $attributes['values'];
			} elseif ( isset( $attributes['text'] ) && is_string( $attributes['text'] ) ) {
				$text = $attributes['text'];
			}

			if ( ! empty( $text ) ) {
				// Clean HTML and add to content.
				$clean_text = wp_strip_all_tags( $text );
				$clean_text = html_entity_decode( $clean_text, ENT_QUOTES | ENT_HTML5 );
				$content_parts[] = trim( $clean_text );
			}
		}

		return implode( "\n\n", array_filter( $content_parts ) );
	}
}
