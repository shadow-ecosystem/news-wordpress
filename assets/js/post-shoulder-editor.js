( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.data ) {
		return;
	}

	var config = window.themePostShoulderConfig || {};
	var META_KEY = config.metaKey || 'theme_story_kicker';
	var PLACEHOLDER = config.placeholder || 'Add shoulder';
	var ARIA_LABEL = config.label || 'Shoulder';

	var mountedInputs = [];
	var lastDispatchedValue = null;

	function getEditorStore() {
		return wp.data.select( 'core/editor' );
	}

	function getPostType() {
		var editor = getEditorStore();
		return editor && typeof editor.getCurrentPostType === 'function' ? editor.getCurrentPostType() : '';
	}

	function getStoredShoulderValue() {
		var editor = getEditorStore();
		if ( ! editor || typeof editor.getEditedPostAttribute !== 'function' ) {
			return '';
		}
		var meta = editor.getEditedPostAttribute( 'meta' );
		if ( ! meta || typeof meta !== 'object' ) {
			return '';
		}
		return typeof meta[ META_KEY ] === 'string' ? meta[ META_KEY ] : '';
	}

	function setStoredShoulderValue( nextValue ) {
		var editor = getEditorStore();
		var dispatch = wp.data.dispatch( 'core/editor' );
		if ( ! editor || ! dispatch || typeof dispatch.editPost !== 'function' ) {
			return;
		}
		var currentMeta = editor.getEditedPostAttribute( 'meta' );
		var nextMeta = Object.assign( {}, currentMeta && typeof currentMeta === 'object' ? currentMeta : {} );
		nextMeta[ META_KEY ] = nextValue;
		lastDispatchedValue = nextValue;
		dispatch.editPost( { meta: nextMeta } );
	}

	function resizeTextarea( textarea ) {
		if ( ! textarea ) {
			return;
		}
		textarea.style.height = 'auto';
		textarea.style.height = Math.max( 30, textarea.scrollHeight ) + 'px';
	}

	function ensureInlineStylesheetFallback( doc ) {
		if ( ! doc || ! doc.head || doc.getElementById( 'theme-post-shoulder-inline-css' ) ) {
			return;
		}
		var linkedCss = doc.querySelector( 'link[href*="post-shoulder-editor.css"]' );
		if ( linkedCss ) {
			return;
		}
		var style = doc.createElement( 'style' );
		style.id = 'theme-post-shoulder-inline-css';
		style.textContent =
			'.theme-editor-shoulder-wrap{display:block;width:100%;margin:0 0 8px;padding:0}' +
			'.theme-editor-shoulder-input{display:block;width:100%;margin:0;padding:0;border:0!important;outline:none!important;background:transparent!important;box-shadow:none!important;resize:none;overflow:hidden;font-family:inherit;font-size:23px;font-weight:700;line-height:1.3;color:#d60000;box-sizing:border-box;min-height:1.35em}' +
			'.theme-editor-shoulder-input::placeholder{color:rgba(30,30,30,0.45);font-weight:600;opacity:1}';
		doc.head.appendChild( style );
	}

	function matchTitleTypography( doc, wrap, input, titleEl, titleWrapper ) {
		var view = doc.defaultView || window;
		if ( ! view || ! titleEl || ! wrap ) {
			return;
		}
		var titleStyle = view.getComputedStyle( titleEl );
		if ( ! titleStyle ) {
			return;
		}

		// Reset horizontal geometry before measuring so prior desktop offsets never inflate wrapper width.
		wrap.style.width = '';
		wrap.style.maxWidth = '100%';
		wrap.style.marginLeft = '0px';
		wrap.style.marginRight = '0px';

		var titleRect = titleEl.getBoundingClientRect();
		if ( titleWrapper ) {
			var wrapperRect = titleWrapper.getBoundingClientRect();
			var wrapperStyle = view.getComputedStyle( titleWrapper );
			var padLeft = wrapperStyle ? parseFloat( wrapperStyle.paddingLeft ) || 0 : 0;
			var borderLeft = wrapperStyle ? parseFloat( wrapperStyle.borderLeftWidth ) || 0 : 0;
			var innerLeft = wrapperRect.left + padLeft + borderLeft;
			var offsetLeft = Math.max( 0, titleRect.left - innerLeft );
			wrap.style.marginLeft = offsetLeft + 'px';
		}

		if ( titleRect.width > 0 ) {
			wrap.style.width = titleRect.width + 'px';
		}
		wrap.style.maxWidth = titleStyle.maxWidth || 'none';
		wrap.style.paddingLeft = titleStyle.paddingLeft;
		wrap.style.paddingRight = titleStyle.paddingRight;
		wrap.style.boxSizing = titleStyle.boxSizing || 'border-box';

		if ( titleStyle.fontFamily ) {
			input.style.fontFamily = titleStyle.fontFamily;
		}
		if ( titleStyle.textAlign ) {
			input.style.textAlign = titleStyle.textAlign;
		}
		if ( titleStyle.letterSpacing ) {
			input.style.letterSpacing = titleStyle.letterSpacing;
		}
		var titleSize = parseFloat( titleStyle.fontSize );
		if ( ! isNaN( titleSize ) && titleSize > 0 ) {
			var scaledSize = Math.max( 12, Math.min( Math.round( titleSize - 6 ), Math.max( 19, Math.min( 28, Math.round( titleSize * 0.72 ) ) ) ) );
			input.style.fontSize = scaledSize + 'px';
		}
		resizeTextarea( input );
	}

	function bindResizeSync( doc, wrap, input, titleEl, titleWrapper ) {
		if ( ! doc || wrap.dataset.themeResizeBound ) {
			return;
		}
		wrap.dataset.themeResizeBound = '1';

		var syncing = false;
		var onResize = function () {
			if ( syncing || ! wrap.isConnected || ! titleEl.isConnected ) {
				return;
			}
			syncing = true;
			matchTitleTypography( doc, wrap, input, titleEl, titleWrapper );
			syncing = false;
		};

		var view = doc.defaultView;
		if ( view && 'ResizeObserver' in view ) {
			var ro = new view.ResizeObserver( onResize );
			ro.observe( titleEl );
			if ( titleWrapper ) {
				ro.observe( titleWrapper );
			}
		}
		if ( view ) {
			view.addEventListener( 'resize', onResize );
		}
	}

	function mountInDocument( doc ) {
		if ( ! doc || getPostType() !== ( config.postType || 'post' ) ) {
			return;
		}

		var titleWrapper = doc.querySelector( '.editor-visual-editor__post-title-wrapper, .edit-post-visual-editor__post-title-wrapper' );
		var titleBlock = titleWrapper ? titleWrapper.querySelector( '.wp-block-post-title' ) : null;
		if ( ! titleWrapper || ! titleBlock ) {
			return;
		}

		ensureInlineStylesheetFallback( doc );

		var existingWrap = titleWrapper.querySelector( '.theme-editor-shoulder-wrap' );
		if ( existingWrap ) {
			var existingInput = existingWrap.querySelector( '.theme-editor-shoulder-input' );
			if ( existingInput ) {
				matchTitleTypography( doc, existingWrap, existingInput, titleBlock, titleWrapper );
				bindResizeSync( doc, existingWrap, existingInput, titleBlock, titleWrapper );
				syncInputFromStore( existingInput );
			}
			return;
		}

		var wrap = doc.createElement( 'div' );
		wrap.className = 'theme-editor-shoulder-wrap';

		var input = doc.createElement( 'textarea' );
		input.rows = 1;
		input.className = 'theme-editor-shoulder-input';
		input.setAttribute( 'aria-label', ARIA_LABEL );
		input.setAttribute( 'placeholder', PLACEHOLDER );
		input.value = getStoredShoulderValue();

		wrap.appendChild( input );
		titleWrapper.insertBefore( wrap, titleBlock );
		matchTitleTypography( doc, wrap, input, titleBlock, titleWrapper );
		bindResizeSync( doc, wrap, input, titleBlock, titleWrapper );

		input.addEventListener( 'input', function () {
			var sanitized = input.value.replace( /[\r\n]+/g, ' ' );
			if ( sanitized !== input.value ) {
				input.value = sanitized;
			}
			resizeTextarea( input );
			setStoredShoulderValue( sanitized );
		} );

		input.addEventListener( 'keydown', function ( evt ) {
			if ( 'Enter' === evt.key ) {
				evt.preventDefault();
				var targetTitle = titleWrapper.querySelector( '.wp-block-post-title' );
				if ( targetTitle && typeof targetTitle.focus === 'function' ) {
					targetTitle.focus();
				}
			}
		} );

		mountedInputs.push( input );
		resizeTextarea( input );
	}

	function syncInputFromStore( input ) {
		if ( ! input || ! input.isConnected ) {
			return;
		}
		var doc = input.ownerDocument || document;
		var storeVal = getStoredShoulderValue();
		if ( doc.activeElement === input && storeVal === lastDispatchedValue ) {
			return;
		}
		if ( input.value !== storeVal ) {
			input.value = storeVal;
			resizeTextarea( input );
		}
	}

	function scanAllCanvases() {
		mountedInputs = mountedInputs.filter( function ( inp ) {
			return inp && inp.isConnected;
		} );

		mountInDocument( document );

		var iframe = document.querySelector( 'iframe[name="editor-canvas"]' );
		if ( iframe ) {
			if ( ! iframe.dataset.themeShoulderBound ) {
				iframe.dataset.themeShoulderBound = '1';
				iframe.addEventListener( 'load', function () {
					try {
						if ( iframe.contentDocument ) {
							mountInDocument( iframe.contentDocument );
							observeDocument( iframe.contentDocument );
						}
					} catch ( err ) {}
				} );
			}
			try {
				if ( iframe.contentDocument && iframe.contentDocument.body ) {
					mountInDocument( iframe.contentDocument );
					observeDocument( iframe.contentDocument );
				}
			} catch ( err ) {}
		}

		mountedInputs.forEach( syncInputFromStore );
	}

	function observeDocument( targetDoc ) {
		if ( ! targetDoc || ! targetDoc.body || targetDoc.body.dataset.themeShoulderObserved ) {
			return;
		}
		targetDoc.body.dataset.themeShoulderObserved = '1';
		var timer = null;
		var observer = new MutationObserver( function () {
			if ( timer ) {
				return;
			}
			timer = setTimeout( function () {
				timer = null;
				mountInDocument( targetDoc );
			}, 40 );
		} );
		observer.observe( targetDoc.body, { childList: true, subtree: true } );
	}

	function bootstrap() {
		observeDocument( document );
		scanAllCanvases();
		wp.data.subscribe( function () {
			scanAllCanvases();
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', bootstrap );
	} else {
		bootstrap();
	}
} )( window.wp );
