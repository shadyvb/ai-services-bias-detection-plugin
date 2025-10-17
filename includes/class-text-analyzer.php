<?php
/**
 * Text Analyzer for WP Inclusive Language Checker.
 *
 * Maps AI analysis results to specific block positions and text ranges
 * for WordPress Gutenberg block annotations.
 *
 * @package WPInclusiveLanguageChecker
 * @since 1.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Text Analyzer class.
 *
 * Handles mapping of AI-identified issues to specific block positions
 * and text ranges for annotation display.
 *
 * @since 1.0.0
 */
class Inclusive_Language_Checker_Text_Analyzer {

	/**
	 * Map AI issues to block client IDs and text ranges.
	 *
	 * Takes AI analysis results and maps them to specific blocks and character
	 * positions within those blocks for annotation display.
	 *
	 * @since 1.0.0
	 *
	 * @param array $issues AI analysis issues.
	 * @param array $blocks Block data from the editor.
	 * @return array Enhanced issues with block mapping information.
	 */
	public function map_issues_to_blocks( array $issues, array $blocks ): array {
		if ( empty( $issues ) || empty( $blocks ) ) {
			return array();
		}

		$mapped_issues = array();
		$block_content_map = $this->build_block_content_map( $blocks );

		foreach ( $issues as $issue ) {
			if ( ! isset( $issue['text'] ) || empty( $issue['text'] ) ) {
				continue;
			}

			$search_text = trim( $issue['text'] );
			$block_mapping = $this->find_text_in_blocks( $search_text, $block_content_map, $issue );

			if ( $block_mapping ) {
				// Add block mapping info to the issue.
				$enhanced_issue = array_merge( $issue, $block_mapping );
				$mapped_issues[] = $enhanced_issue;
			} else {
				// Log unmapped issues for debugging.
				error_log( "Inclusive Language Checker: Could not map issue text to block: {$search_text}" );
			}
		}

		return $mapped_issues;
	}

	/**
	 * Build a map of block content for efficient searching.
	 *
	 * Creates an indexed map of all text content in blocks along with
	 * their metadata for fast text position lookups.
	 *
	 * @since 1.0.0
	 *
	 * @param array $blocks Block data from editor.
	 * @return array Indexed block content map.
	 */
	private function build_block_content_map( array $blocks ): array {
		$content_map = array();

		foreach ( $blocks as $block ) {
			if ( ! isset( $block['clientId'] ) ) {
				continue;
			}

			$text_content = $this->extract_text_from_block( $block );

			if ( empty( $text_content ) ) {
				continue;
			}

			$content_map[] = array(
				'clientId'     => $block['clientId'],
				'blockName'    => $block['name'] ?? 'unknown',
				'content'      => $text_content,
				'originalData' => $block,
			);
		}

		return $content_map;
	}

	/**
	 * Extract text content from a block.
	 *
	 * Handles different block types and extracts the main text content
	 * that would be visible to users.
	 *
	 * @since 1.0.0
	 *
	 * @param array $block Block data.
	 * @return string Extracted text content.
	 */
	private function extract_text_from_block( array $block ): string {
		$content = '';
		$block_name = $block['name'] ?? '';
		$attributes = $block['attributes'] ?? array();

		// Handle different block types.
		switch ( $block_name ) {
			case 'core/paragraph':
			case 'core/heading':
			case 'core/quote':
			case 'core/verse':
				$content = $attributes['content'] ?? '';
				break;

			case 'core/list':
				$content = $attributes['values'] ?? '';
				break;

			case 'core/code':
			case 'core/preformatted':
				$content = $attributes['content'] ?? '';
				break;

			default:
				// For unknown blocks, try common content attributes.
				$content = $attributes['content'] ?? $attributes['text'] ?? $attributes['value'] ?? '';
				break;
		}

		// Clean up HTML and return plain text.
		return $this->clean_html_content( $content );
	}

	/**
	 * Clean HTML content and return plain text.
	 *
	 * Removes HTML tags while preserving text structure for accurate
	 * character position mapping.
	 *
	 * @since 1.0.0
	 *
	 * @param string $content HTML content.
	 * @return string Clean plain text.
	 */
	private function clean_html_content( string $content ): string {
		if ( empty( $content ) ) {
			return '';
		}

		// Remove HTML tags but preserve text content.
		$text = wp_strip_all_tags( $content );

		// Decode HTML entities.
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5 );

		// Normalize whitespace but preserve basic structure.
		$text = preg_replace( '/\s+/', ' ', $text );
		$text = trim( $text );

		return $text;
	}

	/**
	 * Find text position within blocks structure.
	 *
	 * Searches for specific text within the block content map and returns
	 * the block mapping information including character ranges.
	 *
	 * @since 1.0.0
	 *
	 * @param string $search_text Text to find.
	 * @param array  $block_content_map Block content map.
	 * @param array  $issue Original issue for context.
	 * @return array|null Block mapping information or null if not found.
	 */
	private function find_text_in_blocks( string $search_text, array $block_content_map, array $issue ): ?array {
		$location_hint = $issue['location'] ?? 'content';

		// First, try exact match.
		$mapping = $this->find_exact_text_match( $search_text, $block_content_map );
		if ( $mapping ) {
			return $mapping;
		}

		// If exact match fails, try fuzzy matching.
		$mapping = $this->find_fuzzy_text_match( $search_text, $block_content_map );
		if ( $mapping ) {
			return $mapping;
		}

		// If still not found, try word-by-word matching.
		$mapping = $this->find_word_based_match( $search_text, $block_content_map );
		if ( $mapping ) {
			return $mapping;
		}

		return null;
	}

	/**
	 * Find exact text match in blocks.
	 *
	 * Looks for exact string matches within block content.
	 *
	 * @since 1.0.0
	 *
	 * @param string $search_text Text to find.
	 * @param array  $block_content_map Block content map.
	 * @return array|null Block mapping information or null.
	 */
	private function find_exact_text_match( string $search_text, array $block_content_map ): ?array {
		foreach ( $block_content_map as $block_data ) {
			$content = $block_data['content'];
			$position = mb_stripos( $content, $search_text, 0, 'UTF-8' );

			if ( $position !== false ) {
				return array(
					'blockClientId'      => $block_data['clientId'],
					'richTextIdentifier' => $this->get_rich_text_identifier( $block_data['blockName'] ),
					'range'              => array(
						'start' => $position,
						'end'   => $position + mb_strlen( $search_text, 'UTF-8' ),
					),
				);
			}
		}

		return null;
	}

	/**
	 * Find fuzzy text match in blocks.
	 *
	 * Uses more flexible matching for cases where text might have
	 * slight variations or formatting differences.
	 *
	 * @since 1.0.0
	 *
	 * @param string $search_text Text to find.
	 * @param array  $block_content_map Block content map.
	 * @return array|null Block mapping information or null.
	 */
	private function find_fuzzy_text_match( string $search_text, array $block_content_map ): ?array {
		$normalized_search = $this->normalize_text_for_matching( $search_text );

		foreach ( $block_content_map as $block_data ) {
			$content = $block_data['content'];
			$normalized_content = $this->normalize_text_for_matching( $content );

			$position = mb_stripos( $normalized_content, $normalized_search, 0, 'UTF-8' );

			if ( $position !== false ) {
				// Calculate actual position in original content.
				$actual_position = $this->calculate_actual_position( $content, $normalized_content, $position );

				return array(
					'blockClientId'      => $block_data['clientId'],
					'richTextIdentifier' => $this->get_rich_text_identifier( $block_data['blockName'] ),
					'range'              => array(
						'start' => $actual_position,
						'end'   => $actual_position + mb_strlen( $search_text, 'UTF-8' ),
					),
				);
			}
		}

		return null;
	}

	/**
	 * Find word-based match in blocks.
	 *
	 * Breaks down search text into words and tries to find the sequence
	 * even if separated by additional whitespace or punctuation.
	 *
	 * @since 1.0.0
	 *
	 * @param string $search_text Text to find.
	 * @param array  $block_content_map Block content map.
	 * @return array|null Block mapping information or null.
	 */
	private function find_word_based_match( string $search_text, array $block_content_map ): ?array {
		$search_words = preg_split( '/\s+/', trim( $search_text ) );
		if ( count( $search_words ) < 2 ) {
			return null; // Only use this for multi-word phrases.
		}

		foreach ( $block_content_map as $block_data ) {
			$content = $block_data['content'];
			$words = preg_split( '/\s+/', $content );

			$match_start = $this->find_word_sequence( $words, $search_words );
			if ( $match_start !== false ) {
				// Calculate character position from word position.
				$char_position = $this->word_position_to_char_position( $content, $words, $match_start );

				return array(
					'blockClientId'      => $block_data['clientId'],
					'richTextIdentifier' => $this->get_rich_text_identifier( $block_data['blockName'] ),
					'range'              => array(
						'start' => $char_position,
						'end'   => $char_position + mb_strlen( $search_text, 'UTF-8' ),
					),
				);
			}
		}

		return null;
	}

	/**
	 * Normalize text for fuzzy matching.
	 *
	 * @since 1.0.0
	 *
	 * @param string $text Text to normalize.
	 * @return string Normalized text.
	 */
	private function normalize_text_for_matching( string $text ): string {
		// Remove extra whitespace.
		$text = preg_replace( '/\s+/', ' ', $text );

		// Remove punctuation for more flexible matching.
		$text = preg_replace( '/[^\w\s]/u', '', $text );

		return strtolower( trim( $text ) );
	}

	/**
	 * Calculate actual character position in original text.
	 *
	 * @since 1.0.0
	 *
	 * @param string $original Original text.
	 * @param string $normalized Normalized text.
	 * @param int    $normalized_position Position in normalized text.
	 * @return int Position in original text.
	 */
	private function calculate_actual_position( string $original, string $normalized, int $normalized_position ): int {
		// This is a simplified approach - for production use, more sophisticated mapping would be needed.
		$ratio = mb_strlen( $original, 'UTF-8' ) / max( 1, mb_strlen( $normalized, 'UTF-8' ) );
		return (int) round( $normalized_position * $ratio );
	}

	/**
	 * Find word sequence in text.
	 *
	 * @since 1.0.0
	 *
	 * @param array $content_words Words from content.
	 * @param array $search_words Words to find.
	 * @return int|false Starting word index or false.
	 */
	private function find_word_sequence( array $content_words, array $search_words ) {
		$content_count = count( $content_words );
		$search_count = count( $search_words );

		if ( $search_count > $content_count ) {
			return false;
		}

		for ( $i = 0; $i <= $content_count - $search_count; $i++ ) {
			$match = true;
			for ( $j = 0; $j < $search_count; $j++ ) {
				if ( strcasecmp( $content_words[ $i + $j ], $search_words[ $j ] ) !== 0 ) {
					$match = false;
					break;
				}
			}
			if ( $match ) {
				return $i;
			}
		}

		return false;
	}

	/**
	 * Convert word position to character position.
	 *
	 * @since 1.0.0
	 *
	 * @param string $content Full content.
	 * @param array  $words Word array.
	 * @param int    $word_index Word index.
	 * @return int Character position.
	 */
	private function word_position_to_char_position( string $content, array $words, int $word_index ): int {
		if ( $word_index === 0 ) {
			return 0;
		}

		$search_text = implode( ' ', array_slice( $words, 0, $word_index ) );
		return mb_strlen( $search_text, 'UTF-8' ) + 1; // +1 for the space.
	}

	/**
	 * Get rich text identifier for block type.
	 *
	 * Determines the appropriate RichText identifier based on block type.
	 *
	 * @since 1.0.0
	 *
	 * @param string $block_name Block name.
	 * @return string Rich text identifier.
	 */
	private function get_rich_text_identifier( string $block_name ): string {
		switch ( $block_name ) {
			case 'core/heading':
				return 'content';
			case 'core/paragraph':
				return 'content';
			case 'core/quote':
				return 'value';
			case 'core/list':
				return 'values';
			default:
				return 'content'; // Default fallback.
		}
	}

	/**
	 * Build block mapping response data.
	 *
	 * Creates the block mapping section of the API response that provides
	 * additional context about which blocks contain issues.
	 *
	 * @since 1.0.0
	 *
	 * @param array $mapped_issues Issues with block mapping.
	 * @param array $blocks Original block data.
	 * @return array Block mapping data.
	 */
	public function build_block_mapping( array $mapped_issues, array $blocks ): array {
		$block_mapping = array();

		// Group issues by block client ID.
		$issues_by_block = array();
		foreach ( $mapped_issues as $index => $issue ) {
			if ( isset( $issue['blockClientId'] ) ) {
				$client_id = $issue['blockClientId'];
				if ( ! isset( $issues_by_block[ $client_id ] ) ) {
					$issues_by_block[ $client_id ] = array();
				}
				$issues_by_block[ $client_id ][] = $index;
			}
		}

		// Build mapping data.
		foreach ( $blocks as $block ) {
			$client_id = $block['clientId'] ?? null;
			if ( ! $client_id ) {
				continue;
			}

			if ( isset( $issues_by_block[ $client_id ] ) ) {
				$block_mapping[ $client_id ] = array(
					'blockType'   => $block['name'] ?? 'unknown',
					'content'     => $this->extract_text_from_block( $block ),
					'annotations' => $issues_by_block[ $client_id ],
				);
			}
		}

		return $block_mapping;
	}
}
