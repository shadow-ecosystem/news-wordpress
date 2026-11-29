( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var useRef = wp.element.useRef;
	var registerBlockType = wp.blocks.registerBlockType;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var BlockControls = wp.blockEditor.BlockControls;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var SelectControl = wp.components.SelectControl;
	var CheckboxControl = wp.components.CheckboxControl;
	var SearchControl = wp.components.SearchControl;
	var Button = wp.components.Button;
	var ToolbarGroup = wp.components.ToolbarGroup;
	var ToolbarButton = wp.components.ToolbarButton;
	var Placeholder = wp.components.Placeholder;

	var FALLBACK_VARIANTS = [
		{ value: 'default', label: 'Default' },
		{ value: 'variant-a', label: 'Variant A' },
		{ value: 'variant-b', label: 'Variant B' },
		{ value: 'variant-c', label: 'Variant C' },
		{ value: 'variant-d', label: 'Variant D' },
		{ value: 'variant-e', label: 'Variant E' },
		{ value: 'variant-f', label: 'Variant F' },
		{ value: 'variant-g', label: 'Variant G' },
		{ value: 'variant-h', label: 'Variant H' },
		{ value: 'variant-i', label: 'Variant I' },
	];

	function getInitialCollections() {
		var config = window.themeCollectionWidgetData || {};
		return Array.isArray( config.collections ) ? config.collections : [];
	}

	function getVariantChoices() {
		var config = window.themeCollectionWidgetData || {};
		if ( Array.isArray( config.variants ) && config.variants.length > 0 ) {
			return config.variants;
		}
		return FALLBACK_VARIANTS;
	}

	function resolveSelectedVariant( choices, rawVariant ) {
		var key = String( rawVariant || '' ).trim();
		var matched = choices.find( function ( item ) {
			return item.value === key;
		} );
		return matched ? matched.value : choices[ 0 ].value;
	}

	function resolveVariantLabel( choices, key ) {
		var matched = choices.find( function ( item ) {
			return item.value === key;
		} );
		return matched ? matched.label : 'Default';
	}

	function filterCollectionsLocal( list, query ) {
		var q = ( query || '' ).trim().toLowerCase();
		if ( ! q ) {
			return list;
		}
		return list.filter( function ( col ) {
			var nameMatch = col.title && col.title.toLowerCase().indexOf( q ) !== -1;
			var slugMatch = col.slug && col.slug.toLowerCase().indexOf( q ) !== -1;
			return Boolean( nameMatch || slugMatch );
		} );
	}

	function CollectionPickerList( props ) {
		var selectedId = props.selectedId;
		var onSelect = props.onSelect;
		var onCancel = props.onCancel;
		var preloaded = getInitialCollections();

		var searchState = useState( '' );
		var search = searchState[ 0 ];
		var setSearch = searchState[ 1 ];

		var itemsState = useState( preloaded );
		var items = itemsState[ 0 ];
		var setItems = itemsState[ 1 ];

		var loadingState = useState( false );
		var loading = loadingState[ 0 ];
		var setLoading = loadingState[ 1 ];

		var reqSeqRef = useRef( 0 );

		useEffect(
			function () {
				var config = window.themeCollectionWidgetData || {};
				var trimmed = search.trim();
				if ( ! trimmed ) {
					setItems( preloaded );
					setLoading( false );
					return undefined;
				}

				setItems( filterCollectionsLocal( preloaded, trimmed ) );

				if ( ! config.ajaxUrl || ! config.nonce ) {
					return undefined;
				}

				var seq = ++reqSeqRef.current;
				var controller = typeof AbortController === 'function' ? new AbortController() : null;
				var timer = window.setTimeout( function () {
					setLoading( true );
					var params = new URLSearchParams( {
						action: 'search_widget_collections',
						nonce: config.nonce,
						search: trimmed,
					} );
					var options = { credentials: 'same-origin' };
					if ( controller ) {
						options.signal = controller.signal;
					}

					window
						.fetch( config.ajaxUrl + '?' + params.toString(), options )
						.then( function ( resp ) {
							return resp.json();
						} )
						.then( function ( json ) {
							if ( seq !== reqSeqRef.current ) {
								return;
							}
							setLoading( false );
							if ( json && json.success && json.data && Array.isArray( json.data.collections ) ) {
								setItems( json.data.collections );
							}
						} )
						.catch( function () {
							if ( seq === reqSeqRef.current ) {
								setLoading( false );
							}
						} );
				}, 200 );

				return function () {
					window.clearTimeout( timer );
					if ( controller ) {
						controller.abort();
					}
				};
			},
			[ search ]
		);

		var rows =
			items.length > 0
				? items.map( function ( col ) {
						var isSelected = Number( col.id ) === Number( selectedId );
						return el(
							'div',
							{
								key: col.id,
								className: 'collection-picker-item' + ( isSelected ? ' is-selected' : '' ),
							},
							el(
								'div',
								{ className: 'collection-picker-item-main' },
								el( 'span', { className: 'collection-picker-item-title' }, col.title ),
								el(
									'span',
									{ className: 'collection-picker-item-meta' },
									el( 'code', { className: 'collection-picker-item-slug' }, col.slug ),
									col.itemCount !== undefined ? ' • ' + col.itemCount + ' items' : '',
									col.date ? ' • ' + col.date : ''
								)
							),
							el(
								Button,
								{
									variant: isSelected ? 'primary' : 'secondary',
									onClick: function () {
										onSelect( col );
									},
								},
								isSelected ? 'Selected' : 'Select'
							)
						);
				  } )
				: el(
						'div',
						{ className: 'collection-picker-empty' },
						loading
							? 'Searching collections...'
							: search.trim()
								? 'No collections matched "' + search.trim() + '".'
								: 'No collections created yet.'
				  );

		return el(
			Placeholder,
			{
				icon: 'grid-view',
				label: 'Collection',
				instructions: 'Select from the latest collections or search by name or slug.',
				className: 'collection-picker-placeholder',
			},
			el(
				'div',
				{ className: 'collection-picker-box' },
				el( SearchControl, {
					value: search,
					onChange: setSearch,
					placeholder: 'Search by name or slug...',
					__nextHasNoMarginBottom: true,
				} ),
				el( 'div', { className: 'collection-picker-list' }, rows ),
				onCancel
					? el(
							'div',
							{ className: 'collection-picker-footer' },
							el(
								Button,
								{ variant: 'secondary', onClick: onCancel },
								'Cancel'
							)
					  )
					: null
			)
		);
	}

	registerBlockType( 'theme/collection-display', {
		title: 'Collection',
		description: 'Search and select a Collection to display inside pages.',
		category: 'widgets',
		icon: 'grid-view',
		keywords: [ 'collection', 'stories', 'curated', 'widget' ],
		attributes: {
			collectionId: {
				type: 'integer',
				default: 0,
			},
			collectionLabel: {
				type: 'string',
				default: '',
			},
			sectionName: {
				type: 'string',
				default: '',
			},
			sectionUrl: {
				type: 'string',
				default: '',
			},
			openInNewTab: {
				type: 'boolean',
				default: false,
			},
			limit: {
				type: 'integer',
				default: 0,
			},
			variant: {
				type: 'string',
				default: '',
			},
		},
		edit: function ( props ) {
			var blockProps = useBlockProps();
			var attrs = props.attributes;
			var collectionId = Math.max( 0, parseInt( attrs.collectionId || 0, 10 ) || 0 );
			var collectionLabel = String( attrs.collectionLabel || '' );
			var sectionName = String( attrs.sectionName || '' );
			var sectionUrl = String( attrs.sectionUrl || '' );
			var openInNewTab = Boolean( attrs.openInNewTab );
			var limit = Math.max( 0, parseInt( attrs.limit || 0, 10 ) || 0 );
			var variantChoices = getVariantChoices();
			var selectedVariant = resolveSelectedVariant( variantChoices, attrs.variant );
			var resolvedVariantLabel = resolveVariantLabel( variantChoices, selectedVariant );

			var pickerOpenState = useState( false );
			var isPickerOpen = pickerOpenState[ 0 ];
			var setPickerOpen = pickerOpenState[ 1 ];

			var preloaded = getInitialCollections();
			var activeCollection = preloaded.find( function ( c ) {
				return Number( c.id ) === collectionId;
			} );
			var resolvedCollectionName = activeCollection
				? activeCollection.title
				: collectionLabel || ( collectionId > 0 ? 'Collection #' + collectionId : '' );

			function handleSelectCollection( col ) {
				props.setAttributes( {
					collectionId: Number( col.id ) || 0,
					collectionLabel: String( col.title || '' ),
				} );
				setPickerOpen( false );
			}

			var toolbar =
				collectionId > 0
					? el(
							BlockControls,
							null,
							el(
								ToolbarGroup,
								null,
								el(
									ToolbarButton,
									{
										label: isPickerOpen ? 'Cancel' : 'Change',
										isPressed: isPickerOpen,
										onClick: function () {
											setPickerOpen( ! isPickerOpen );
										},
									},
									isPickerOpen ? 'Cancel' : 'Change'
								)
							)
					  )
					: null;

			var inspector = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: 'Collection Settings', initialOpen: true },
					el(
						'div',
						{ className: 'collection-inspector-selected' },
						el( 'div', { className: 'collection-inspector-label' }, 'Selected Collection' ),
						el(
							'div',
							{ className: 'collection-inspector-current' },
							resolvedCollectionName
								? resolvedCollectionName + ( activeCollection && activeCollection.slug ? ' (' + activeCollection.slug + ')' : '' )
								: 'None selected'
						),
						el(
							Button,
							{
								variant: 'secondary',
								onClick: function () {
									setPickerOpen( ! isPickerOpen );
								},
							},
							isPickerOpen ? 'Cancel' : collectionId > 0 ? 'Change' : 'Select'
						)
					),
					el( SelectControl, {
						label: 'Variant',
						value: selectedVariant,
						options: variantChoices,
						onChange: function ( val ) {
							props.setAttributes( {
								variant: val && val !== 'default' ? String( val ) : '',
							} );
						},
						help: 'Choose layout style. Variant A matches the Header Right strip; Variant B matches the Homepage Hero layout; Variant C matches the Homepage Video carousel; Variant D matches the Homepage World section; Variant E matches the Homepage Entertainment section; Variant F matches the Homepage Lifestyle section; Variant G matches the Homepage Dark Video Bento & Mobile Carousel section; Variant H matches the Homepage Sports section; Variant I matches the Tabbed Top-5 Ranked List (পঠিত / আলোচিত / সুখবর) section.',
					} ),
					el( TextControl, {
						label: 'Name',
						value: sectionName,
						placeholder: resolvedCollectionName || 'Optional heading name...',
						onChange: function ( val ) {
							props.setAttributes( { sectionName: val || '' } );
						},
						help: 'Optional section heading above this collection.',
					} ),
					el( TextControl, {
						label: 'URL',
						type: 'url',
						value: sectionUrl,
						placeholder: 'https://... or /section',
						onChange: function ( val ) {
							props.setAttributes( { sectionUrl: val || '' } );
						},
						help: 'Optional link URL on the heading name.',
					} ),
					el( CheckboxControl, {
						label: 'Open in a new tab',
						checked: openInNewTab,
						onChange: function ( checked ) {
							props.setAttributes( { openInNewTab: Boolean( checked ) } );
						},
					} ),
					el( TextControl, {
						label: 'Limit',
						type: 'number',
						min: 0,
						value: limit === 0 ? '' : String( limit ),
						placeholder: 'All items',
						onChange: function ( val ) {
							var parsed = parseInt( val, 10 );
							props.setAttributes( {
								limit: Number.isNaN( parsed ) || parsed < 0 ? 0 : parsed,
							} );
						},
						help: 'Leave empty or 0 to show all items.',
					} )
				)
			);

			var contentNode;
			if ( collectionId <= 0 || isPickerOpen ) {
				contentNode = el( CollectionPickerList, {
					selectedId: collectionId,
					onSelect: handleSelectCollection,
					onCancel:
						collectionId > 0
							? function () {
									setPickerOpen( false );
							  }
							: null,
				} );
			} else {
				var summaryParts = [];
				if ( activeCollection && activeCollection.slug ) {
					summaryParts.push( activeCollection.slug );
				}
				summaryParts.push( 'Variant: ' + resolvedVariantLabel );
				if ( sectionName ) {
					summaryParts.push( 'Heading: ' + sectionName );
				}
				if ( sectionUrl ) {
					summaryParts.push( 'URL: ' + sectionUrl + ( openInNewTab ? ' (new tab)' : '' ) );
				}
				summaryParts.push( limit > 0 ? 'Limit: ' + limit : 'Limit: All' );

				contentNode = el(
					'div',
					{ className: 'collection-editor-card' },
					el(
						'div',
						{ className: 'collection-editor-card-main' },
						el( 'span', { className: 'collection-editor-card-badge' }, 'Collection' ),
						el( 'div', { className: 'collection-editor-card-title' }, resolvedCollectionName ),
						el( 'div', { className: 'collection-editor-card-meta' }, summaryParts.join( ' • ' ) )
					),
					el(
						Button,
						{
							variant: 'secondary',
							onClick: function () {
								setPickerOpen( true );
							},
						},
						'Change'
					)
				);
			}

			return el( Fragment, null, toolbar, inspector, el( 'div', blockProps, contentNode ) );
		},
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
