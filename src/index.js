/**
 * WP Inclusive Language Checker - Editor Integration
 *
 * Main entry point for the annotation-based inclusive language checker.
 *
 * @package
 * @since 1.0.0
 */

import './style.scss';
import { registerPlugin } from '@wordpress/plugins';
import { PluginSidebar, PluginSidebarMoreMenuItem } from '@wordpress/edit-post';
import { __ } from '@wordpress/i18n';
import { panelIcon } from './components/icons';
import CheckButton from './components/CheckButton';
import AnnotationTooltip from './components/AnnotationTooltip';

/**
 * Inclusive Language Checker Plugin Component.
 *
 * Renders the check button in a sidebar and manages annotation tooltips.
 *
 * @since 1.0.0
 * @return {JSX.Element} Plugin component.
 */
const InclusiveLanguageCheckerPlugin = () => {
	return (
		<>
			{ /* Sidebar Panel with Check Button */ }
			<PluginSidebar
				name="inclusive-language-checker"
				title={ __(
					'Inclusive Language Checker',
					'inclusive-language-checker'
				) }
				icon={ panelIcon }
				className="ilc-plugin-sidebar"
			>
				<div className="ilc-sidebar-content">
					<p className="ilc-description">
						{ __(
							'Check your content for inclusive language and get suggestions for more welcoming alternatives.',
							'inclusive-language-checker'
						) }
					</p>
					<CheckButton />
				</div>
			</PluginSidebar>

			{ /* Sidebar Menu Item */ }
			<PluginSidebarMoreMenuItem
				target="inclusive-language-checker"
				icon={ panelIcon }
			>
				{ __( 'Inclusive Language', 'inclusive-language-checker' ) }
			</PluginSidebarMoreMenuItem>

			{ /* Annotation Tooltip System */ }
			<AnnotationTooltip isActive={ true } />
		</>
	);
};

/**
 * Register the plugin with WordPress editor.
 *
 * @since 1.0.0
 */
registerPlugin( 'inclusive-language-checker', {
	render: InclusiveLanguageCheckerPlugin,
} );
