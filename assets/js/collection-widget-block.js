( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var registerBlockType = wp.blocks.registerBlockType;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var Placeholder = wp.components.Placeholder;
	var ServerSideRender = wp.serverSideRender && ( wp.serverSideRender.default || wp.serverSideRender );

	function getCollectionOptions() {
		var config = window.themeCollectionWidgetData || {};
		var items = Array.isArray( config.collections ) ? config.collections : [];
		var options = [
			{ label: 'Select a collection...', value: '0' },
		];

		items.forEach( function ( col ) {
			options.push( {
				label: col.title,
				value: String( col.id ),
			} );
		} );

		return options;
	}

	registerBlockType( 'theme/collection-display', {
		title: 'Collection',
		description: 'Display a curated Collection inside this page.',
		category: 'widgets',
		icon: 'grid-view',
		keywords: [ 'collection', 'stories', 'curated', 'widget' ],
		attributes: {
			collectionId: {
				type: 'integer',
				default: 0,
			},
		},
		edit: function ( props ) {
			var blockProps = useBlockProps();
			var collectionId = Number( props.attributes.collectionId || 0 );
			var options = getCollectionOptions();

			function onSelectCollection( nextValue ) {
				var parsed = parseInt( nextValue, 10 );
				props.setAttributes( { collectionId: Number.isNaN( parsed ) ? 0 : parsed } );
			}

			var inspector = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: 'Collection Settings', initialOpen: true },
					el( SelectControl, {
						label: 'Collection',
						value: String( collectionId ),
						options: options,
						onChange: onSelectCollection,
						help: options.length <= 1 ? 'Create a Collection post first to select it here.' : '',
					} )
				)
			);

			var body;
			if ( collectionId <= 0 ) {
				body = el(
					Placeholder,
					{
						icon: 'grid-view',
						label: 'Collection',
						instructions: 'Choose a collection to display on this page.',
					},
					el( SelectControl, {
						label: 'Collection',
						hideLabelFromVision: true,
						value: '0',
						options: options,
						onChange: onSelectCollection,
					} )
				);
			} else if ( ServerSideRender ) {
				body = el( ServerSideRender, {
					block: 'theme/collection-display',
					attributes: { collectionId: collectionId },
				} );
			} else {
				var matched = options.find( function ( opt ) {
					return Number( opt.value ) === collectionId;
				} );
				body = el(
					'div',
					{ className: 'theme-widget theme-widget-collection' },
					el( 'p', null, 'Displaying collection: ' + ( matched ? matched.label : '#' + collectionId ) )
				);
			}

			return el( Fragment, null, inspector, el( 'div', blockProps, body ) );
		},
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
