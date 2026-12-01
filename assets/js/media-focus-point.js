( function ( wp ) {
	'use strict';

	var config = window.themeMediaFocusConfig || {};
	var AJAX_URL = config.ajaxUrl || window.ajaxurl || '/wp-admin/admin-ajax.php';
	var NONCE = config.nonce || '';
	var BTN_LABEL = config.buttonLabel || 'Focus Point';
	var PANEL_TITLE = config.panelTitle || 'Focus Point';
	var HELP_TEXT = config.helpText || 'Click or drag directly on the image preview to set the focal point used whenever this image is cropped.';
	var X_LABEL = config.xLabel || 'Horizontal (X)';
	var Y_LABEL = config.yLabel || 'Vertical (Y)';
	var SAVE_BTN_LABEL = config.saveButtonLabel || 'Save Focus Point';
	var RESET_LABEL = config.resetLabel || 'Center (50%, 50%)';
	var SAVING_TEXT = config.savingText || 'Saving\u2026';
	var SAVED_TEXT = config.savedText || 'Focus point saved.';
	var ERROR_TEXT = config.errorText || 'Could not save focus point.';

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

	function coordsEqual( ax, ay, bx, by ) {
		return Math.abs( ax - bx ) < 0.05 && Math.abs( ay - by ) < 0.05;
	}

	function getMediaAttachmentModel( attachmentId ) {
		if ( wp && wp.media && wp.media.model && wp.media.model.Attachment && typeof wp.media.model.Attachment.get === 'function' ) {
			return wp.media.model.Attachment.get( attachmentId );
		}
		return null;
	}

	function fetchFocusPoint( attachmentId ) {
		var key = String( attachmentId );
		if ( focusCache[ key ] ) {
			return Promise.resolve( focusCache[ key ] );
		}

		var model = getMediaAttachmentModel( attachmentId );
		if ( model && typeof model.get === 'function' ) {
			var mx = model.get( 'themeFocusX' );
			var my = model.get( 'themeFocusY' );
			if ( undefined !== mx && undefined !== my ) {
				var cached = {
					focusX: clampCoord( mx ),
					focusY: clampCoord( my ),
					isSvg: Boolean( model.get( 'themeIsSvg' ) ),
				};
				focusCache[ key ] = cached;
				return Promise.resolve( cached );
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
				throw new Error( ERROR_TEXT );
			}
			var entry = {
				focusX: clampCoord( json.data.focusX ),
				focusY: clampCoord( json.data.focusY ),
				isSvg: Boolean( json.data.isSvg ),
			};
			focusCache[ key ] = entry;
			return entry;
		} );
	}

	function saveFocusPoint( attachmentId, x, y ) {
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

			var savedX = clampCoord( json.data.focusX );
			var savedY = clampCoord( json.data.focusY );
			focusCache[ String( attachmentId ) ] = {
				focusX: savedX,
				focusY: savedY,
				isSvg: false,
			};

			var model = getMediaAttachmentModel( attachmentId );
			if ( model && typeof model.set === 'function' ) {
				model.set( { themeFocusX: savedX, themeFocusY: savedY }, { silent: true } );
				if ( json.data.thumbnailUrl ) {
					var sizes = Object.assign( {}, model.get( 'sizes' ) || {} );
					if ( sizes.thumbnail ) {
						sizes.thumbnail = Object.assign( {}, sizes.thumbnail, { url: json.data.thumbnailUrl } );
						model.set( 'sizes', sizes );
					}
				}
			}

			return json.data;
		} );
	}

	function createFocusButtonIcon() {
		var ns = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS( ns, 'svg' );
		svg.setAttribute( 'class', 'theme-imgedit-focus-btn-icon' );
		svg.setAttribute( 'viewBox', '0 0 20 20' );
		svg.setAttribute( 'width', '16' );
		svg.setAttribute( 'height', '16' );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.setAttribute( 'focusable', 'false' );

		var ring = document.createElementNS( ns, 'circle' );
		ring.setAttribute( 'cx', '10' );
		ring.setAttribute( 'cy', '10' );
		ring.setAttribute( 'r', '5.8' );
		ring.setAttribute( 'fill', 'none' );
		ring.setAttribute( 'stroke', 'currentColor' );
		ring.setAttribute( 'stroke-width', '1.6' );

		var dot = document.createElementNS( ns, 'circle' );
		dot.setAttribute( 'cx', '10' );
		dot.setAttribute( 'cy', '10' );
		dot.setAttribute( 'r', '2' );
		dot.setAttribute( 'fill', 'currentColor' );

		var ticks = document.createElementNS( ns, 'path' );
		ticks.setAttribute( 'd', 'M10 1.5v3M10 15.5v3M1.5 10h3M15.5 10h3' );
		ticks.setAttribute( 'stroke', 'currentColor' );
		ticks.setAttribute( 'stroke-width', '1.6' );
		ticks.setAttribute( 'stroke-linecap', 'round' );

		svg.appendChild( ring );
		svg.appendChild( dot );
		svg.appendChild( ticks );
		return svg;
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

		var menuEl = panelEl.querySelector( '.imgedit-panel-tools .imgedit-menu' );
		var cropWrapEl = panelEl.querySelector( '#imgedit-crop-' + attachmentId ) || panelEl.querySelector( '.imgedit-crop-wrap' );
		var previewImgEl = panelEl.querySelector( '#image-preview-' + attachmentId ) || ( cropWrapEl && cropWrapEl.querySelector( 'img' ) );
		var settingsTarget = panelEl.querySelector( '.imgedit-settings .imgedit-tool-active' ) || panelEl.querySelector( '.imgedit-settings' );
		var saveEditsBtn = panelEl.querySelector( '.imgedit-submit-btn' );
		var cancelEditsBtn = panelEl.querySelector( '.imgedit-cancel-btn' );
		var historyInput = document.getElementById( 'imgedit-history-' + attachmentId );
		var nonceInput = document.getElementById( 'imgedit-nonce-' + attachmentId );

		if ( ! menuEl || ! cropWrapEl || ! previewImgEl || ! settingsTarget ) {
			return;
		}

		panelEl.dataset.themeFocusInitialized = '1';
		cropWrapEl.classList.add( 'theme-focus-crop-host' );

		var state = {
			active: false,
			dragging: false,
			saving: false,
			savedX: 50,
			savedY: 50,
			x: 50,
			y: 50,
			statusTimer: null,
		};

		/* 1. Toolbar Button inside .imgedit-menu */
		var groupDomId = 'imgedit-focus-group-' + attachmentId;
		var focusBtn = document.createElement( 'button' );
		focusBtn.type = 'button';
		focusBtn.className = 'imgedit-focus button';
		focusBtn.setAttribute( 'aria-expanded', 'false' );
		focusBtn.setAttribute( 'aria-controls', groupDomId );
		focusBtn.appendChild( createFocusButtonIcon() );
		var btnText = document.createElement( 'span' );
		btnText.textContent = BTN_LABEL;
		focusBtn.appendChild( btnText );
		menuEl.appendChild( focusBtn );

		/* 2. Direct Overlay over #image-preview-<ID> */
		var overlay = document.createElement( 'div' );
		overlay.className = 'theme-imgedit-focus-overlay';
		overlay.hidden = true;

		var gridEl = document.createElement( 'div' );
		gridEl.className = 'theme-imgedit-focus-grid';

		var lineXEl = document.createElement( 'div' );
		lineXEl.className = 'theme-imgedit-focus-line-x';

		var lineYEl = document.createElement( 'div' );
		lineYEl.className = 'theme-imgedit-focus-line-y';

		var pinEl = document.createElement( 'div' );
		pinEl.className = 'theme-imgedit-focus-pin';

		overlay.appendChild( gridEl );
		overlay.appendChild( lineXEl );
		overlay.appendChild( lineYEl );
		overlay.appendChild( pinEl );
		cropWrapEl.appendChild( overlay );

		/* 3. Settings Panel inside .imgedit-settings */
		var groupEl = document.createElement( 'div' );
		groupEl.id = groupDomId;
		groupEl.className = 'imgedit-group theme-imgedit-focus-group';
		groupEl.tabIndex = -1;

		var groupTop = document.createElement( 'div' );
		groupTop.className = 'imgedit-group-top';

		var heading = document.createElement( 'h2' );
		heading.textContent = PANEL_TITLE;

		var helpP = document.createElement( 'p' );
		helpP.className = 'theme-imgedit-focus-help';
		helpP.textContent = HELP_TEXT;

		var fieldsGrid = document.createElement( 'div' );
		fieldsGrid.className = 'theme-imgedit-focus-fields';

		function createCoordField( idSuffix, labelText ) {
			var wrap = document.createElement( 'div' );
			wrap.className = 'theme-imgedit-focus-field';
			var inputId = 'theme-imgedit-focus-' + idSuffix + '-' + attachmentId;
			var lbl = document.createElement( 'label' );
			lbl.setAttribute( 'for', inputId );
			lbl.textContent = labelText;

			var inpWrap = document.createElement( 'div' );
			inpWrap.className = 'theme-imgedit-input-wrap';

			var inp = document.createElement( 'input' );
			inp.type = 'number';
			inp.id = inputId;
			inp.className = 'theme-imgedit-input-' + idSuffix;
			inp.min = '0';
			inp.max = '100';
			inp.step = '0.5';
			inp.value = '50';

			var unit = document.createElement( 'span' );
			unit.textContent = '%';

			inpWrap.appendChild( inp );
			inpWrap.appendChild( unit );
			wrap.appendChild( lbl );
			wrap.appendChild( inpWrap );
			return { wrap: wrap, input: inp };
		}

		var xField = createCoordField( 'x', X_LABEL );
		var yField = createCoordField( 'y', Y_LABEL );
		fieldsGrid.appendChild( xField.wrap );
		fieldsGrid.appendChild( yField.wrap );

		var actionsWrap = document.createElement( 'div' );
		actionsWrap.className = 'imgedit-submit theme-imgedit-focus-actions';

		var saveFocusBtn = document.createElement( 'button' );
		saveFocusBtn.type = 'button';
		saveFocusBtn.className = 'button button-primary theme-imgedit-save-focus-btn';
		saveFocusBtn.textContent = SAVE_BTN_LABEL;

		var resetFocusBtn = document.createElement( 'button' );
		resetFocusBtn.type = 'button';
		resetFocusBtn.className = 'button theme-imgedit-reset-focus-btn';
		resetFocusBtn.textContent = RESET_LABEL;

		actionsWrap.appendChild( saveFocusBtn );
		actionsWrap.appendChild( resetFocusBtn );

		var statusEl = document.createElement( 'p' );
		statusEl.className = 'theme-imgedit-focus-status';
		statusEl.setAttribute( 'aria-live', 'polite' );

		groupTop.appendChild( heading );
		groupTop.appendChild( helpP );
		groupTop.appendChild( fieldsGrid );
		groupTop.appendChild( actionsWrap );
		groupTop.appendChild( statusEl );
		groupEl.appendChild( groupTop );
		settingsTarget.appendChild( groupEl );

		function hasRasterHistory() {
			var raw = historyInput ? String( historyInput.value || '' ).trim() : '';
			return '' !== raw && '[]' !== raw;
		}

		function isDirty() {
			return ! coordsEqual( state.x, state.y, state.savedX, state.savedY );
		}

		function setStatus( msg, mode ) {
			if ( state.statusTimer ) {
				window.clearTimeout( state.statusTimer );
				state.statusTimer = null;
			}
			statusEl.textContent = msg || '';
			statusEl.classList.remove( 'is-saving', 'is-error' );
			if ( mode ) {
				statusEl.classList.add( mode );
			}
			if ( msg && ! mode ) {
				state.statusTimer = window.setTimeout( function () {
					statusEl.textContent = '';
				}, 2600 );
			}
		}

		function syncOverlayBounds() {
			if ( ! previewImgEl || ! previewImgEl.offsetWidth || ! previewImgEl.offsetHeight ) {
				return;
			}
			overlay.style.left = previewImgEl.offsetLeft + 'px';
			overlay.style.top = previewImgEl.offsetTop + 'px';
			overlay.style.width = previewImgEl.offsetWidth + 'px';
			overlay.style.height = previewImgEl.offsetHeight + 'px';
		}

		function syncUi( skipActiveInput ) {
			var xPct = state.x + '%';
			var yPct = state.y + '%';
			pinEl.style.left = xPct;
			pinEl.style.top = yPct;
			lineXEl.style.left = xPct;
			lineYEl.style.top = yPct;

			if ( ! skipActiveInput || document.activeElement !== xField.input ) {
				xField.input.value = formatCoord( state.x );
			}
			if ( ! skipActiveInput || document.activeElement !== yField.input ) {
				yField.input.value = formatCoord( state.y );
			}

			resetFocusBtn.disabled = state.saving || coordsEqual( state.x, state.y, 50, 50 );
			saveFocusBtn.disabled = state.saving || ! isDirty();

			if ( saveEditsBtn && ! state.saving ) {
				if ( isDirty() ) {
					saveEditsBtn.disabled = false;
					saveEditsBtn.removeAttribute( 'disabled' );
				} else if ( ! hasRasterHistory() ) {
					saveEditsBtn.disabled = true;
					saveEditsBtn.setAttribute( 'disabled', 'disabled' );
				}
			}
		}

		function collapseNativeImageEditTools() {
			if ( window.imageEdit && window.imageEdit.iasapi && typeof window.imageEdit.iasapi.cancelSelection === 'function' ) {
				try {
					window.imageEdit.iasapi.cancelSelection();
				} catch ( _e ) {}
			}

			var otherButtons = menuEl.querySelectorAll( 'button:not(.imgedit-focus)' );
			for ( var i = 0; i < otherButtons.length; i++ ) {
				if ( 'true' === otherButtons[ i ].getAttribute( 'aria-expanded' ) ) {
					otherButtons[ i ].setAttribute( 'aria-expanded', 'false' );
				}
			}

			var otherGroups = settingsTarget.querySelectorAll( '.imgedit-group:not(.theme-imgedit-focus-group)' );
			for ( var j = 0; j < otherGroups.length; j++ ) {
				otherGroups[ j ].classList.remove( 'imgedit-panel-active' );
			}
		}

		function setFocusMode( nextActive ) {
			state.active = Boolean( nextActive );
			focusBtn.setAttribute( 'aria-expanded', state.active ? 'true' : 'false' );
			overlay.hidden = ! state.active;
			if ( state.active ) {
				collapseNativeImageEditTools();
				groupEl.classList.add( 'imgedit-panel-active' );
				syncOverlayBounds();
				syncUi( false );
			} else {
				groupEl.classList.remove( 'imgedit-panel-active' );
			}
		}

		focusBtn.addEventListener( 'click', function ( evt ) {
			evt.preventDefault();
			setFocusMode( ! state.active );
		} );

		/* Deactivate Focus Point mode automatically when user clicks Crop, Scale, or Image Rotation */
		menuEl.addEventListener( 'click', function ( evt ) {
			var clickedBtn = evt.target && evt.target.closest ? evt.target.closest( 'button' ) : null;
			if ( clickedBtn && clickedBtn !== focusBtn && state.active ) {
				setFocusMode( false );
			}
		}, true );

		previewImgEl.addEventListener( 'load', function () {
			syncOverlayBounds();
		} );

		if ( 'undefined' !== typeof ResizeObserver ) {
			var ro = new ResizeObserver( function () {
				if ( state.active ) {
					syncOverlayBounds();
				}
			} );
			ro.observe( previewImgEl );
		}

		function updateFromPointer( evt ) {
			var rect = previewImgEl.getBoundingClientRect();
			if ( ! rect.width || ! rect.height ) {
				return;
			}
			var relX = ( ( evt.clientX - rect.left ) / rect.width ) * 100;
			var relY = ( ( evt.clientY - rect.top ) / rect.height ) * 100;
			state.x = clampCoord( relX );
			state.y = clampCoord( relY );
			syncUi( false );
		}

		overlay.addEventListener( 'pointerdown', function ( evt ) {
			if ( 0 !== evt.button && undefined !== evt.button ) {
				return;
			}
			evt.preventDefault();
			state.dragging = true;
			overlay.classList.add( 'is-dragging' );
			if ( overlay.setPointerCapture && undefined !== evt.pointerId ) {
				try {
					overlay.setPointerCapture( evt.pointerId );
				} catch ( _e ) {}
			}
			updateFromPointer( evt );
		} );

		overlay.addEventListener( 'pointermove', function ( evt ) {
			if ( ! state.dragging ) {
				return;
			}
			evt.preventDefault();
			updateFromPointer( evt );
		} );

		function endPointerDrag( evt ) {
			if ( ! state.dragging ) {
				return;
			}
			state.dragging = false;
			overlay.classList.remove( 'is-dragging' );
			if ( overlay.releasePointerCapture && evt && undefined !== evt.pointerId ) {
				try {
					overlay.releasePointerCapture( evt.pointerId );
				} catch ( _e ) {}
			}
		}

		overlay.addEventListener( 'pointerup', endPointerDrag );
		overlay.addEventListener( 'pointercancel', endPointerDrag );

		xField.input.addEventListener( 'input', function () {
			state.x = clampCoord( xField.input.value );
			syncUi( true );
		} );
		xField.input.addEventListener( 'change', function () {
			state.x = clampCoord( xField.input.value );
			syncUi( false );
		} );

		yField.input.addEventListener( 'input', function () {
			state.y = clampCoord( yField.input.value );
			syncUi( true );
		} );
		yField.input.addEventListener( 'change', function () {
			state.y = clampCoord( yField.input.value );
			syncUi( false );
		} );

		function runSaveFocus( closeAfterSave ) {
			if ( state.saving ) {
				return Promise.resolve();
			}
			state.saving = true;
			setStatus( SAVING_TEXT, 'is-saving' );
			syncUi( false );

			return saveFocusPoint( attachmentId, state.x, state.y )
				.then( function ( data ) {
					state.saving = false;
					state.savedX = clampCoord( data.focusX );
					state.savedY = clampCoord( data.focusY );
					state.x = state.savedX;
					state.y = state.savedY;
					setStatus( SAVED_TEXT, '' );
					syncUi( false );

					if ( closeAfterSave ) {
						if ( cancelEditsBtn ) {
							cancelEditsBtn.click();
						} else if ( window.imageEdit && typeof window.imageEdit.close === 'function' ) {
							window.imageEdit.close( attachmentId, 1 );
						}
					}
				} )
				.catch( function () {
					state.saving = false;
					setStatus( ERROR_TEXT, 'is-error' );
					syncUi( false );
				} );
		}

		saveFocusBtn.addEventListener( 'click', function ( evt ) {
			evt.preventDefault();
			runSaveFocus( false );
		} );

		resetFocusBtn.addEventListener( 'click', function ( evt ) {
			evt.preventDefault();
			state.x = 50;
			state.y = 50;
			syncUi( false );
			runSaveFocus( false );
		} );

		/* Integrate with top-bar "Save Edits" button when Focus Point has unsaved changes */
		if ( saveEditsBtn ) {
			saveEditsBtn.addEventListener( 'click', function ( evt ) {
				if ( ! isDirty() ) {
					return;
				}
				evt.preventDefault();
				evt.stopImmediatePropagation();

				if ( hasRasterHistory() ) {
					runSaveFocus( false ).then( function () {
						if ( window.imageEdit && typeof window.imageEdit.save === 'function' && nonceInput ) {
							window.imageEdit.save( attachmentId, nonceInput.value );
						}
					} );
				} else {
					runSaveFocus( true );
				}
			}, true );
		}

		/* Load saved Focus Point coordinates asynchronously */
		fetchFocusPoint( attachmentId )
			.then( function ( info ) {
				if ( info.isSvg ) {
					focusBtn.style.display = 'none';
					setFocusMode( false );
					return;
				}
				state.savedX = clampCoord( info.focusX );
				state.savedY = clampCoord( info.focusY );
				state.x = state.savedX;
				state.y = state.savedY;
				syncUi( false );
			} )
			.catch( function () {} );

		syncUi( false );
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
