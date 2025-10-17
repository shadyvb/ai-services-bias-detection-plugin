/**
 * Check Button Component
 *
 * Simplified button component for triggering inclusive language analysis
 * and managing annotations display.
 *
 * @package
 * @since 1.0.0
 */

import { useState } from '@wordpress/element';
import { Button, Spinner, Notice } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';
import { useAnnotationManager } from './AnnotationManager';

/**
 * Check Button Component.
 *
 * Provides button to trigger analysis and displays annotation statistics.
 *
 * @since 1.0.0
 * @return {JSX.Element} The button component.
 */
const CheckButton = () => {
	const [ isChecking, setIsChecking ] = useState( false );
	const [ error, setError ] = useState( null );
	const [ lastResults, setLastResults ] = useState( null );

	// Get annotation manager hook.
	const {
		isProcessing,
		addAnnotations,
		clearAnnotations,
		getAnnotationStats,
		hasAnnotations,
	} = useAnnotationManager();

	// Get current editor data.
	const { title, content, blocks } = useSelect( ( select ) => {
		const editor = select( 'core/block-editor' );
		const postEditor = select( 'core/editor' );

		return {
			title: postEditor?.getEditedPostAttribute( 'title' ) || '',
			content: postEditor?.getEditedPostContent() || '',
			blocks: editor?.getBlocks() || [],
		};
	}, [] );

	/**
	 * Check content for inclusive language issues.
	 *
	 * @since 1.0.0
	 */
	const checkContent = async () => {
		setIsChecking( true );
		setError( null );

		try {
			// Prepare blocks data for API.
			const blocksData = blocks.map( ( block ) => ( {
				clientId: block.clientId,
				name: block.name,
				attributes: block.attributes || {},
			} ) );

			// Call API with blocks data.
			const response = await apiFetch( {
				path: '/inclusive-checker/v1/analyze',
				method: 'POST',
				data: {
					title: title || '',
					content: content || '',
					blocks: blocksData,
				},
			} );

			if ( response.success && response.data ) {
				setLastResults( response.data );

				// If issues found with block mapping, add annotations.
				if (
					response.data.hasIssues &&
					response.data.issues &&
					response.data.issues.length > 0
				) {
					await addAnnotations( response.data.issues );
				} else {
					// Clear annotations if no issues found.
					await clearAnnotations();
				}
			} else {
				throw new Error(
					__( 'Analysis failed', 'inclusive-language-checker' )
				);
			}
		} catch ( err ) {
			setError(
				err.message ||
					__(
						'Unable to check content. Please try again.',
						'inclusive-language-checker'
					)
			);
		} finally {
			setIsChecking( false );
		}
	};

	/**
	 * Clear all annotations and results.
	 *
	 * @since 1.0.0
	 */
	const handleClearAnnotations = async () => {
		await clearAnnotations();
		setLastResults( null );
		setError( null );
	};

	/**
	 * Check if content is available to analyze.
	 *
	 * @since 1.0.0
	 * @return {boolean} Whether content is available.
	 */
	const hasContent = () => {
		return (
			( title && title.trim() ) ||
			( content && content.trim() ) ||
			( blocks && blocks.length > 0 )
		);
	};

	/**
	 * Get summary text for current results.
	 *
	 * @since 1.0.0
	 * @return {string} Summary text.
	 */
	const getSummaryText = () => {
		if ( ! lastResults ) {
			return '';
		}

		if ( ! lastResults.hasIssues ) {
			return __(
				'✅ Content appears to be inclusive and welcoming!',
				'inclusive-language-checker'
			);
		}

		const stats = getAnnotationStats();
		if ( stats.total === 0 ) {
			return (
				lastResults.summary ||
				__(
					'Issues found but could not be highlighted',
					'inclusive-language-checker'
				)
			);
		}

		const summaryParts = [`📍 ${stats.total} issues highlighted`];

		if ( stats.high > 0 ) {
			summaryParts.push( `🔴 ${ stats.high } high` );
		}
		if ( stats.medium > 0 ) {
			summaryParts.push( `🟠 ${ stats.medium } medium` );
		}
		if ( stats.low > 0 ) {
			summaryParts.push( `🔵 ${ stats.low } low` );
		}

		return summaryParts.join( ' • ' );
	};

	// Determine button state.
	const isButtonDisabled = isChecking || isProcessing || ! hasContent();
	const showClearButton = hasAnnotations() && ! isChecking && ! isProcessing;
	const showSummary = lastResults && ! isChecking && ! error;

	return (
		<div className="ilc-check-button-container">
			{ /* Main Check Button */ }
			<Button
				variant="primary"
				onClick={ checkContent }
				disabled={ isButtonDisabled }
				className="ilc-check-button"
			>
				{ isChecking || isProcessing ? (
					<>
						<Spinner />
						{ isChecking
							? __('Analyzing…', 'inclusive-language-checker')
							: __('Highlighting…', 'inclusive-language-checker')
						}
					</>
				) : (
					__(
						'Check for Inclusive Language',
						'inclusive-language-checker'
					)
				) }
			</Button>

			{ /* Clear Button */ }
			{ showClearButton && (
				<Button
					variant="secondary"
					onClick={ handleClearAnnotations }
					className="ilc-clear-button"
				>
					{ __( 'Clear Highlights', 'inclusive-language-checker' ) }
				</Button>
			) }

			{ /* Error Notice */ }
			{ error && (
				<Notice
					status="error"
					onRemove={ () => setError( null ) }
					className="ilc-error-notice"
				>
					{ error }
				</Notice>
			) }

			{ /* Results Summary */ }
			{ showSummary && (
				<div className="ilc-results-summary">
					<p className="ilc-summary-text">{ getSummaryText() }</p>
					{ lastResults.hasIssues && hasAnnotations() && (
						<p className="ilc-help-text">
							{ __(
								'💡 Hover over highlighted text to see suggestions',
								'inclusive-language-checker'
							) }
						</p>
					) }
				</div>
			) }

			{ /* No Content Message */ }
			{ ! hasContent() && ! error && ! lastResults && (
				<p className="ilc-no-content-message">
					{ __(
						'Add some content to your post to check for inclusive language.',
						'inclusive-language-checker'
					) }
				</p>
			) }
		</div>
	);
};

export default CheckButton;
