( function ( wp ) {
	'use strict';

	var config = window.themeMediaFocusConfig || {};
	var AJAX_URL = config.ajaxUrl || window.ajaxurl || '/wp-admin/admin-ajax.php';
	var NONCE = config.nonce || '';
	var CENTER_LABEL = config.centerLabel || 'Center';
	var CANCEL_LABEL = config.cancelLabel || 'Cancel';
	var DEFAULT_TEXT = config.defaultText || 'Default';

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

	function isCenterCoord( x, y ) {
		return Math.abs( x - 50 ) <= 0.05 && Math.abs( y - 50 ) <= 0.05;
	}

	function statesEqual( a, b ) {
		if ( Boolean( a.isCustom ) !== Boolean( b.isCustom ) ) {
			return false;
		}
		if ( ! a.isCustom ) {
			return true;
		}
		return Math.abs( a.x - b.x ) < 0.05 && Math.abs( a.y - b.y ) < 0.05;
	}

	function getMediaAttachmentModel( attachmentId ) {
		if ( wp && wp.media && wp.media.model && wp.media.model.Attachment && typeof wp.media.model.Attachment.get === 'function' ) {
			return wp.media.model.Attachment.get( attachmentId );
		}
		return null;
	}

	function fetchFocusState( attachmentId ) {
		var key = String( attachmentId );
		if ( focusCache[ key ] ) {
			return Promise.resolve( focusCache[ key ] );
		}

		var model = getMediaAttachmentModel( attachmentId );
		if ( model && typeof model.get === 'function' ) {
			var mx = model.get( 'themeFocusX' );
			var my = model.get( 'themeFocusY' );
			var mc = model.get( 'themeFocusCustom' );
			if ( undefined !== mx && undefined !== my ) {
				var xVal = clampCoord( mx );
				var yVal = clampCoord( my );
				var fromModel = {
					isCustom: undefined !== mc ? Boolean( mc ) : ! isCenterCoord( xVal, yVal ),
					x: xVal,
					y: yVal,
					isSvg: Boolean( model.get( 'themeIsSvg' ) ),
				};
				focusCache[ key ] = fromModel;
				return Promise.resolve( fromModel );
			}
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
				throw new Error( 'Load failed' );
			}
			var fx = clampCoord( json.data.focusX );
			var fy = clampCoord( json.data.focusY );
			var entry = {
				isCustom: Boolean( json.data.isCustom ),
				x: fx,
				y: fy,
				isSvg: Boolean( json.data.isSvg ),
			};
			focusCache[ key ] = entry;
			return entry;
		} );
	}

	function persistFocusState( attachmentId, targetState ) {
		var body = new URLSearchParams();
		body.set( 'action', 'save_theme_media_focus' );
		body.set( 'nonce', NONCE );
		body.set( 'attachment_id', String( attachmentId ) );

		if ( ! targetState.isCustom ) {
			body.set( 'reset', '1' );
		} else {
			body.set( 'focus_x', String( clampCoord( targetState.x ) ) );
			body.set( 'focus_y', String( clampCoord( targetState.y ) ) );
		}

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
				throw new Error( 'Save failed' );
			}

			var savedCustom = Boolean( json.data.isCustom );
			var savedX = savedCustom ? clampCoord( json.data.focusX ) : 50;
			var savedY = savedCustom ? clampCoord( json.data.focusY ) : 50;

			focusCache[ String( attachmentId ) ] = {
				isCustom: savedCustom,
				x: savedX,
				y: savedY,
				isSvg: false,
			};

			var model = getMediaAttachmentModel( attachmentId );
			if ( model && typeof model.set === 'function' ) {
				model.set(
					{
						themeFocusX: savedX,
						themeFocusY: savedY,
						themeFocusCustom: savedCustom,
					},
					{ silent: true }
				);
				if ( json.data.thumbnailUrl ) {
					var sizes = Object.assign( {}, model.get( 'sizes' ) || {} );
					if ( sizes.thumbnail ) {
						sizes.thumbnail = Object.assign( {}, sizes.thumbnail, { url: json.data.thumbnailUrl } );
						model.set( 'sizes', sizes );
					}
				}
			}

			return {
				isCustom: savedCustom,
				x: savedX,
				y: savedY,
			};
		} );
	}

	function createCloseIconSvg() {
		var ns = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS( ns, 'svg' );
		svg.setAttribute( 'class', 'theme-focus-cancel-icon' );
		svg.setAttribute( 'viewBox', '0 0 12 12' );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.setAttribute( 'focusable', 'false' );

		var path = document.createElementNS( ns, 'path' );
		path.setAttribute( 'd', 'M2.2 2.2l7.6 7.6M9.8 2.2l-7.6 7.6' );
		path.setAttribute( 'stroke', 'currentColor' );
		path.setAttribute( 'stroke-width', '1.7' );
		path.setAttribute( 'stroke-linecap', 'round' );

		svg.appendChild( path );
		return svg;
	}

	function stopNativeDragPropagation( el ) {
		var events = [ 'pointerdown', 'mousedown', 'touchstart', 'click' ];
		for ( var i = 0; i < events.length; i++ ) {
			el.addEventListener( events[ i ], function ( evt ) {
				evt.stopPropagation();
			} );
		}
	}

	function enhanceImageEditPanel( panelEl ) {
		if ( ! panelEl || '1' === panelEl.dataset.themeFocusInitialized ) {
			return;
		}

		var idMatch = /^imgedit-panel-(\d+)$/.exec( panelEl.id || '' );
		if ( ! idMatch ) {
			return;
		}

		var attachmentId = parseInt( idMatch[ 1 ], 10 );
		if ( ! attachmentId || attachmentId <= 0 ) {
			return;
		}

		var cropWrapEl = panelEl.querySelector( '#imgedit-crop-' + attachmentId ) || panelEl.querySelector( '.imgedit-crop-wrap' );
		var saveEditsBtn = panelEl.querySelector( '.imgedit-submit-btn' );
		var cancelEditsBtn = panelEl.querySelector( '.imgedit-cancel-btn' );

		function getPreviewImg() {
			return panelEl.querySelector( '#image-preview-' + attachmentId ) || ( cropWrapEl && cropWrapEl.querySelector( 'img' ) );
		}

		if ( ! cropWrapEl || ! getPreviewImg() ) {
			return;
		}

		panelEl.dataset.themeFocusInitialized = '1';

		var state = {
			enabled: true,
			saving: false,
			saved: { isCustom: false, x: 50, y: 50 },
			draft: { isCustom: false, x: 50, y: 50 },
			down: null,
		};

		/* Lightweight, zero-layout-shift pass-through layer inside #imgedit-crop-<ID> */
		var layerEl = document.createElement( 'div' );
		layerEl.className = 'theme-focus-layer';
		layerEl.style.position = 'absolute';
		layerEl.style.left = '0px';
		layerEl.style.top = '0px';
		layerEl.style.pointerEvents = 'none';
		layerEl.hidden = true;

		var pinEl = document.createElement( 'div' );
		pinEl.className = 'theme-focus-pin';
		pinEl.hidden = true;

		var pillEl = document.createElement( 'div' );
		pillEl.className = 'theme-focus-pill';
		pillEl.hidden = true;
		stopNativeDragPropagation( pillEl );

		var centerBtn = document.createElement( 'button' );
		centerBtn.type = 'button';
		centerBtn.className = 'theme-focus-center-btn';
		centerBtn.textContent = CENTER_LABEL;

		var defaultTag = document.createElement( 'span' );
		defaultTag.className = 'theme-focus-default-tag';
		defaultTag.textContent = DEFAULT_TEXT;
		defaultTag.hidden = true;

		var sepEl = document.createElement( 'span' );
		sepEl.className = 'theme-focus-pill-sep';
		sepEl.hidden = true;

		var cancelBtn = document.createElement( 'button' );
		cancelBtn.type = 'button';
		cancelBtn.className = 'theme-focus-cancel-btn';
		cancelBtn.setAttribute( 'aria-label', CANCEL_LABEL );
		cancelBtn.title = CANCEL_LABEL;
		cancelBtn.appendChild( createCloseIconSvg() );
		cancelBtn.hidden = true;

		pillEl.appendChild( centerBtn );
		pillEl.appendChild( defaultTag );
		pillEl.appendChild( sepEl );
		pillEl.appendChild( cancelBtn );

		layerEl.appendChild( pinEl );
		layerEl.appendChild( pillEl );
		cropWrapEl.appendChild( layerEl );

		function hasRasterHistory() {
			var historyInput = document.getElementById( 'imgedit-history-' + attachmentId );
			var raw = historyInput ? String( historyInput.value || '' ).trim() : '';
			if ( '' === raw || '[]' === raw ) {
				return false;
			}
			try {
				var parsed = JSON.parse( raw );
				if ( Array.isArray( parsed ) ) {
					var undoneInput = document.getElementById( 'imgedit-undone-' + attachmentId );
					var undoneCount = undoneInput ? parseInt( undoneInput.value, 10 ) || 0 : 0;
					return ( parsed.length - undoneCount ) > 0;
				}
			} catch ( _e ) {}
			return true;
		}

		function isCropSelectionActive() {
			var selectionInput = document.getElementById( 'imgedit-selection-' + attachmentId );
			if ( selectionInput ) {
				var selRaw = String( selectionInput.value || '' ).trim();
				if ( '' !== selRaw ) {
					try {
						var parsedSel = JSON.parse( selRaw );
						if ( parsedSel && parsedSel.width > 2 && parsedSel.height > 2 ) {
							return true;
						}
					} catch ( _e ) {}
				}
			}
			var domSel = cropWrapEl.querySelector( '.imgareaselect-selection' );
			if ( domSel && domSel.offsetWidth > 2 && domSel.offsetHeight > 2 ) {
				var p = domSel.parentElement;
				if ( ! p || 'none' !== window.getComputedStyle( p ).display ) {
					return true;
				}
			}
			return false;
		}

		function isDirty() {
			return ! statesEqual( state.draft, state.saved );
		}

		function syncLayerBounds() {
			var imgEl = getPreviewImg();
			if ( ! imgEl || layerEl.hidden ) {
				return;
			}
			var imgRect = imgEl.getBoundingClientRect();
			if ( ! imgRect.width || ! imgRect.height ) {
				return;
			}
			layerEl.style.width = imgRect.width + 'px';
			layerEl.style.height = imgRect.height + 'px';

			var layRect = layerEl.getBoundingClientRect();
			var curLeft = parseFloat( layerEl.style.left ) || 0;
			var curTop = parseFloat( layerEl.style.top ) || 0;
			var dx = imgRect.left - layRect.left;
			var dy = imgRect.top - layRect.top;

			if ( Math.abs( dx ) > 0.05 ) {
				layerEl.style.left = ( curLeft + dx ) + 'px';
			}
			if ( Math.abs( dy ) > 0.05 ) {
				layerEl.style.top = ( curTop + dy ) + 'px';
			}
		}

		function syncSaveEditsButton() {
			if ( ! saveEditsBtn || state.saving ) {
				return;
			}
			if ( isDirty() ) {
				if ( saveEditsBtn.disabled ) {
					saveEditsBtn.disabled = false;
					saveEditsBtn.removeAttribute( 'disabled' );
				}
			} else if ( ! hasRasterHistory() ) {
				if ( ! saveEditsBtn.disabled ) {
					saveEditsBtn.disabled = true;
					saveEditsBtn.setAttribute( 'disabled', 'disabled' );
				}
			}
		}

		function syncUi() {
			if ( ! state.enabled ) {
				layerEl.hidden = true;
				return;
			}

			var dirty = isDirty();
			var cropActive = isCropSelectionActive();
			var showPin = state.draft.isCustom;
			var showPill = ! cropActive && ( state.draft.isCustom || dirty );

			layerEl.hidden = ! showPin && ! showPill;
			pinEl.hidden = ! showPin;
			pillEl.hidden = ! showPill;

			if ( ! layerEl.hidden ) {
				syncLayerBounds();
			}

			if ( showPin ) {
				pinEl.style.left = state.draft.x + '%';
				pinEl.style.top = state.draft.y + '%';
			}

			if ( showPill ) {
				pillEl.classList.remove( 'is-above', 'is-align-left', 'is-align-right', 'is-centered-notice' );

				if ( state.draft.isCustom ) {
					pillEl.style.left = state.draft.x + '%';
					pillEl.style.top = state.draft.y + '%';
					if ( state.draft.y > 76 ) {
						pillEl.classList.add( 'is-above' );
					}
					if ( state.draft.x < 20 ) {
						pillEl.classList.add( 'is-align-left' );
					} else if ( state.draft.x > 80 ) {
						pillEl.classList.add( 'is-align-right' );
					}
					centerBtn.hidden = false;
					defaultTag.hidden = true;
				} else {
					pillEl.style.left = '50%';
					pillEl.style.top = '50%';
					pillEl.classList.add( 'is-centered-notice' );
					centerBtn.hidden = true;
					defaultTag.hidden = false;
				}

				sepEl.hidden = ! dirty;
				cancelBtn.hidden = ! dirty;
			}

			syncSaveEditsButton();
		}

		/* Passive click listener: never blocks or alters WordPress Crop (imgAreaSelect) drags */
		cropWrapEl.addEventListener(
			'pointerdown',
			function ( evt ) {
				if ( ! state.enabled || state.saving ) {
					return;
				}
				if ( 0 !== evt.button && undefined !== evt.button ) {
					return;
				}
				var target = evt.target;
				if ( target && target.closest ) {
					if ( target.closest( '.theme-focus-pill' ) ) {
						return;
					}
					if ( target.closest( '.imgareaselect-selection, .imgareaselect-handle, .imgareaselect-border1, .imgareaselect-border2, .imgareaselect-border3, .imgareaselect-border4' ) ) {
						return;
					}
				}
				state.down = {
					x: evt.clientX,
					y: evt.clientY,
					hadCrop: isCropSelectionActive(),
				};
			},
			{ passive: true }
		);

		cropWrapEl.addEventListener(
			'pointerup',
			function ( evt ) {
				if ( ! state.down || ! state.enabled || state.saving ) {
					state.down = null;
					return;
				}

				var start = state.down;
				state.down = null;

				var dist = Math.hypot( evt.clientX - start.x, evt.clientY - start.y );
				var clientX = evt.clientX;
				var clientY = evt.clientY;

				window.setTimeout( function () {
					if ( dist >= 4 || start.hadCrop || isCropSelectionActive() ) {
						syncUi();
						return;
					}

					var imgEl = getPreviewImg();
					if ( ! imgEl ) {
						return;
					}
					var rect = imgEl.getBoundingClientRect();
					if ( ! rect.width || ! rect.height ) {
						return;
					}
					if ( clientX < rect.left || clientX > rect.right || clientY < rect.top || clientY > rect.bottom ) {
						return;
					}

					var relX = clampCoord( ( ( clientX - rect.left ) / rect.width ) * 100 );
					var relY = clampCoord( ( ( clientY - rect.top ) / rect.height ) * 100 );

					if ( isCenterCoord( relX, relY ) ) {
						state.draft = { isCustom: false, x: 50, y: 50 };
					} else {
						state.draft = { isCustom: true, x: relX, y: relY };
					}
					syncUi();
				}, 0 );
			},
			{ passive: true }
		);

		/* Keep pill hidden while a manual Crop selection box is drawn, and resync on toolbar clicks */
		panelEl.addEventListener(
			'mouseup',
			function () {
				window.setTimeout( syncUi, 20 );
			},
			{ passive: true }
		);

		centerBtn.addEventListener( 'click', function ( evt ) {
			evt.preventDefault();
			evt.stopPropagation();
			state.draft = { isCustom: false, x: 50, y: 50 };
			syncUi();
		} );

		cancelBtn.addEventListener( 'click', function ( evt ) {
			evt.preventDefault();
			evt.stopPropagation();
			state.draft = {
				isCustom: state.saved.isCustom,
				x: state.saved.x,
				y: state.saved.y,
			};
			syncUi();
		} );

		var ro = 'undefined' !== typeof ResizeObserver
			? new ResizeObserver( function () {
				syncUi();
			} )
			: null;
		var boundPreviewImg = null;

		function bindPreviewImageEvents() {
			var imgEl = getPreviewImg();
			if ( ! imgEl || imgEl === boundPreviewImg ) {
				return;
			}
			if ( boundPreviewImg && ro ) {
				try {
					ro.unobserve( boundPreviewImg );
				} catch ( _e ) {}
			}
			boundPreviewImg = imgEl;
			imgEl.addEventListener( 'load', function () {
				if ( ! cropWrapEl.contains( layerEl ) ) {
					cropWrapEl.appendChild( layerEl );
				}
				syncUi();
				window.setTimeout( syncUi, 120 );
			} );
			if ( ro ) {
				ro.observe( imgEl );
			}
		}

		bindPreviewImageEvents();
		if ( ro ) {
			ro.observe( panelEl );
		}
		window.addEventListener( 'load', syncUi );
		window.addEventListener( 'resize', syncUi );

		/* Re-attach focus layer cleanly if WordPress refreshEditor replaces #image-preview-<ID> */
		if ( 'undefined' !== typeof MutationObserver ) {
			var wrapObs = new MutationObserver( function () {
				bindPreviewImageEvents();
				if ( ! cropWrapEl.contains( layerEl ) ) {
					window.setTimeout( function () {
						if ( ! cropWrapEl.contains( layerEl ) ) {
							cropWrapEl.appendChild( layerEl );
							syncUi();
						}
					}, 0 );
				}
			} );
			wrapObs.observe( cropWrapEl, { childList: true } );
		}

		/* Keep Save Edits enabled if WordPress Undo clears raster history while Focus Point is still dirty */
		if ( saveEditsBtn && 'undefined' !== typeof MutationObserver ) {
			var btnObs = new MutationObserver( function () {
				if ( isDirty() && ! state.saving && saveEditsBtn.disabled ) {
					saveEditsBtn.disabled = false;
					saveEditsBtn.removeAttribute( 'disabled' );
				}
			} );
			btnObs.observe( saveEditsBtn, { attributes: true, attributeFilter: [ 'disabled' ] } );
		}

		if ( saveEditsBtn ) {
			saveEditsBtn.addEventListener(
				'click',
				function ( evt ) {
					if ( ! isDirty() ) {
						return;
					}

					evt.preventDefault();
					evt.stopImmediatePropagation();

					if ( state.saving ) {
						return;
					}

					state.saving = true;
					saveEditsBtn.disabled = true;

					persistFocusState( attachmentId, state.draft )
						.then( function ( persisted ) {
							state.saving = false;
							state.saved = {
								isCustom: persisted.isCustom,
								x: persisted.x,
								y: persisted.y,
							};
							state.draft = {
								isCustom: persisted.isCustom,
								x: persisted.x,
								y: persisted.y,
							};

							if ( hasRasterHistory() ) {
								var nonceInput = document.getElementById( 'imgedit-nonce-' + attachmentId );
								if ( window.imageEdit && typeof window.imageEdit.save === 'function' && nonceInput ) {
									window.imageEdit.save( attachmentId, nonceInput.value );
								}
							} else if ( cancelEditsBtn ) {
								cancelEditsBtn.click();
							} else if ( window.imageEdit && typeof window.imageEdit.close === 'function' ) {
								window.imageEdit.close( attachmentId, 1 );
							}
						} )
						.catch( function () {
							state.saving = false;
							syncSaveEditsButton();
						} );
				},
				true
			);
		}

		fetchFocusState( attachmentId )
			.then( function ( info ) {
				if ( info.isSvg ) {
					state.enabled = false;
					syncUi();
					return;
				}
				state.saved = {
					isCustom: Boolean( info.isCustom ),
					x: info.isCustom ? clampCoord( info.x ) : 50,
					y: info.isCustom ? clampCoord( info.y ) : 50,
				};
				state.draft = {
					isCustom: state.saved.isCustom,
					x: state.saved.x,
					y: state.saved.y,
				};
				syncUi();
			} )
			.catch( function () {} );

		syncUi();
	}

	function scanForImageEditPanels( root ) {
		var scope = root && root.querySelectorAll ? root : document;
		if ( root && 1 === root.nodeType && root.id && 0 === root.id.indexOf( 'imgedit-panel-' ) ) {
			enhanceImageEditPanel( root );
		}
		var panels = scope.querySelectorAll( '[id^="imgedit-panel-"]' );
		for ( var i = 0; i < panels.length; i++ ) {
			enhanceImageEditPanel( panels[ i ] );
		}
	}

	function bootstrap() {
		scanForImageEditPanels( document );

		if ( 'undefined' !== typeof MutationObserver && document.body ) {
			var obs = new MutationObserver( function ( mutations ) {
				for ( var i = 0; i < mutations.length; i++ ) {
					var added = mutations[ i ].addedNodes;
					if ( ! added || ! added.length ) {
						continue;
					}
					for ( var j = 0; j < added.length; j++ ) {
						var node = added[ j ];
						if ( node && 1 === node.nodeType ) {
							scanForImageEditPanels( node );
						}
					}
				}
			} );
			obs.observe( document.body, { childList: true, subtree: true } );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', bootstrap );
	} else {
		bootstrap();
	}
} )( window.wp );
