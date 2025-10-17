/**
 * Annotation Tooltip Component
 *
 * Displays detailed information about inclusive language issues
 * when users hover over or click on annotations.
 *
 * @package
 * @since 1.0.0
 */

import { useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Initialize tooltip system for annotations.
 *
 * Sets up event listeners to show/hide tooltips when users interact
 * with annotated text in the editor.
 *
 * @since 1.0.0
 */
export const initializeAnnotationTooltips = () => {
	// Remove existing tooltips first to avoid duplicates.
	removeAnnotationTooltips();

	// Add event listeners for annotation interactions.
	setTimeout( () => {
		const annotatedElements = document.querySelectorAll(
			'.annotation-text-inclusive-language-checker'
		);

		annotatedElements.forEach( ( element ) => {
			// Add hover events for tooltip display.
			element.addEventListener( 'mouseenter', handleAnnotationHover );
			element.addEventListener( 'mouseleave', handleAnnotationLeave );
			element.addEventListener( 'click', handleAnnotationClick );

			// Add visual indication that element is interactive.
			element.style.cursor = 'help';
		} );
	}, 100 );
};

/**
 * Remove tooltip system for annotations.
 *
 * Cleans up event listeners and removes any visible tooltips.
 *
 * @since 1.0.0
 */
export const removeAnnotationTooltips = () => {
	// Remove existing tooltips from DOM.
	const existingTooltips = document.querySelectorAll(
		'.ilc-annotation-tooltip'
	);
	existingTooltips.forEach( ( tooltip ) => tooltip.remove() );

	// Remove event listeners.
	const annotatedElements = document.querySelectorAll(
		'.is-annotated-by-inclusive-language-checker'
	);

	annotatedElements.forEach( ( element ) => {
		element.removeEventListener( 'mouseenter', handleAnnotationHover );
		element.removeEventListener( 'mouseleave', handleAnnotationLeave );
		element.removeEventListener( 'click', handleAnnotationClick );
		element.style.cursor = '';
	} );
};

/**
 * Handle annotation hover event.
 *
 * @since 1.0.0
 *
 * @param {Event} event Mouse enter event.
 */
const handleAnnotationHover = ( event ) => {
	const element = event.target;
	const issueData = getIssueDataFromElement( element );

	if ( ! issueData ) {
		return;
	}

	// Create and show tooltip.
	showTooltip( element, issueData );
};

/**
 * Handle annotation leave event.
 *
 * @since 1.0.0
 */
const handleAnnotationLeave = () => {
	// Hide tooltip after a short delay to allow moving to tooltip.
	setTimeout( () => {
		const tooltip = document.querySelector( '.ilc-annotation-tooltip' );
		if ( tooltip && ! tooltip.matches( ':hover' ) ) {
			hideTooltip();
		}
	}, 300 );
};

/**
 * Handle annotation click event.
 *
 * @since 1.0.0
 *
 * @param {Event} event Click event.
 */
const handleAnnotationClick = ( event ) => {
	event.preventDefault();
	event.stopPropagation();

	const element = event.target;
	const issueData = getIssueDataFromElement( element );

	if ( ! issueData ) {
		return;
	}

	// Show detailed modal for more information.
	showDetailedModal( issueData );
};

/**
 * Get issue data from DOM element.
 *
 * @since 1.0.0
 *
 * @param {Element} element DOM element.
 * @return {Object|null} Issue data or null.
 */
const getIssueDataFromElement = ( element ) => {
	const dataAttr = element.getAttribute( 'data-ilc-issue' );
	if ( ! dataAttr ) {
		return null;
	}

	try {
		return JSON.parse( dataAttr );
	} catch ( e ) {
		// Handle JSON parse errors silently in production
		return null;
	}
};

/**
 * Show tooltip for annotation.
 *
 * @since 1.0.0
 *
 * @param {Element} element   Target element.
 * @param {Object}  issueData Issue data.
 */
const showTooltip = ( element, issueData ) => {
	// Remove any existing tooltip.
	hideTooltip();

	// Create tooltip element.
	const tooltip = document.createElement( 'div' );
	tooltip.className = 'ilc-annotation-tooltip';
	tooltip.innerHTML = createTooltipContent( issueData );

	// Position tooltip relative to the annotated element.
	document.body.appendChild( tooltip );
	positionTooltip( tooltip, element );

	// Add event listener to keep tooltip visible when hovering over it.
	tooltip.addEventListener( 'mouseleave', () => {
		setTimeout( () => {
			if ( tooltip && ! element.matches( ':hover' ) ) {
				hideTooltip();
			}
		}, 100 );
	} );
};

/**
 * Hide tooltip.
 *
 * @since 1.0.0
 */
const hideTooltip = () => {
	const tooltip = document.querySelector( '.ilc-annotation-tooltip' );
	if ( tooltip ) {
		tooltip.remove();
	}
};

/**
 * Create tooltip content HTML.
 *
 * @since 1.0.0
 *
 * @param {Object} issueData Issue data.
 * @return {string} HTML content.
 */
const createTooltipContent = ( issueData ) => {
	const severityEmoji = getSeverityEmoji( issueData.severity );
	const severityText = getSeverityText( issueData.severity );

	return `
		<div class="ilc-tooltip-header">
			<span class="ilc-severity-badge ilc-severity-${ issueData.severity }">
				${ severityEmoji } ${ severityText }
			</span>
			<span class="ilc-category">${ issueData.category || 'Unknown' }</span>
		</div>
		<div class="ilc-tooltip-body">
			<div class="ilc-issue-text">
				<strong>${ __( 'Found:', 'inclusive-language-checker' ) }</strong>
				"${ issueData.text || '' }"
			</div>
			<div class="ilc-suggestion">
				<strong>${ __( 'Suggestion:', 'inclusive-language-checker' ) }</strong>
				"${ issueData.suggestion || '' }"
			</div>
			${
				issueData.reason
					? `
				<div class="ilc-reason">
					<strong>${ __( 'Why:', 'inclusive-language-checker' ) }</strong>
					${ issueData.reason }
				</div>
			`
					: ''
			}
		</div>
		<div class="ilc-tooltip-footer">
			<small>${ __( 'Click for more details', 'inclusive-language-checker' ) }</small>
		</div>
	`;
};

/**
 * Position tooltip relative to target element.
 *
 * @since 1.0.0
 *
 * @param {Element} tooltip Tooltip element.
 * @param {Element} target  Target element.
 */
const positionTooltip = ( tooltip, target ) => {
	const targetRect = target.getBoundingClientRect();
	const tooltipRect = tooltip.getBoundingClientRect();

	let top = targetRect.bottom + window.scrollY + 8;
	let left = targetRect.left + window.scrollX;

	// Adjust if tooltip would go off screen.
	if ( left + tooltipRect.width > window.innerWidth ) {
		left = window.innerWidth - tooltipRect.width - 16;
	}

	if ( left < 16 ) {
		left = 16;
	}

	// If tooltip would go below viewport, show above instead.
	if ( top + tooltipRect.height > window.innerHeight + window.scrollY ) {
		top = targetRect.top + window.scrollY - tooltipRect.height - 8;
	}

	tooltip.style.position = 'absolute';
	tooltip.style.top = `${ top }px`;
	tooltip.style.left = `${ left }px`;
	tooltip.style.zIndex = '999999';
};

/**
 * Show detailed modal for issue.
 *
 * @since 1.0.0
 *
 * @param {Object} issueData Issue data.
 */
const showDetailedModal = ( issueData ) => {
	// Create modal container if it doesn't exist.
	let modalContainer = document.getElementById( 'ilc-modal-container' );
	if ( ! modalContainer ) {
		modalContainer = document.createElement( 'div' );
		modalContainer.id = 'ilc-modal-container';
		document.body.appendChild( modalContainer );
	}

	// Render detailed modal content.
	const modalContent = createDetailedModalContent( issueData );
	modalContainer.innerHTML = modalContent;
	modalContainer.style.display = 'block';

	// Add close event listener.
	const closeBtn = modalContainer.querySelector( '.ilc-modal-close' );
	if ( closeBtn ) {
		closeBtn.addEventListener( 'click', () => {
			modalContainer.style.display = 'none';
		} );
	}

	// Close modal when clicking outside.
	modalContainer.addEventListener( 'click', ( e ) => {
		if ( e.target === modalContainer ) {
			modalContainer.style.display = 'none';
		}
	} );
};

/**
 * Create detailed modal content.
 *
 * @since 1.0.0
 *
 * @param {Object} issueData Issue data.
 * @return {string} HTML content.
 */
const createDetailedModalContent = ( issueData ) => {
	const severityEmoji = getSeverityEmoji( issueData.severity );
	const severityText = getSeverityText( issueData.severity );

	return `
		<div class="ilc-modal-backdrop">
			<div class="ilc-modal">
				<div class="ilc-modal-header">
					<h2 class="ilc-modal-title">
						<span class="ilc-severity-badge ilc-severity-${ issueData.severity }">
							${ severityEmoji } ${ severityText.toUpperCase() }
						</span>
						${ issueData.category || 'Inclusive Language Issue' }
					</h2>
					<button class="ilc-modal-close" aria-label="${ __(
						'Close',
						'inclusive-language-checker'
					) }">&times;</button>
				</div>
				<div class="ilc-modal-body">
					<div class="ilc-issue-section">
						<h3>${ __( 'Found:', 'inclusive-language-checker' ) }</h3>
						<p class="ilc-found-text">"${ issueData.text || '' }"</p>
					</div>
					<div class="ilc-suggestion-section">
						<h3>${ __( 'Suggested Alternative:', 'inclusive-language-checker' ) }</h3>
						<p class="ilc-suggestion-text">"${ issueData.suggestion || '' }"</p>
					</div>
					${
						issueData.reason
							? `
						<div class="ilc-reason-section">
							<h3>${ __( 'Why this matters:', 'inclusive-language-checker' ) }</h3>
							<p>${ issueData.reason }</p>
						</div>
					`
							: ''
					}
					${
						issueData.education
							? `
						<div class="ilc-education-section">
							<h3>${ __( 'Learn More:', 'inclusive-language-checker' ) }</h3>
							<p>${ issueData.education }</p>
						</div>
					`
							: ''
					}
				</div>
				<div class="ilc-modal-footer">
					<button class="ilc-modal-close ilc-button-secondary">
						${ __( 'Got it', 'inclusive-language-checker' ) }
					</button>
				</div>
			</div>
		</div>
	`;
};

/**
 * Get severity emoji.
 *
 * @since 1.0.0
 *
 * @param {string} severity Severity level.
 * @return {string} Emoji character.
 */
const getSeverityEmoji = ( severity ) => {
	switch ( severity ) {
		case 'high':
			return '🔴';
		case 'medium':
			return '🟠';
		case 'low':
			return '🔵';
		default:
			return '⚪';
	}
};

/**
 * Get severity text.
 *
 * @since 1.0.0
 *
 * @param {string} severity Severity level.
 * @return {string} Severity text.
 */
const getSeverityText = ( severity ) => {
	switch ( severity ) {
		case 'high':
			return __( 'High Priority', 'inclusive-language-checker' );
		case 'medium':
			return __( 'Medium Priority', 'inclusive-language-checker' );
		case 'low':
			return __( 'Low Priority', 'inclusive-language-checker' );
		default:
			return __( 'Unknown', 'inclusive-language-checker' );
	}
};

/**
 * Annotation Tooltip Component.
 *
 * This component initializes the tooltip system and manages cleanup.
 *
 * @since 1.0.0
 *
 * @param {Object}  props          Component props.
 * @param {boolean} props.isActive Whether tooltips should be active.
 * @return {null} Component handles tooltips via DOM manipulation.
 */
const AnnotationTooltip = ( { isActive = true } ) => {
	useEffect( () => {
		if ( isActive ) {
			// Initialize tooltips with a delay to ensure annotations are rendered.
			const timeoutId = setTimeout( initializeAnnotationTooltips, 500 );
			return () => clearTimeout( timeoutId );
		}
		removeAnnotationTooltips();
	}, [ isActive ] );

	// Cleanup on unmount.
	useEffect( () => {
		return () => {
			removeAnnotationTooltips();
		};
	}, [] );

	// This component manages tooltips via DOM manipulation, no render.
	return null;
};

export default AnnotationTooltip;
