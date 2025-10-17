<?php
/**
 * AI Service wrapper for WP Inclusive Language Checker.
 *
 * Handles communication with AI Services plugin for content analysis.
 *
 * @package WPInclusiveLanguageChecker
 * @since 1.0.0
 */

use Felix_Arntz\AI_Services\Services\API\Enums\AI_Capability;
use Felix_Arntz\AI_Services\Services\API\Helpers;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AI Service class.
 *
 * @since 1.0.0
 */
class Inclusive_Language_Checker_AI_Service {

	/**
	 * Analyze content for inclusive language issues.
	 *
	 * @since 1.0.0
	 *
	 * @param string $title   Post title.
	 * @param string $content Post content.
	 * @return array Analysis results.
	 * @throws Exception If analysis fails.
	 */
	public function analyze_content( $title, $content ) {
		// Validate inputs.
		if ( empty( $title ) && empty( $content ) ) {
			throw new Exception( __( 'Both title and content cannot be empty.', 'inclusive-language-checker' ) );
		}

		// Prepare the AI prompt.
		$prompt = $this->prepare_prompt( $title, $content );

		// Call AI service.
		$ai_response = $this->call_ai_service( $prompt );

		// Process and format the response.
		return $this->process_response( $ai_response );
	}

	/**
	 * Prepare the AI prompt for content analysis.
	 *
	 * @since 1.0.0
	 *
	 * @param string $title   Post title.
	 * @param string $content Post content.
	 * @return string Formatted prompt.
	 */
	private function prepare_prompt( $title, $content ) {
		$prompt_template = '

You are an inclusive language expert helping to create more welcoming and bias-free content.
Analyze the following post title and content for inclusive language issues.
Be concise and granular in your analysis.

Check for these categories of bias:
1. Gender bias or non-inclusive gender language
2. Ableist language or disability-related bias
3. Age-related bias or ageist language
4. Cultural insensitivity or ethnocentric assumptions
5. Socioeconomic bias or classist language
6. Religious or belief-based bias
7. LGBTQ+ exclusionary language
8. Mental health stigmatizing language

For each issue found, provide:
- "text": The exact problematic phrase (quote it precisely)
- "location": Whether it\'s in the "title" or "content"
- "category": The type of bias from the list above
- "severity": Rate as "low", "medium", or "high" based on potential harm
- "reason": A brief explanation of why this language might be problematic
- "suggestion": Specific alternative wording that is more inclusive
- "education": Educational context explaining the importance of this change and its impact on readers

Return a JSON object with this structure:
{
  "hasIssues": boolean,
  "summary": "Brief overall assessment",
  "issues": [array of issue objects as described above]
}

If no issues are found, return hasIssues: false with an encouraging summary.

Post Title:
%s

Post Content:
%s';

		return sprintf(
			$prompt_template,
			$this->sanitize_for_prompt( $title ),
			$this->sanitize_for_prompt( $content )
		);
	}

	/**
	 * Sanitize content for AI prompt.
	 *
	 * @since 1.0.0
	 *
	 * @param string $content Content to sanitize.
	 * @return string Sanitized content.
	 */
	private function sanitize_for_prompt( $content ) {
		// Remove HTML tags but preserve line breaks.
		$content = wp_strip_all_tags( $content );

		// Decode HTML entities.
		$content = html_entity_decode( $content, ENT_QUOTES | ENT_HTML5 );

		// Trim whitespace.
		$content = trim( $content );

		return $content;
	}

	/**
	 * Call the AI Services plugin API.
	 *
	 * @since 1.0.0
	 *
	 * @param string $prompt Prompt to send to AI.
	 * @return string AI response text.
	 * @throws Exception If AI service is unavailable or fails.
	 */
	private function call_ai_service( $prompt ) {
		// Check if AI Services plugin is available and has services.
		if ( ! function_exists( 'ai_services' ) ) {
			throw new Exception( __( 'AI Services plugin is not available.', 'inclusive-language-checker' ) );
		}

		if ( ! ai_services()->has_available_services() ) {
			throw new Exception( __( 'No AI services are configured. Please configure an AI service in the plugin settings.', 'inclusive-language-checker' ) );
		}

		try {
			// Get the available AI service.
			$service = ai_services()->get_available_service('openai');

			// Generate text using the AI service.
			$candidates = $service
				->get_model(
					array(
						'feature'      => 'wp-inclusive-language-checker',
						'capabilities' => array( AI_Capability::TEXT_GENERATION ),
						'model'        => 'gpt-4o-mini',
					)
				)
				->generate_text( $prompt );

			// Extract text from the response using AI Services helpers.
			$text = Helpers::get_text_from_contents(
				Helpers::get_candidate_contents( $candidates )
			);

			if ( empty( $text ) ) {
				throw new Exception( __( 'Empty response from AI service.', 'inclusive-language-checker' ) );
			}

			return $text;

		} catch ( Exception $e ) {
			// Log the error.
			error_log( 'Inclusive Language Checker AI Service Error: ' . $e->getMessage() );

			// Re-throw with user-friendly message.
			throw new Exception( __( 'AI service temporarily unavailable. Please try again later.', 'inclusive-language-checker' ) );
		}
	}

	/**
	 * Process AI response and format results.
	 *
	 * @since 1.0.0
	 *
	 * @param string $response Raw AI response text.
	 * @return array Formatted results.
	 * @throws Exception If response processing fails.
	 */
	private function process_response( $response ) {
		try {
			if ( empty( $response ) ) {
				throw new Exception( __( 'Empty response from AI service.', 'inclusive-language-checker' ) );
			}

			// Try to parse JSON response.
			$parsed = json_decode( $response, true );

			if ( json_last_error() !== JSON_ERROR_NONE ) {
				// If JSON parsing fails, try to extract JSON from text response.
				$parsed = $this->extract_json_from_text( $response );
			}

			if ( ! is_array( $parsed ) ) {
				throw new Exception( __( 'Invalid response format from AI service.', 'inclusive-language-checker' ) );
			}

			// Validate required fields.
			if ( ! isset( $parsed['hasIssues'] ) ) {
				$parsed['hasIssues'] = ! empty( $parsed['issues'] );
			}

			if ( ! isset( $parsed['summary'] ) ) {
				$parsed['summary'] = $parsed['hasIssues']
					? __( 'Issues found that could be more inclusive.', 'inclusive-language-checker' )
					: __( 'Content appears to be inclusive and welcoming.', 'inclusive-language-checker' );
			}

			if ( ! isset( $parsed['issues'] ) ) {
				$parsed['issues'] = array();
			}

			// Validate and sanitize issues array.
			$parsed['issues'] = $this->validate_issues( $parsed['issues'] );

			return $parsed;

		} catch ( Exception $e ) {
			error_log( 'Inclusive Language Checker Response Processing Error: ' . $e->getMessage() );
			throw new Exception( __( 'Unable to process AI response. Please try again.', 'inclusive-language-checker' ) );
		}
	}

	/**
	 * Extract JSON from text response.
	 *
	 * @since 1.0.0
	 *
	 * @param string $text Text containing JSON.
	 * @return array|null Parsed JSON or null.
	 */
	private function extract_json_from_text( $text ) {
		// Look for JSON object in the text.
		preg_match( '/\{.*\}/s', $text, $matches );

		if ( empty( $matches ) ) {
			return null;
		}

		$json = $matches[0];
		$parsed = json_decode( $json, true );

		return ( json_last_error() === JSON_ERROR_NONE ) ? $parsed : null;
	}

	/**
	 * Validate and sanitize issues array.
	 *
	 * @since 1.0.0
	 *
	 * @param array $issues Raw issues array.
	 * @return array Validated issues.
	 */
	private function validate_issues( $issues ) {
		if ( ! is_array( $issues ) ) {
			return array();
		}

		$valid_issues = array();
		$required_fields = array( 'text', 'location', 'category', 'severity', 'reason', 'suggestion' );

		foreach ( $issues as $issue ) {
			if ( ! is_array( $issue ) ) {
				continue;
			}

			// Check required fields.
			$has_required = true;
			foreach ( $required_fields as $field ) {
				if ( ! isset( $issue[ $field ] ) || empty( $issue[ $field ] ) ) {
					$has_required = false;
					break;
				}
			}

			if ( ! $has_required ) {
				continue;
			}

			// Sanitize and validate individual fields.
			$valid_issue = array(
				'text'       => sanitize_text_field( $issue['text'] ),
				'location'   => in_array( $issue['location'], array( 'title', 'content' ), true ) ? $issue['location'] : 'content',
				'category'   => sanitize_text_field( $issue['category'] ),
				'severity'   => in_array( $issue['severity'], array( 'low', 'medium', 'high' ), true ) ? $issue['severity'] : 'medium',
				'reason'     => sanitize_text_field( $issue['reason'] ),
				'suggestion' => sanitize_text_field( $issue['suggestion'] ),
				'education'  => isset( $issue['education'] ) ? sanitize_text_field( $issue['education'] ) : '',
			);

			$valid_issues[] = $valid_issue;
		}

		return $valid_issues;
	}
}
