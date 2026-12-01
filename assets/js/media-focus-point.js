( function ( wp ) {
	'use strict';

	var config = window.themeMediaFocusConfig || {};
	var AJAX_URL = config.ajaxUrl || window.ajaxurl || '/wp-admin/admin-ajax.php';
	var NONCE = config.nonce || '';
	var LABEL = config.label || 'Focus Point';
	var HELP_TEXT = config.helpText || 'Click or drag on the image to set the crop focus point.';
	var RESET_LABEL = config.resetLabel || 'Center';
	var SAVING_TEXT = config.savingText || 'Saving\u2026';
	var SAVED_TEXT = config.savedText || 'Saved';
	var ERROR_TEXT = config.errorText || 'Save failed';

	var focusCache = {};

	function clampCoord( val ) {
		var num = parseFloat( val );
		if ( isNaN( num ) ) {
			return 50;
		}
		if ( num < 0 ) {
			num = 0;
		} else if ( num > 100 ) {
			num = 100;
		}
		return Math.round( num * 10 ) / 10;
	}

	function formatCoord( val ) {
		var c = clampCoord( val );
		return Number.isInteger( c ) ? String( c ) : c.toFixed( 1 );
	}

	function isCentered( x, y ) {
		return Math.abs( x - 50 ) < 0.1 && Math.abs( y - 50 ) < 0.1;
	}

	function isImageModel( model ) {
		if ( ! model || typeof model.get !== 'function' ) {
			return false;
		}
		if ( model.get( 'themeIsSvg' ) ) {
			return false;
		}
		var mime = String( model.get( 'mime' ) || '' );
		if ( 'image/svg+xml' === mime ) {
			return false;
		}
		var type = model.get( 'type' );
		return 'image' === type || 0 === mime.indexOf( 'image/' );
	}

	function resolveModelPreviewUrl( model ) {
		if ( ! model || typeof model.get !== 'function' ) {
			return '';
		}
		var sizes = model.get( 'sizes' );
		if ( sizes ) {
			if ( sizes.large && sizes.large.url ) {
				return sizes.large.url;
			}
			if ( sizes.medium && sizes.medium.url ) {
				return sizes.medium.url;
			}
			if ( sizes.full && sizes.full.url ) {
				return sizes.full.url;
			}
		}
		return String( model.get( 'url' ) || '' );
	}

	function saveFocusViaAjax( attachmentId, x, y ) {
		var body = new URLSearchParams();
		body.set( 'action', 'save_theme_media_focus' );
		body.set( 'nonce', NONCE );
		body.set( 'attachment_id', String( attachmentId ) );
		body.set( 'focus_x', String( clampCoord( x ) ) );
		body.set( 'focus_y', String( clampCoord( y ) ) );

		return window.fetch( AJAX_URL, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
			},
			body: body.toString(),
		} ).then( function ( resp ) {
			return resp.json();
		} ).then( function ( json ) {
			if ( ! json || ! json.success || ! json.data ) {
				throw new Error( ( json && json.data && json.data.message ) || ERROR_TEXT );
			}
			focusCache[ String( attachmentId ) ] = {
				focusX: clampCoord( json.data.focusX ),
				focusY: clampCoord( json.data.focusY ),
				isSvg: false,
				previewUrl: ( focusCache[ String( attachmentId ) ] && focusCache[ String( attachmentId ) ].previewUrl ) || '',
			};
			return json.data;
		} );
	}

	function fetchFocusViaAjax( attachmentId ) {
		var key = String( attachmentId );
		if ( focusCache[ key ] && focusCache[ key ].previewUrl ) {
			return Promise.resolve( focusCache[ key ] );
		}

		var url = new URL( AJAX_URL, window.location.origin );
		url.searchParams.set( 'action', 'get_theme_media_focus' );
		url.searchParams.set( 'nonce', NONCE );
		url.searchParams.set( 'attachment_id', key );

		return window.fetch( url.toString(), {
			method: 'GET',
			credentials: 'same-origin',
		} ).then( function ( resp ) {
			return resp.json();
		} ).then( function ( json ) {
			if ( ! json || ! json.success || ! json.data ) {
				throw new Error( ERROR_TEXT );
			}
			var entry = {
				focusX: clampCoord( json.data.focusX ),
				focusY: clampCoord( json.data.focusY ),
				isSvg: Boolean( json.data.isSvg ),
				previewUrl: String( json.data.previewUrl || '' ),
			};
			focusCache[ key ] = entry;
			return entry;
		} );
	}

	function buildFocusPickerElement( opts ) {
		var state = {
			attachmentId: Number( opts.attachmentId || 0 ),
			previewUrl: String( opts.previewUrl || '' ),
			x: clampCoord( undefined !== opts.x ? opts.x : 50 ),
			y: clampCoord( undefined !== opts.y ? opts.y : 50 ),
			dragging: false,
			saveTimer: null,
			statusTimer: null,
		};

		var root = document.createElement( 'div' );
		root.className = 'theme-focus-picker';
		root.dataset.attachmentId = String( state.attachmentId );

		var canvasBox = document.createElement( 'div' );
		canvasBox.className = 'theme-focus-canvas-box';

		var stage = document.createElement( 'div' );
		stage.className = 'theme-focus-stage';

		var previewImg = document.createElement( 'img' );
		previewImg.className = 'theme-focus-preview-img';
		previewImg.alt = '';
		previewImg.draggable = false;
		if ( state.previewUrl ) {
			previewImg.src = state.previewUrl;
		}

		var grid = document.createElement( 'div' );
		grid.className = 'theme-focus-grid';

		var lineX = document.createElement( 'div' );
		lineX.className = 'theme-focus-line-x';

		var lineY = document.createElement( 'div' );
		lineY.className = 'theme-focus-line-y';

		var pin = document.createElement( 'div' );
		pin.className = 'theme-focus-pin';

		stage.appendChild( previewImg );
		stage.appendChild( grid );
		stage.appendChild( lineX );
		stage.appendChild( lineY );
		stage.appendChild( pin );
		canvasBox.appendChild( stage );

		var controlsRow = document.createElement( 'div' );
		controlsRow.className = 'theme-focus-controls-row';

		function makeCoordGroup( axisLabel ) {
			var grp = document.createElement( 'div' );
			grp.className = 'theme-focus-coord-group';
			var lbl = document.createElement( 'span' );
			lbl.className = 'theme-focus-coord-label';
			lbl.textContent = axisLabel;
			var inp = document.createElement( 'input' );
			inp.type = 'number';
			inp.setAttribute( 'aria-label', axisLabel + ' (%)' );
			inp.className = 'theme-focus-coord-input theme-focus-input-' + axisLabel.toLowerCase();
			inp.min = '0';
			inp.max = '100';
			inp.step = '0.5';
			var pct = document.createElement( 'span' );
			pct.className = 'theme-focus-coord-unit';
			pct.textContent = '%';
			grp.appendChild( lbl );
			grp.appendChild( inp );
			grp.appendChild( pct );
			return { group: grp, input: inp };
		}

		var xCtrl = makeCoordGroup( 'X' );
		var yCtrl = makeCoordGroup( 'Y' );

		var resetBtn = document.createElement( 'button' );
		resetBtn.type = 'button';
		resetBtn.className = 'theme-focus-reset-btn';
		resetBtn.textContent = RESET_LABEL;

		var thumbWrap = document.createElement( 'div' );
		thumbWrap.className = 'theme-focus-thumb-preview-wrap';
		thumbWrap.title = '1:1 crop preview';

		var thumbLabel = document.createElement( 'span' );
		thumbLabel.className = 'theme-focus-thumb-label';
		thumbLabel.textContent = '1:1';

		var thumbBox = document.createElement( 'div' );
		thumbBox.className = 'theme-focus-thumb-box';

		var thumbImg = document.createElement( 'img' );
		thumbImg.className = 'theme-focus-thumb-img';
		thumbImg.alt = '';
		if ( state.previewUrl ) {
			thumbImg.src = state.previewUrl;
		}
		thumbBox.appendChild( thumbImg );
		thumbWrap.appendChild( thumbLabel );
		thumbWrap.appendChild( thumbBox );

		controlsRow.appendChild( xCtrl.group );
		controlsRow.appendChild( yCtrl.group );
		controlsRow.appendChild( resetBtn );
		controlsRow.appendChild( thumbWrap );

		var metaRow = document.createElement( 'div' );
		metaRow.className = 'theme-focus-meta-row';

		var helpEl = document.createElement( 'p' );
		helpEl.className = 'theme-focus-help';
		helpEl.textContent = HELP_TEXT;

		var statusEl = document.createElement( 'span' );
		statusEl.className = 'theme-focus-status';

		metaRow.appendChild( helpEl );
		metaRow.appendChild( statusEl );

		root.appendChild( canvasBox );
		root.appendChild( controlsRow );
		root.appendChild( metaRow );

		function setStatus( text, mode ) {
			if ( state.statusTimer ) {
				window.clearTimeout( state.statusTimer );
				state.statusTimer = null;
			}
			statusEl.textContent = text || '';
			statusEl.classList.remove( 'is-saving', 'is-error' );
			if ( mode ) {
				statusEl.classList.add( mode );
			}
			if ( text && ! mode ) {
				state.statusTimer = window.setTimeout( function () {
					statusEl.textContent = '';
				}, 2200 );
			}
		}

		function computeSquarePreviewObjectPosition() {
			var nw = previewImg.naturalWidth || 0;
			var nh = previewImg.naturalHeight || 0;
			if ( nw <= 0 || nh <= 0 || nw === nh ) {
				return state.x + '% ' + state.y + '%';
			}
			if ( nw > nh ) {
				var cropW = nh;
				var overW = nw - cropW;
				var sx = Math.max( 0, Math.min( overW, ( state.x / 100 ) * nw - cropW / 2 ) );
				return ( ( sx / overW ) * 100 ).toFixed( 2 ) + '% 50%';
			}
			var cropH = nw;
			var overH = nh - cropH;
			var sy = Math.max( 0, Math.min( overH, ( state.y / 100 ) * nh - cropH / 2 ) );
			return '50% ' + ( ( sy / overH ) * 100 ).toFixed( 2 ) + '%';
		}

		previewImg.addEventListener( 'load', function () {
			thumbImg.style.objectPosition = computeSquarePreviewObjectPosition();
		} );

		function syncVisuals( skipActiveInputs ) {
			var xPct = state.x + '%';
			var yPct = state.y + '%';
			pin.style.left = xPct;
			pin.style.top = yPct;
			lineX.style.left = xPct;
			lineY.style.top = yPct;
			thumbImg.style.objectPosition = computeSquarePreviewObjectPosition();
			resetBtn.disabled = isCentered( state.x, state.y );

			if ( ! skipActiveInputs || document.activeElement !== xCtrl.input ) {
				xCtrl.input.value = formatCoord( state.x );
			}
			if ( ! skipActiveInputs || document.activeElement !== yCtrl.input ) {
				yCtrl.input.value = formatCoord( state.y );
			}

			if ( typeof opts.onLocalChange === 'function' ) {
				opts.onLocalChange( state.x, state.y );
			}
		}

		function scheduleSave( immediate ) {
			if ( state.attachmentId <= 0 ) {
				return;
			}
			if ( state.saveTimer ) {
				window.clearTimeout( state.saveTimer );
				state.saveTimer = null;
			}

			var runSave = function () {
				setStatus( SAVING_TEXT, 'is-saving' );
				saveFocusViaAjax( state.attachmentId, state.x, state.y )
					.then( function ( data ) {
						setStatus( SAVED_TEXT, '' );
						if ( typeof opts.onSaved === 'function' ) {
							opts.onSaved( data );
						}
					} )
					.catch( function () {
						setStatus( ERROR_TEXT, 'is-error' );
					} );
			};

			if ( immediate ) {
				runSave();
			} else {
				state.saveTimer = window.setTimeout( runSave, 260 );
			}
		}

		function updateFromPointerEvent( evt ) {
			var rect = stage.getBoundingClientRect();
			if ( ! rect.width || ! rect.height ) {
				return;
			}
			var relX = ( ( evt.clientX - rect.left ) / rect.width ) * 100;
			var relY = ( ( evt.clientY - rect.top ) / rect.height ) * 100;
			state.x = clampCoord( relX );
			state.y = clampCoord( relY );
			syncVisuals( false );
		}

		stage.addEventListener( 'pointerdown', function ( evt ) {
			if ( 0 !== evt.button && undefined !== evt.button ) {
				return;
			}
			evt.preventDefault();
			state.dragging = true;
			stage.classList.add( 'is-dragging' );
			if ( stage.setPointerCapture && undefined !== evt.pointerId ) {
				try {
					stage.setPointerCapture( evt.pointerId );
				} catch ( _err ) {}
			}
			updateFromPointerEvent( evt );
		} );

		stage.addEventListener( 'pointermove', function ( evt ) {
			if ( ! state.dragging ) {
				return;
			}
			evt.preventDefault();
			updateFromPointerEvent( evt );
		} );

		function finishPointerDrag( evt ) {
			if ( ! state.dragging ) {
				return;
			}
			state.dragging = false;
			stage.classList.remove( 'is-dragging' );
			if ( stage.releasePointerCapture && evt && undefined !== evt.pointerId ) {
				try {
					stage.releasePointerCapture( evt.pointerId );
				} catch ( _err ) {}
			}
			scheduleSave( true );
		}

		stage.addEventListener( 'pointerup', finishPointerDrag );
		stage.addEventListener( 'pointercancel', finishPointerDrag );

		xCtrl.input.addEventListener( 'input', function () {
			state.x = clampCoord( xCtrl.input.value );
			syncVisuals( true );
			scheduleSave( false );
		} );

		yCtrl.input.addEventListener( 'input', function () {
			state.y = clampCoord( yCtrl.input.value );
			syncVisuals( true );
			scheduleSave( false );
		} );

		xCtrl.input.addEventListener( 'change', function () {
			state.x = clampCoord( xCtrl.input.value );
			syncVisuals( false );
			scheduleSave( true );
		} );

		yCtrl.input.addEventListener( 'change', function () {
			state.y = clampCoord( yCtrl.input.value );
			syncVisuals( false );
			scheduleSave( true );
		} );

		resetBtn.addEventListener( 'click', function ( evt ) {
			evt.preventDefault();
			state.x = 50;
			state.y = 50;
			syncVisuals( false );
			scheduleSave( true );
		} );

		syncVisuals( false );

		return {
			el: root,
			updateAttachment: function ( nextId, nextUrl, nextX, nextY ) {
				state.attachmentId = Number( nextId || 0 );
				root.dataset.attachmentId = String( state.attachmentId );
				if ( nextUrl && nextUrl !== state.previewUrl ) {
					state.previewUrl = nextUrl;
					previewImg.src = nextUrl;
					thumbImg.src = nextUrl;
				}
				state.x = clampCoord( nextX );
				state.y = clampCoord( nextY );
				setStatus( '', '' );
				syncVisuals( false );
			},
		};
	}

	/* =========================================================
	   1. Media Modal Views (Attachment.Details & TwoColumn)
	   ========================================================= */
	function getMediaScopeRoot( container ) {
		if ( ! container || ! container.closest ) {
			return container;
		}
		return container.closest( '.media-sidebar' ) || container.closest( '.attachment-details' ) || container;
	}

	function syncMediaCompatHiddenInputs( scope, x, y ) {
		if ( ! scope ) {
			return;
		}
		var inpX = scope.querySelector( '.compat-field-theme_media_focus .theme-focus-compat-x' );
		var inpY = scope.querySelector( '.compat-field-theme_media_focus .theme-focus-compat-y' );
		if ( inpX ) {
			inpX.value = x.toFixed( 2 );
		}
		if ( inpY ) {
			inpY.value = y.toFixed( 2 );
		}
	}

	function resolveInitialMediaCoords( scope, model ) {
		if ( model && typeof model.get === 'function' ) {
			var mx = model.get( 'themeFocusX' );
			var my = model.get( 'themeFocusY' );
			if ( undefined !== mx && undefined !== my ) {
				return { x: clampCoord( mx ), y: clampCoord( my ) };
			}
		}
		if ( scope ) {
			var inpX = scope.querySelector( '.compat-field-theme_media_focus .theme-focus-compat-x' );
			var inpY = scope.querySelector( '.compat-field-theme_media_focus .theme-focus-compat-y' );
			if ( inpX && inpY ) {
				return { x: clampCoord( inpX.value ), y: clampCoord( inpY.value ) };
			}
		}
		return { x: 50, y: 50 };
	}

	function mountFocusInMediaDetails( container, model ) {
		if ( ! container ) {
			return;
		}

		var scope = getMediaScopeRoot( container );
		if ( ! isImageModel( model ) ) {
			if ( scope && scope.classList ) {
				scope.classList.remove( 'theme-media-focus-enhanced' );
			}
			var stale = container.querySelector( '.theme-media-focus-setting' );
			if ( stale && stale.parentNode ) {
				stale.parentNode.removeChild( stale );
			}
			return;
		}

		var anchor = container.querySelector( '.theme-media-source-setting' )
			|| container.querySelector( '[data-setting="description"]' )
			|| container.querySelector( '[data-setting="caption"]' )
			|| container.querySelector( '[data-setting="alt"]' );

		if ( ! anchor || ! anchor.parentNode ) {
			return;
		}

		if ( scope && scope.classList ) {
			scope.classList.add( 'theme-media-focus-enhanced' );
		}

		var attachmentId = Number( model.get( 'id' ) || 0 );
		var previewUrl = resolveModelPreviewUrl( model );
		var coords = resolveInitialMediaCoords( scope, model );

		var existingSetting = container.querySelector( '.theme-media-focus-setting' );
		if ( existingSetting && existingSetting.__focusWidget ) {
			if ( Number( existingSetting.dataset.attachmentId || 0 ) !== attachmentId ) {
				existingSetting.dataset.attachmentId = String( attachmentId );
				existingSetting.__focusWidget.updateAttachment( attachmentId, previewUrl, coords.x, coords.y );
			}
			return;
		}

		var settingEl = document.createElement( 'div' );
		settingEl.className = 'setting theme-media-focus-setting';
		settingEl.dataset.attachmentId = String( attachmentId );

		var labelEl = document.createElement( 'span' );
		labelEl.className = 'name';
		labelEl.textContent = LABEL;

		var widget = buildFocusPickerElement( {
			attachmentId: attachmentId,
			previewUrl: previewUrl,
			x: coords.x,
			y: coords.y,
			onLocalChange: function ( nx, ny ) {
				model.set( { themeFocusX: nx, themeFocusY: ny }, { silent: true } );
				syncMediaCompatHiddenInputs( scope, nx, ny );
			},
			onSaved: function ( data ) {
				model.set( {
					themeFocusX: clampCoord( data.focusX ),
					themeFocusY: clampCoord( data.focusY ),
				}, { silent: true } );
				if ( data.thumbnailUrl ) {
					var sizes = Object.assign( {}, model.get( 'sizes' ) || {} );
					if ( sizes.thumbnail ) {
						sizes.thumbnail = Object.assign( {}, sizes.thumbnail, { url: data.thumbnailUrl } );
						model.set( 'sizes', sizes );
					}
				}
			},
		} );

		settingEl.__focusWidget = widget;
		settingEl.appendChild( labelEl );
		settingEl.appendChild( widget.el );
		anchor.parentNode.insertBefore( settingEl, anchor.nextSibling );
	}

	function patchMediaAttachmentViews() {
		if ( ! wp || ! wp.media || ! wp.media.view || ! wp.media.view.Attachment ) {
			return false;
		}

		var Details = wp.media.view.Attachment.Details;
		if ( Details && Details.prototype && ! Object.prototype.hasOwnProperty.call( Details.prototype, '__themeFocusPatched' ) ) {
			var origRender = Details.prototype.render;
			Details.prototype.render = function () {
				var res = origRender.apply( this, arguments );
				mountFocusInMediaDetails( this.el, this.model );
				return res;
			};
			Details.prototype.__themeFocusPatched = true;
		}

		var TwoCol = Details && Details.TwoColumn;
		if ( TwoCol && TwoCol.prototype && ! Object.prototype.hasOwnProperty.call( TwoCol.prototype, '__themeFocusPatched' ) ) {
			var origTwoCol = TwoCol.prototype.render;
			TwoCol.prototype.render = function () {
				var res = origTwoCol.apply( this, arguments );
				mountFocusInMediaDetails( this.el, this.model );
				return res;
			};
			TwoCol.prototype.__themeFocusPatched = true;
		}

		return true;
	}

	/* =========================================================
	   2. Classic Attachment Edit Screen (post.php?post=ID&action=edit)
	   ========================================================= */
	function mountClassicAttachmentEditScreen() {
		var form = document.getElementById( 'post' );
		if ( ! form ) {
			return;
		}

		var compatWrap = form.querySelector( '.compat-field-theme_media_focus .theme-focus-compat-inputs' );
		if ( ! compatWrap ) {
			return;
		}

		form.classList.add( 'theme-media-focus-enhanced' );
		if ( form.querySelector( '.theme-classic-media-focus-wrap' ) ) {
			return;
		}

		var attachmentId = Number( compatWrap.dataset.attachmentId || 0 );
		var previewUrl = String( compatWrap.dataset.previewUrl || '' );
		var inpX = compatWrap.querySelector( '.theme-focus-compat-x' );
		var inpY = compatWrap.querySelector( '.theme-focus-compat-y' );
		var initX = inpX ? clampCoord( inpX.value ) : 50;
		var initY = inpY ? clampCoord( inpY.value ) : 50;

		var wrap = document.createElement( 'div' );
		wrap.className = 'theme-classic-media-focus-wrap';

		var title = document.createElement( 'span' );
		title.className = 'theme-classic-media-focus-title';
		title.textContent = LABEL;

		var widget = buildFocusPickerElement( {
			attachmentId: attachmentId,
			previewUrl: previewUrl,
			x: initX,
			y: initY,
			onLocalChange: function ( nx, ny ) {
				if ( inpX ) {
					inpX.value = nx.toFixed( 2 );
				}
				if ( inpY ) {
					inpY.value = ny.toFixed( 2 );
				}
			},
		} );

		wrap.appendChild( title );
		wrap.appendChild( widget.el );

		var targetAnchor = form.querySelector( '.theme-classic-media-source-wrap' )
			|| ( document.getElementById( 'attachment_caption' ) && document.getElementById( 'attachment_caption' ).closest( 'p' ) )
			|| form.querySelector( '.wp_attachment_details' );

		if ( targetAnchor && targetAnchor.parentNode ) {
			targetAnchor.parentNode.insertBefore( wrap, targetAnchor.nextSibling );
		} else {
			compatWrap.parentNode.appendChild( wrap );
		}
	}

	/* =========================================================
	   3. Gutenberg Block Editor Featured Image Sidebar Panel
	   ========================================================= */
	function registerBlockEditorFeaturedImageFocus() {
		if (
			! wp ||
			! wp.hooks ||
			typeof wp.hooks.addFilter !== 'function' ||
			! wp.element ||
			typeof wp.element.createElement !== 'function'
		) {
			return;
		}

		if ( window.__themeFeaturedFocusFilterRegistered ) {
			return;
		}
		window.__themeFeaturedFocusFilterRegistered = true;

		var el = wp.element.createElement;
		var Fragment = wp.element.Fragment;
		var useEffect = wp.element.useEffect;
		var useRef = wp.element.useRef;

		function FeaturedImageFocusMount( props ) {
			var mediaId = Number( props.featuredImageId || 0 );
			var hostRef = useRef( null );
			var widgetRef = useRef( null );

			useEffect( function () {
				var host = hostRef.current;
				if ( ! host ) {
					return;
				}

				if ( mediaId <= 0 ) {
					host.innerHTML = '';
					widgetRef.current = null;
					return;
				}

				var cancelled = false;
				fetchFocusViaAjax( mediaId )
					.then( function ( info ) {
						if ( cancelled || ! hostRef.current ) {
							return;
						}
						if ( info.isSvg || ! info.previewUrl ) {
							hostRef.current.innerHTML = '';
							widgetRef.current = null;
							return;
						}

						if ( ! widgetRef.current ) {
							hostRef.current.innerHTML = '';
							var panel = document.createElement( 'div' );
							panel.className = 'theme-editor-featured-focus-panel';
							var heading = document.createElement( 'span' );
							heading.className = 'theme-editor-featured-focus-heading';
							heading.textContent = LABEL;
							var w = buildFocusPickerElement( {
								attachmentId: mediaId,
								previewUrl: info.previewUrl,
								x: info.focusX,
								y: info.focusY,
							} );
							panel.appendChild( heading );
							panel.appendChild( w.el );
							hostRef.current.appendChild( panel );
							widgetRef.current = w;
						} else {
							widgetRef.current.updateAttachment( mediaId, info.previewUrl, info.focusX, info.focusY );
						}
					} )
					.catch( function () {} );

				return function () {
					cancelled = true;
				};
			}, [ mediaId ] );

			if ( mediaId <= 0 ) {
				return null;
			}

			return el( 'div', { ref: hostRef, className: 'theme-editor-featured-focus-host' } );
		}

		wp.hooks.addFilter(
			'editor.PostFeaturedImage',
			'theme/featured-image-focus-point',
			function ( OriginalComponent ) {
				return function WrappedPostFeaturedImage( props ) {
					return el(
						Fragment,
						null,
						el( OriginalComponent, props ),
						el( FeaturedImageFocusMount, { featuredImageId: props && props.featuredImageId } )
					);
				};
			}
		);
	}

	function bootstrap() {
		patchMediaAttachmentViews();
		mountClassicAttachmentEditScreen();
		registerBlockEditorFeaturedImageFocus();

		if ( 'undefined' !== typeof MutationObserver && document.body ) {
			var obs = new MutationObserver( function () {
				patchMediaAttachmentViews();
				mountClassicAttachmentEditScreen();
			} );
			obs.observe( document.body, { childList: true, subtree: true } );
		}
	}

	patchMediaAttachmentViews();
	registerBlockEditorFeaturedImageFocus();

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', bootstrap );
	} else {
		bootstrap();
	}
} )( window.wp );
