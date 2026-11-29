( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var registerBlockType = wp.blocks.registerBlockType;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InnerBlocks = wp.blockEditor.InnerBlocks;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var CheckboxControl = wp.components.CheckboxControl;

	var RATIO_OPTIONS = [
		{ value: '3-9', label: 'Left 25% / Right 75% (3 / 9)' },
		{ value: '4-8', label: 'Left 33% / Right 67% (4 / 8)' },
		{ value: '6-6', label: 'Equal 50% / 50% (6 / 6)' },
		{ value: '8-4', label: 'Left 67% / Right 33% (8 / 4)' },
		{ value: '9-3', label: 'Left 75% / Right 25% (9 / 3)' },
	];

	var SECTION_TEMPLATE = [
		[ 'theme/split-column', { slot: 'left' } ],
		[ 'theme/split-column', { slot: 'right' } ],
	];

	registerBlockType( 'theme/split-column', {
		apiVersion: 2,
		title: 'Split Column',
		description: 'Drop any block or widget into this side of a Side-by-Side Split Section.',
		category: 'widgets',
		icon: 'columns',
		parent: [ 'theme/split-section' ],
		supports: {
			inserter: false,
			reusable: false,
			html: false,
		},
		attributes: {
			slot: {
				type: 'string',
				default: 'left',
			},
		},
		edit: function ( props ) {
			var slot = 'right' === props.attributes.slot ? 'right' : 'left';
			var blockProps = useBlockProps( {
				className: 'split-col-editor is-' + slot,
			} );

			return el(
				'div',
				blockProps,
				el(
					'span',
					{ className: 'split-col-editor-label' },
					'right' === slot ? 'Right Side' : 'Left Side'
				),
				el( InnerBlocks, {
					templateLock: false,
					renderAppender: InnerBlocks.ButtonBlockAppender,
				} )
			);
		},
		save: function () {
			return el( InnerBlocks.Content, null );
		},
	} );

	registerBlockType( 'theme/split-section', {
		apiVersion: 2,
		title: 'Side by Side Split',
		description: 'Two flexible columns (Left and Right) where any widget or block can be placed.',
		category: 'widgets',
		icon: 'columns',
		keywords: [ 'split', 'columns', 'side by side', 'left', 'right', 'layout' ],
		supports: {
			html: false,
		},
		attributes: {
			ratio: {
				type: 'string',
				default: '3-9',
			},
			showDivider: {
				type: 'boolean',
				default: true,
			},
		},
		edit: function ( props ) {
			var attrs = props.attributes;
			var ratio = attrs.ratio || '3-9';
			var showDivider = undefined === attrs.showDivider ? true : Boolean( attrs.showDivider );
			var matchedRatio = RATIO_OPTIONS.find( function ( opt ) {
				return opt.value === ratio;
			} );

			var blockProps = useBlockProps( {
				className:
					'theme-split-section-editor is-ratio-' +
					ratio +
					( showDivider ? ' has-divider' : '' ),
			} );

			var inspector = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: 'Split Layout Settings', initialOpen: true },
					el( SelectControl, {
						label: 'Desktop Column Ratio',
						value: ratio,
						options: RATIO_OPTIONS,
						onChange: function ( val ) {
							props.setAttributes( { ratio: val || '3-9' } );
						},
						help: 'Matches Prothom Alo desktop proportions (default 25% Left / 75% Right); automatically stacks vertically below 876px.',
					} ),
					el( CheckboxControl, {
						label: 'Show vertical divider line',
						checked: showDivider,
						onChange: function ( checked ) {
							props.setAttributes( { showDivider: Boolean( checked ) } );
						},
					} )
				)
			);

			return el(
				Fragment,
				null,
				inspector,
				el(
					'div',
					blockProps,
					el(
						'div',
						{ className: 'split-section-editor-header' },
						el( 'span', null, 'Side by Side Split' ),
						el(
							'span',
							{ className: 'split-section-editor-meta' },
							( matchedRatio ? matchedRatio.label : ratio ) + ( showDivider ? ' • Divider' : '' )
						)
					),
					el(
						'div',
						{ className: 'split-section-editor-body' },
						el( InnerBlocks, {
							allowedBlocks: [ 'theme/split-column' ],
							template: SECTION_TEMPLATE,
							templateLock: 'all',
						} )
					)
				)
			);
		},
		save: function () {
			return el( InnerBlocks.Content, null );
		},
	} );
}( window.wp ) );
