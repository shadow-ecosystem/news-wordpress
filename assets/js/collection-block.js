( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var registerBlockType = wp.blocks.registerBlockType;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var ToggleControl = wp.components.ToggleControl;
	var Placeholder = wp.components.Placeholder;
	var useSelect = wp.data.useSelect;
	var ServerSideRender = wp.serverSideRender && ( wp.serverSideRender.default || wp.serverSideRender );

	registerBlockType( 'theme/collection', {
		title: 'Collection',
		icon: 'portfolio',
		category: 'widgets',
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();

			var collections = useSelect( function ( select ) {
				return select( 'core' ).getEntityRecords( 'postType', 'collection', {
					per_page: -1,
					status: 'publish',
					orderby: 'title',
					order: 'asc',
				} );
			}, [] );

			var options = [ { label: '— Select a Collection —', value: '0' } ];
			if ( Array.isArray( collections ) ) {
				collections.forEach( function ( item ) {
					var title = item.title && item.title.rendered ? item.title.rendered : '(Untitled #' + item.id + ')';
					options.push( { label: title, value: String( item.id ) } );
				} );
			}

			function onSelectCollection( nextValue ) {
				setAttributes( { collectionId: parseInt( nextValue, 10 ) || 0 } );
			}

			var inspector = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: 'Collection Settings', initialOpen: true },
					el( SelectControl, {
						label: 'Collection',
						value: String( attributes.collectionId || 0 ),
						options: options,
						onChange: onSelectCollection,
					} ),
					el( ToggleControl, {
						label: 'Show Featured Image',
						checked: Boolean( attributes.showImage ),
						onChange: function ( val ) {
							setAttributes( { showImage: Boolean( val ) } );
						},
					} ),
					el( ToggleControl, {
						label: 'Show Excerpt',
						checked: Boolean( attributes.showExcerpt ),
						onChange: function ( val ) {
							setAttributes( { showExcerpt: Boolean( val ) } );
						},
					} )
				)
			);

			var content;
			if ( ! attributes.collectionId ) {
				content = el(
					Placeholder,
					{
						icon: 'portfolio',
						label: 'Collection',
						instructions: 'Choose a published Collection to embed on this page.',
					},
					el( SelectControl, {
						label: 'Collection',
						value: '0',
						options: options,
						onChange: onSelectCollection,
					} )
				);
			} else if ( ServerSideRender ) {
				content = el( ServerSideRender, {
					block: 'theme/collection',
					attributes: attributes,
				} );
			} else {
				content = el( 'p', null, 'Collection #' + attributes.collectionId );
			}

			return el(
				Fragment,
				null,
				inspector,
				el( 'div', blockProps, content )
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
