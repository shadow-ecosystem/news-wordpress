( function ( wp ) {
	'use strict';

	var config = window.themePageTitleToggleConfig || {};
	var META_KEY = config.metaKey || 'theme_hide_page_title';
	var TARGET_POST_TYPE = config.postType || 'page';
	var HIDE_LABEL = config.hideLabel || 'Hide page title';
	var SHOW_LABEL = config.showLabel || 'Show page title';

	var mountedButtons = [];

	var EYE_OPEN_SVG =
		'<svg class="theme-page-title-toggle-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
		'<path d="M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5-9.5-6.5-9.5-6.5Z"/>' +
		'<circle cx="12" cy="12" r="2.75"/>' +
		'</svg>';

	var EYE_OFF_SVG =
		'<svg class="theme-page-title-toggle-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
		'<path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6 0 9.5 7 9.5 7a16.86 16.86 0 0 1-3.17 4.19"/>' +
		'<path d="M14.12 14.12A3 3 0 0 1 9.88 9.88"/>' +
		'<path d="M6.61 6.61A16.52 16.52 0 0 0 2.5 12s3.5 7 9.5 7a10.2 10.2 0 0 0 5.39-1.61"/>' +
		'<line x1="2.5" y1="2.5" x2="21.5" y2="21.5"/>' +
		'</svg>';

	function getEditorStore() {
		return wp && wp.data ? wp.data.select( 'core/editor' ) : null;
	}

	function getPostType() {
		var editor = getEditorStore();
		return editor && typeof editor.getCurrentPostType === 'function' ? editor.getCurrentPostType() : '';
	}

	function getIsTitleHidden() {
		var editor = getEditorStore();
		if ( ! editor || typeof editor.getEditedPostAttribute !== 'function' ) {
			return false;
		}
		var meta = editor.getEditedPostAttribute( 'meta' );
		return Boolean( meta && 'object' === typeof meta && meta[ META_KEY ] );
	}

	function setIsTitleHidden( nextHidden ) {
		var editor = getEditorStore();
		var dispatch = wp && wp.data ? wp.data.dispatch( 'core/editor' ) : null;
		if ( ! editor || ! dispatch || typeof dispatch.editPost !== 'function' ) {
			return;
		}
		var currentMeta = editor.getEditedPostAttribute( 'meta' );
		var nextMeta = Object.assign( {}, currentMeta && 'object' === typeof currentMeta ? currentMeta : {} );
		nextMeta[ META_KEY ] = Boolean( nextHidden );
		dispatch.editPost( { meta: nextMeta } );
	}

	function ensureInlineStylesheetFallback( doc ) {
		if ( ! doc || ! doc.head || doc.getElementById( 'theme-page-title-toggle-inline-css' ) ) {
			return;
		}
		if ( doc.querySelector( 'link[href*="page-title-toggle.css"]' ) ) {
			return;
		}
		var style = doc.createElement( 'style' );
		style.id = 'theme-page-title-toggle-inline-css';
		style.textContent =
			'.editor-visual-editor__post-title-wrapper.has-theme-title-toggle,.edit-post-visual-editor__post-title-wrapper.has-theme-title-toggle{position:relative}' +
			'.editor-visual-editor__post-title-wrapper.has-theme-title-toggle .wp-block-post-title,.edit-post-visual-editor__post-title-wrapper.has-theme-title-toggle .wp-block-post-title{padding-right:44px;transition:opacity 0.15s ease}' +
			'.editor-visual-editor__post-title-wrapper.has-theme-title-toggle .wp-block-post-title.is-theme-title-hidden,.edit-post-visual-editor__post-title-wrapper.has-theme-title-toggle .wp-block-post-title.is-theme-title-hidden{opacity:0.45}' +
			'.theme-page-title-toggle-btn{position:absolute;top:0;right:0;z-index:20;display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;margin:0;padding:0;border:1px solid rgba(0,0,0,0.14);border-radius:4px;background-color:rgba(255,255,255,0.92);color:#50575e;cursor:pointer;box-sizing:border-box;transition:background-color 0.15s ease,border-color 0.15s ease,color 0.15s ease}' +
			'.theme-page-title-toggle-btn:hover,.theme-page-title-toggle-btn:focus-visible{background-color:#f0f0f1;border-color:rgba(0,0,0,0.35);color:#1d2327;outline:none}' +
			'.theme-page-title-toggle-btn:focus-visible{box-shadow:0 0 0 2px #2271b1}' +
			'.theme-page-title-toggle-btn.is-hidden-state{background-color:#fdf2f2;border-color:rgba(214,54,56,0.4);color:#d63638}' +
			'.theme-page-title-toggle-btn.is-hidden-state:hover,.theme-page-title-toggle-btn.is-hidden-state:focus-visible{background-color:#fbe5e5;border-color:#d63638;color:#b32d2e}' +
			'.theme-page-title-toggle-svg{display:block;width:18px;height:18px;pointer-events:none}';
		doc.head.appendChild( style );
	}

	function applyButtonState( btn, titleBlock, isHidden ) {
		var hiddenFlag = Boolean( isHidden );
		var stateKey = hiddenFlag ? '1' : '0';

		if ( btn.dataset.themeHiddenState !== stateKey || ! btn.firstElementChild ) {
			var label = hiddenFlag ? SHOW_LABEL : HIDE_LABEL;
			btn.dataset.themeHiddenState = stateKey;
			btn.classList.toggle( 'is-hidden-state', hiddenFlag );
			btn.setAttribute( 'aria-pressed', hiddenFlag ? 'true' : 'false' );
			btn.setAttribute( 'aria-label', label );
			btn.setAttribute( 'title', label );
			btn.innerHTML = hiddenFlag ? EYE_OFF_SVG : EYE_OPEN_SVG;
		}

		if ( titleBlock && titleBlock.classList.contains( 'is-theme-title-hidden' ) !== hiddenFlag ) {
			titleBlock.classList.toggle( 'is-theme-title-hidden', hiddenFlag );
		}
	}

	function positionOverlayButton( doc, btn, titleBlock, titleWrapper ) {
		if ( ! doc || ! btn || ! titleBlock || ! titleWrapper ) {
			return;
		}
		var wrapperRect = titleWrapper.getBoundingClientRect();
		var titleRect = titleBlock.getBoundingClientRect();
		if ( wrapperRect.width <= 0 || titleRect.height <= 0 ) {
			return;
		}

		var btnHeight = btn.offsetHeight || 32;
		var rightCss = ( Math.max( 0, Math.round( wrapperRect.right - titleRect.right ) ) + 6 ) + 'px';
		var topCss = Math.max( 0, Math.round( ( titleRect.top - wrapperRect.top ) + ( titleRect.height - btnHeight ) / 2 ) ) + 'px';

		if ( btn.style.right !== rightCss ) {
			btn.style.right = rightCss;
		}
		if ( btn.style.top !== topCss ) {
			btn.style.top = topCss;
		}
	}

	function bindResizeSync( doc, btn, titleBlock, titleWrapper ) {
		if ( ! doc || btn.dataset.themeTitleResizeBound ) {
			return;
		}
		btn.dataset.themeTitleResizeBound = '1';

		var sync = function () {
			if ( ! btn.isConnected || ! titleBlock.isConnected ) {
				return;
			}
			positionOverlayButton( doc, btn, titleBlock, titleWrapper );
		};

		var view = doc.defaultView;
		if ( view && 'ResizeObserver' in view ) {
			var ro = new view.ResizeObserver( sync );
			ro.observe( titleBlock );
			ro.observe( titleWrapper );
		}
		if ( view ) {
			view.addEventListener( 'resize', sync );
		}
	}

	function mountInDocument( doc ) {
		if ( ! doc || getPostType() !== TARGET_POST_TYPE ) {
			return;
		}

		var titleWrapper = doc.querySelector( '.editor-visual-editor__post-title-wrapper, .edit-post-visual-editor__post-title-wrapper' );
		var titleBlock = titleWrapper ? titleWrapper.querySelector( '.wp-block-post-title' ) : null;
		if ( ! titleWrapper || ! titleBlock ) {
			return;
		}

		ensureInlineStylesheetFallback( doc );
		titleWrapper.classList.add( 'has-theme-title-toggle' );

		var existingBtn = titleWrapper.querySelector( '.theme-page-title-toggle-btn' );
		if ( existingBtn ) {
			existingBtn._themeTitleBlock = titleBlock;
			existingBtn._themeTitleWrapper = titleWrapper;
			applyButtonState( existingBtn, titleBlock, getIsTitleHidden() );
			positionOverlayButton( doc, existingBtn, titleBlock, titleWrapper );
			bindResizeSync( doc, existingBtn, titleBlock, titleWrapper );
			return;
		}

		var btn = doc.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'theme-page-title-toggle-btn';
		btn._themeTitleBlock = titleBlock;
		btn._themeTitleWrapper = titleWrapper;

		applyButtonState( btn, titleBlock, getIsTitleHidden() );
		titleWrapper.appendChild( btn );
		positionOverlayButton( doc, btn, titleBlock, titleWrapper );
		bindResizeSync( doc, btn, titleBlock, titleWrapper );

		btn.addEventListener( 'mousedown', function ( evt ) {
			evt.preventDefault();
			evt.stopPropagation();
		} );

		btn.addEventListener( 'click', function ( evt ) {
			evt.preventDefault();
			evt.stopPropagation();
			var nextHidden = ! getIsTitleHidden();
			setIsTitleHidden( nextHidden );
			applyButtonState( btn, titleBlock, nextHidden );
			positionOverlayButton( doc, btn, titleBlock, titleWrapper );
		} );

		mountedButtons.push( btn );
	}

	function syncButtonsFromStore() {
		var isHidden = getIsTitleHidden();
		mountedButtons.forEach( function ( btn ) {
			if ( btn && btn.isConnected ) {
				applyButtonState( btn, btn._themeTitleBlock || null, isHidden );
				positionOverlayButton( btn.ownerDocument || document, btn, btn._themeTitleBlock, btn._themeTitleWrapper );
			}
		} );
	}

	function scanAllCanvases() {
		mountedButtons = mountedButtons.filter( function ( btn ) {
			return btn && btn.isConnected;
		} );

		mountInDocument( document );

		var iframe = document.querySelector( 'iframe[name="editor-canvas"]' );
		if ( iframe ) {
			if ( ! iframe.dataset.themePageTitleBound ) {
				iframe.dataset.themePageTitleBound = '1';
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

		syncButtonsFromStore();
	}

	function observeDocument( targetDoc ) {
		if ( ! targetDoc || ! targetDoc.body || targetDoc.body.dataset.themePageTitleObserved ) {
			return;
		}
		targetDoc.body.dataset.themePageTitleObserved = '1';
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

	function initClassicTitleToggle() {
		var titleWrap = document.getElementById( 'titlewrap' );
		var titleInput = document.getElementById( 'title' );
		var hiddenInput = document.getElementById( 'theme-hide-page-title-input' );
		var classicBtn = document.getElementById( 'theme-classic-title-toggle' );
		if ( ! titleWrap || ! titleInput || ! hiddenInput || ! classicBtn ) {
			return;
		}

		titleWrap.classList.add( 'has-theme-title-toggle' );
		titleWrap.appendChild( classicBtn );

		var syncClassic = function ( isHidden ) {
			hiddenInput.value = isHidden ? '1' : '0';
			applyButtonState( classicBtn, titleInput, isHidden );
		};

		syncClassic( '1' === hiddenInput.value );

		classicBtn.addEventListener( 'click', function ( evt ) {
			evt.preventDefault();
			syncClassic( '1' !== hiddenInput.value );
		} );
	}

	function bootstrap() {
		initClassicTitleToggle();
		if ( wp && wp.data && typeof wp.data.subscribe === 'function' ) {
			observeDocument( document );
			scanAllCanvases();
			wp.data.subscribe( function () {
				scanAllCanvases();
			} );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', bootstrap );
	} else {
		bootstrap();
	}
} )( window.wp );
