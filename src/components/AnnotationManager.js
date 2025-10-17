/**
 * Annotation Manager Component
 *
 * Manages block annotations for inclusive language issues.
 * Handles creation, removal, and interaction with WordPress Gutenberg annotations API.
 *
 * @package
 * @since 1.0.0
 */

import { useState, useCallback, useEffect } from '@wordpress/element';
import { useDispatch } from '@wordpress/data';
import '@wordpress/annotations';

/**
 * Annotation source identifier.
 *
 * @since 1.0.0
 * @type {string}
 */
const ANNOTATION_SOURCE = 'inclusive-language-checker';

/**
 * Custom hook for managing inclusive language annotations.
 *
 * Provides methods to add, remove, and manage annotations in the editor.
 *
 * @since 1.0.0
 * @return {Object} Annotation management methods and state.
 */
export const useAnnotationManager = () => {
	const [ annotations, setAnnotations ] = useState( [] );
	const [ isProcessing, setIsProcessing ] = useState( false );

	// Get annotation dispatch methods (using experimental API).
	const {
		__experimentalAddAnnotation: addAnnotation,
		__experimentalRemoveAnnotation: removeAnnotation,
		__experimentalRemoveAnnotationsBySource: removeAnnotationsBySource
	} = useDispatch( 'core/annotations' );

	/**
	 * Add annotations for issues to the editor.
	 *
	 * @since 1.0.0
	 *
	 * @param {Array} issues Array of issue objects with block mapping data.
	 */
	const addAnnotations = useCallback(
		async ( issues ) => {
			if (
				! issues ||
				! Array.isArray( issues ) ||
				issues.length === 0
			) {
				return;
			}

			setIsProcessing( true );

			try {
				// Clear any existing annotations first.
				await clearAnnotations();

				// Filter issues that have block mapping data.
				const mappedIssues = issues.filter(
					( issue ) =>
						issue.blockClientId &&
						issue.range &&
						typeof issue.range.start === 'number' &&
						typeof issue.range.end === 'number'
				);

				if ( mappedIssues.length === 0 ) {
					setIsProcessing( false );
					return;
				}

				// Add annotations for each mapped issue.
				const annotationPromises = mappedIssues.map(
					( issue, index ) => {
						const annotationData = {
							source: ANNOTATION_SOURCE,
							blockClientId: issue.blockClientId,
							richTextIdentifier:
								issue.richTextIdentifier || 'content',
							range: {
								start: issue.range.start,
								end: issue.range.end,
							},
							// Store additional data for tooltip display.
							__unstableAnnotationData: {
								id: `${ ANNOTATION_SOURCE }-${ index }`,
								severity: issue.severity || 'medium',
								category: issue.category || 'Unknown',
								text: issue.text || '',
								reason: issue.reason || '',
								suggestion: issue.suggestion || '',
								education: issue.education || '',
							},
						};

						return addAnnotation( annotationData );
					}
				);

				// Wait for all annotations to be added.
				await Promise.all( annotationPromises );

				// Update local state.
				setAnnotations( mappedIssues );

				// Add custom CSS classes for severity styling.
				setTimeout( () => {
					addSeverityClasses( mappedIssues );
				}, 100 );
		} catch ( error ) {
			// Handle annotation errors silently in production
		} finally {
				setIsProcessing( false );
			}
		},
		[ addAnnotation ]
	);

	/**
	 * Clear all inclusive language annotations.
	 *
	 * @since 1.0.0
	 */
	const clearAnnotations = useCallback( async () => {
		try {
			await removeAnnotationsBySource( ANNOTATION_SOURCE );
			setAnnotations( [] );
			removeSeverityClasses();
		} catch ( error ) {
			// Handle clear annotation errors silently in production
		}
	}, [ removeAnnotationsBySource ] );

	/**
	 * Remove a specific annotation by its data.
	 *
	 * @since 1.0.0
	 *
	 * @param {Object} annotationData Annotation data to remove.
	 */
	const removeSpecificAnnotation = useCallback(
		async ( annotationData ) => {
			try {
				await removeAnnotation( {
					source: ANNOTATION_SOURCE,
					blockClientId: annotationData.blockClientId,
					richTextIdentifier:
						annotationData.richTextIdentifier || 'content',
					range: annotationData.range,
				} );

				// Update local state.
				setAnnotations( ( prev ) =>
					prev.filter(
						( ann ) =>
							ann.blockClientId !==
								annotationData.blockClientId ||
							ann.range.start !== annotationData.range.start ||
							ann.range.end !== annotationData.range.end
					)
				);
		} catch ( error ) {
			// Handle specific annotation removal errors silently in production
		}
		},
		[ removeAnnotation ]
	);

	/**
	 * Add CSS classes for severity-based styling.
	 *
	 * @since 1.0.0
	 *
	 * @param {Array} issues Issues to add classes for.
	 */
	const addSeverityClasses = useCallback( ( issues ) => {
		// Create issue mapping for efficient lookup (both exact and partial matches)
		const issueMap = new Map();
		const partialMatchMap = new Map();

		issues.forEach( ( issue ) => {
			if ( issue.text ) {
				const issueText = issue.text.trim();
				issueMap.set( issueText, issue );

				// Also create entries for partial matches
				// Split issue text into words for partial matching
				const words = issueText.toLowerCase().split( /\s+/ );
				for ( let i = 0; i < words.length; i++ ) {
					for ( let j = i + 1; j <= words.length; j++ ) {
						const fragment = words.slice( i, j ).join( ' ' );
						if ( fragment.length > 2 ) { // Only fragments longer than 2 chars
							partialMatchMap.set( fragment, issue );
						}
					}
				}
			}
		} );

		// Function to find best matching issue for a text fragment
		const findMatchingIssue = ( text ) => {
			const cleanText = text.trim().toLowerCase();

			// Try exact match first
			const exactMatch = issueMap.get( text.trim() );
			if ( exactMatch ) {
				return exactMatch;
			}

			// Try partial match
			const partialMatch = partialMatchMap.get( cleanText );
			if ( partialMatch ) {
				return partialMatch;
			}

			// Try substring matching as last resort
			for ( const [ issueText, issue ] of issueMap ) {
				const lowerIssueText = issueText.toLowerCase();
				if ( lowerIssueText.includes( cleanText ) || cleanText.includes( lowerIssueText ) ) {
					return issue;
				}
			}

			return null;
		};

		// Function to setup annotation element with data and events
		const setupAnnotationElement = ( element ) => {
			const text = element.textContent?.trim();
			const issueData = findMatchingIssue( text );

			if ( issueData ) {
				const severity = issueData.severity || 'medium';
				element.classList.add( `ilc-severity-${ severity }` );
				element.setAttribute( 'data-ilc-issue', JSON.stringify( issueData ) );
				element.style.cursor = 'help';
				element.title = `${ issueData.category || 'Issue' }: ${ issueData.text }`;

				// Add event listeners directly
				element.addEventListener( 'mouseenter', () => {
					// Clear any pending hide timer
					if ( window.ilcTooltipHideTimer ) {
						clearTimeout( window.ilcTooltipHideTimer );
					}
					showTooltip( element, issueData );
				} );

				element.addEventListener( 'mouseleave', () => {
					// Delay hiding to allow moving to tooltip
					window.ilcTooltipHideTimer = setTimeout( hideTooltip, 300 );
				} );

				element.addEventListener( 'click', ( e ) => {
					e.preventDefault();
					e.stopPropagation();
					showModal( issueData );
				} );
			}
		};

		// Get iframe document
		const iframe = document.querySelector( 'iframe[name="editor-canvas"]' );
		if ( ! iframe || ! iframe.contentDocument ) {
			return;
		}

		const iframeDoc = iframe.contentDocument;

		// Process existing elements immediately
		const existingElements = iframeDoc.querySelectorAll( `.annotation-text-${ ANNOTATION_SOURCE }` );
		existingElements.forEach( setupAnnotationElement );

		// Set up MutationObserver for future elements
		if ( window.ilcAnnotationObserver ) {
			window.ilcAnnotationObserver.disconnect();
		}

		const observer = new MutationObserver( ( mutations ) => {
			mutations.forEach( ( mutation ) => {
				mutation.addedNodes.forEach( ( node ) => {
					if ( node.nodeType === Node.ELEMENT_NODE ) {
						if ( node.classList && node.classList.contains( `annotation-text-${ ANNOTATION_SOURCE }` ) ) {
							setupAnnotationElement( node );
						}
						const annotations = node.querySelectorAll && node.querySelectorAll( `.annotation-text-${ ANNOTATION_SOURCE }` );
						if ( annotations ) {
							annotations.forEach( setupAnnotationElement );
						}
					}
				} );
			} );
		} );

		observer.observe( iframeDoc.body, { childList: true, subtree: true } );
		window.ilcAnnotationObserver = observer;
	}, [] );

	/**
	 * Show tooltip for annotation element.
	 *
	 * @since 1.0.0
	 *
	 * @param {Element} element   Target element.
	 * @param {Object}  issueData Issue data.
	 */
	const showTooltip = useCallback( ( element, issueData ) => {
		hideTooltip(); // Remove any existing tooltip

		const tooltip = document.createElement( 'div' );
		tooltip.className = 'ilc-annotation-tooltip';
		tooltip.innerHTML = `
			<div class="ilc-tooltip-header">
				<span class="ilc-severity ilc-severity-${ issueData.severity || 'medium' }">
					${ issueData.severity || 'medium' }
				</span>
				<span class="ilc-category">${ issueData.category || 'Inclusive Language' }</span>
			</div>
			<div class="ilc-tooltip-content">
				<p class="ilc-suggestion"><strong>Suggestion:</strong> ${ issueData.suggestion || 'Consider alternative phrasing.' }</p>
				<p class="ilc-reason">${ issueData.reason || 'This language may not be inclusive.' }</p>
			</div>
			<div class="ilc-tooltip-footer">
				<small>Click for more details</small>
			</div>
		`;

		document.body.appendChild( tooltip );

		// Position tooltip with offset to prevent cursor interference
		const rect = element.getBoundingClientRect();
		tooltip.style.position = 'fixed';
		tooltip.style.top = `${ rect.bottom + 15 }px`; // Increased offset
		tooltip.style.left = `${ rect.left + 10 }px`; // Offset to the right
		tooltip.style.zIndex = '999999';
		tooltip.style.opacity = '0.95'; // 95% opacity (50% transparent would be too faint)
		tooltip.style.pointerEvents = 'auto'; // Allow interaction with tooltip

		// Adjust position if tooltip goes off-screen
		const tooltipRect = tooltip.getBoundingClientRect();
		if ( tooltipRect.right > window.innerWidth ) {
			tooltip.style.left = `${ window.innerWidth - tooltipRect.width - 10 }px`;
		}
		if ( tooltipRect.bottom > window.innerHeight ) {
			tooltip.style.top = `${ rect.top - tooltipRect.height - 15 }px`; // Show above if no room below
		}

		// Prevent tooltip from hiding when cursor moves over it
		tooltip.addEventListener( 'mouseenter', () => {
			clearTimeout( window.ilcTooltipHideTimer );
		} );

		tooltip.addEventListener( 'mouseleave', () => {
			window.ilcTooltipHideTimer = setTimeout( hideTooltip, 300 );
		} );
	}, [] );

	/**
	 * Hide tooltip.
	 *
	 * @since 1.0.0
	 */
	const hideTooltip = useCallback( () => {
		// Clear any pending hide timer
		if ( window.ilcTooltipHideTimer ) {
			clearTimeout( window.ilcTooltipHideTimer );
		}

		const existing = document.querySelector( '.ilc-annotation-tooltip' );
		if ( existing ) {
			existing.remove();
		}
	}, [] );

	/**
	 * Show modal with detailed issue information.
	 *
	 * @since 1.0.0
	 *
	 * @param {Object} issueData Issue data.
	 */
	const showModal = useCallback( ( issueData ) => {
		hideTooltip();

		// For now, show a simple alert. Could be enhanced with a proper modal.
		const details = [
			`Issue: ${ issueData.text }`,
			`Category: ${ issueData.category || 'Inclusive Language' }`,
			`Severity: ${ issueData.severity || 'medium' }`,
			`Suggestion: ${ issueData.suggestion || 'Consider alternative phrasing.' }`,
			`Reason: ${ issueData.reason || 'This language may not be inclusive.' }`
		];

		if ( issueData.education ) {
			details.push( `Learn more: ${ issueData.education }` );
		}

		alert( details.join( '\n\n' ) );
	}, [] );

	/**
	 * Remove severity CSS classes.
	 *
	 * @since 1.0.0
	 */
	const removeSeverityClasses = useCallback( () => {
		// Disconnect MutationObserver
		if ( window.ilcAnnotationObserver ) {
			window.ilcAnnotationObserver.disconnect();
			delete window.ilcAnnotationObserver;
		}

		// Hide any visible tooltips
		hideTooltip();

		// Get iframe document and clean up elements
		const iframe = document.querySelector( 'iframe[name="editor-canvas"]' );
		if ( iframe && iframe.contentDocument ) {
			const annotatedElements = iframe.contentDocument.querySelectorAll(
				`.annotation-text-${ ANNOTATION_SOURCE }`
			);

			annotatedElements.forEach( ( element ) => {
				element.classList.remove(
					'ilc-severity-high',
					'ilc-severity-medium',
					'ilc-severity-low'
				);
				element.removeAttribute( 'data-ilc-issue' );
				element.style.cursor = '';
				element.title = '';

				// Remove event listeners by cloning and replacing element
				const newElement = element.cloneNode( true );
				element.parentNode.replaceChild( newElement, element );
			} );
		}
	}, [] );

	/**
	 * Get annotation count by severity.
	 *
	 * @since 1.0.0
	 *
	 * @return {Object} Count object with severity levels.
	 */
	const getAnnotationStats = useCallback( () => {
		const stats = { high: 0, medium: 0, low: 0, total: annotations.length };

		annotations.forEach( ( annotation ) => {
			const severity = annotation.severity || 'medium';
			if ( stats.hasOwnProperty( severity ) ) {
				stats[ severity ]++;
			}
		} );

		return stats;
	}, [ annotations ] );

	/**
	 * Check if annotations are currently active.
	 *
	 * @since 1.0.0
	 *
	 * @return {boolean} Whether annotations exist.
	 */
	const hasAnnotations = useCallback( () => {
		return annotations.length > 0;
	}, [ annotations ] );

	// Cleanup on unmount.
	useEffect( () => {
		return () => {
			if ( annotations.length > 0 ) {
				clearAnnotations();
			}
		};
	}, [] );

	return {
		annotations,
		isProcessing,
		addAnnotations,
		clearAnnotations,
		removeSpecificAnnotation,
		getAnnotationStats,
		hasAnnotations,
	};
};

/**
 * Annotation Manager Component.
 *
 * Provides a UI for managing annotations but most logic is in the hook.
 *
 * @since 1.0.0
 *
 * @param {Object}   props                     Component props.
 * @param {Array}    props.issues              Issues to annotate.
 * @param {Function} props.onAnnotationsChange Callback when annotations change.
 * @return {null} This component provides hooks only, no UI.
 */
const AnnotationManager = ( { issues, onAnnotationsChange } ) => {
	const {
		annotations,
		isProcessing,
		addAnnotations,
		clearAnnotations,
		getAnnotationStats,
		hasAnnotations,
	} = useAnnotationManager();

	// Handle prop changes.
	useEffect( () => {
		if ( issues && issues.length > 0 ) {
			addAnnotations( issues );
		} else {
			clearAnnotations();
		}
	}, [ issues, addAnnotations, clearAnnotations ] );

	// Notify parent of annotation changes.
	useEffect( () => {
		if ( onAnnotationsChange ) {
			onAnnotationsChange( {
				annotations,
				stats: getAnnotationStats(),
				hasAnnotations: hasAnnotations(),
				isProcessing,
			} );
		}
	}, [
		annotations,
		onAnnotationsChange,
		getAnnotationStats,
		hasAnnotations,
		isProcessing,
	] );

	// This component only manages state, no UI rendering.
	return null;
};

export default AnnotationManager;
