( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! wp.element || ! wp.components || ! wp.data ) {
		return;
	}

	var registerPlugin = wp.plugins.registerPlugin;
	var el = wp.element.createElement;
	var CheckboxControl = wp.components.CheckboxControl;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;
	var PluginDocumentSettingPanel =
		( wp.editor && wp.editor.PluginDocumentSettingPanel ) ||
		( wp.editPost && wp.editPost.PluginDocumentSettingPanel );

	if ( ! registerPlugin || ! PluginDocumentSettingPanel || ! CheckboxControl || ! useSelect || ! useDispatch ) {
		return;
	}

	var config = window.themePageTitleToggleConfig || {};
	var META_KEY = config.metaKey || 'theme_hide_page_title';
	var TARGET_POST_TYPE = config.postType || 'page';

	function PageTitleVisibilityPanel() {
		var editorState = useSelect( function ( select ) {
			var editor = select( 'core/editor' );
			if ( ! editor || typeof editor.getCurrentPostType !== 'function' ) {
				return { postType: '', meta: null };
			}
			return {
				postType: editor.getCurrentPostType(),
				meta: typeof editor.getEditedPostAttribute === 'function' ? editor.getEditedPostAttribute( 'meta' ) : null,
			};
		}, [] );

		var dispatchObj = useDispatch( 'core/editor' ) || {};
		var editPost = dispatchObj.editPost;

		if ( TARGET_POST_TYPE !== editorState.postType ) {
			return null;
		}

		var meta = editorState.meta && 'object' === typeof editorState.meta ? editorState.meta : {};
		var isHidden = Boolean( meta[ META_KEY ] );

		return el(
			PluginDocumentSettingPanel,
			{
				name: 'theme-page-title-visibility',
				title: config.panelTitle || 'Page Display',
				className: 'theme-page-title-panel',
			},
			el( CheckboxControl, {
				label: config.fieldLabel || 'Hide page title',
				help: config.fieldHelp || 'Turn on to hide the page title heading on the frontend for this page.',
				checked: isHidden,
				__nextHasNoMarginBottom: true,
				onChange: function ( nextChecked ) {
					if ( typeof editPost !== 'function' ) {
						return;
					}
					var nextMeta = Object.assign( {}, meta );
					nextMeta[ META_KEY ] = Boolean( nextChecked );
					editPost( { meta: nextMeta } );
				},
			} )
		);
	}

	registerPlugin( 'theme-page-title-visibility', {
		render: PageTitleVisibilityPanel,
	} );
} )( window.wp );
