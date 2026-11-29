( function () {
	'use strict';

	var FONT_STORAGE_KEY = 'theme_story_font_step';
	var BOOKMARK_STORAGE_KEY = 'theme_story_bookmarks';
	var BASE_SCALE = 1;
	var STEP_DELTA = 0.1;
	var MIN_STEP = -2;
	var MAX_STEP = 4;

	function readStoredBookmarks() {
		try {
			var raw = window.localStorage.getItem( BOOKMARK_STORAGE_KEY );
			var parsed = raw ? JSON.parse( raw ) : [];
			return Array.isArray( parsed ) ? parsed.map( String ) : [];
		} catch ( e ) {
			return [];
		}
	}

	function writeStoredBookmarks( list ) {
		try {
			window.localStorage.setItem( BOOKMARK_STORAGE_KEY, JSON.stringify( list ) );
		} catch ( e ) {}
	}

	function readFontStep() {
		try {
			var raw = parseInt( window.localStorage.getItem( FONT_STORAGE_KEY ) || '0', 10 );
			if ( isNaN( raw ) ) {
				return 0;
			}
			return Math.max( MIN_STEP, Math.min( MAX_STEP, raw ) );
		} catch ( e ) {
			return 0;
		}
	}

	function applyFontStep( root, step ) {
		var clamped = Math.max( MIN_STEP, Math.min( MAX_STEP, step ) );
		var scale = ( BASE_SCALE + clamped * STEP_DELTA ).toFixed( 2 );
		root.style.setProperty( '--sp-body-scale', scale );
		try {
			window.localStorage.setItem( FONT_STORAGE_KEY, String( clamped ) );
		} catch ( e ) {}
		return clamped;
	}

	function initStoryPage() {
		var root = document.querySelector( '[data-story-root]' );
		if ( ! root ) {
			return;
		}

		// 1. Publish / Update timestamp toggle
		var timeBtn = root.querySelector( '[data-story-time-toggle]' );
		if ( timeBtn ) {
			var timeEl = timeBtn.querySelector( '.story-timestamp-text' );
			timeBtn.addEventListener( 'click', function () {
				if ( ! timeEl ) {
					return;
				}
				var isUpdated = timeBtn.getAttribute( 'data-state' ) === 'updated';
				var nextLabel = isUpdated
					? timeBtn.getAttribute( 'data-published-label' )
					: timeBtn.getAttribute( 'data-updated-label' );
				if ( nextLabel ) {
					timeEl.textContent = nextLabel;
					timeBtn.setAttribute( 'data-state', isUpdated ? 'published' : 'updated' );
				}
			} );
		}

		// 2. Font size controls
		var fontStep = applyFontStep( root, readFontStep() );
		var fontIncBtn = root.querySelector( '[data-story-font-inc]' );
		var fontDecBtn = root.querySelector( '[data-story-font-dec]' );

		if ( fontIncBtn ) {
			fontIncBtn.addEventListener( 'click', function () {
				fontStep = applyFontStep( root, fontStep + 1 );
			} );
		}

		if ( fontDecBtn ) {
			fontDecBtn.addEventListener( 'click', function () {
				fontStep = applyFontStep( root, fontStep - 1 );
			} );
		}

		// 3. Print button
		var printBtn = root.querySelector( '[data-story-print]' );
		if ( printBtn ) {
			printBtn.addEventListener( 'click', function () {
				window.print();
			} );
		}

		// 4. Bookmark persistence toggle
		var bookmarkBtn = root.querySelector( '[data-story-bookmark]' );
		if ( bookmarkBtn ) {
			var postId = String( bookmarkBtn.getAttribute( 'data-post-id' ) || '' );
			var syncBookmarkState = function ( active ) {
				bookmarkBtn.classList.toggle( 'is-bookmarked', active );
				bookmarkBtn.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
			};

			if ( postId ) {
				var savedList = readStoredBookmarks();
				syncBookmarkState( savedList.indexOf( postId ) !== -1 );

				bookmarkBtn.addEventListener( 'click', function () {
					var current = readStoredBookmarks();
					var idx = current.indexOf( postId );
					var nextActive = idx === -1;
					if ( nextActive ) {
						current.push( postId );
					} else {
						current.splice( idx, 1 );
					}
					writeStoredBookmarks( current );
					syncBookmarkState( nextActive );
				} );
			}
		}

		// 5. Share More popover + Copy Link
		var shareToggle = root.querySelector( '[data-story-share-toggle]' );
		var sharePopover = root.querySelector( '[data-story-share-popover]' );
		var shareClose = root.querySelector( '[data-story-share-close]' );
		var copyBtn = root.querySelector( '[data-story-copy-link]' );

		function setSharePopoverOpen( isOpen ) {
			if ( ! sharePopover || ! shareToggle ) {
				return;
			}
			sharePopover.hidden = ! isOpen;
			shareToggle.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
		}

		if ( shareToggle && sharePopover ) {
			shareToggle.addEventListener( 'click', function ( event ) {
				event.stopPropagation();
				setSharePopoverOpen( sharePopover.hidden );
			} );

			if ( shareClose ) {
				shareClose.addEventListener( 'click', function () {
					setSharePopoverOpen( false );
				} );
			}

			document.addEventListener( 'click', function ( event ) {
				if ( sharePopover.hidden ) {
					return;
				}
				if ( ! sharePopover.contains( event.target ) && event.target !== shareToggle && ! shareToggle.contains( event.target ) ) {
					setSharePopoverOpen( false );
				}
			} );

			document.addEventListener( 'keydown', function ( event ) {
				if ( event.key === 'Escape' && ! sharePopover.hidden ) {
					setSharePopoverOpen( false );
					shareToggle.focus();
				}
			} );
		}

		if ( copyBtn ) {
			var copyLabel = copyBtn.querySelector( '[data-story-copy-label]' );
			var defaultCopyText = copyLabel ? copyLabel.textContent : 'খবরের লিংক কপি করুন';
			var resetTimer = null;

			copyBtn.addEventListener( 'click', function () {
				var targetUrl = copyBtn.getAttribute( 'data-copy-url' ) || window.location.href;
				var showCopiedFeedback = function () {
					if ( ! copyLabel ) {
						return;
					}
					copyLabel.textContent = 'লিংক কপি হয়েছে';
					if ( resetTimer ) {
						window.clearTimeout( resetTimer );
					}
					resetTimer = window.setTimeout( function () {
						copyLabel.textContent = defaultCopyText;
					}, 2000 );
				};

				var fallbackCopyText = function () {
					var tempInput = document.createElement( 'input' );
					tempInput.value = targetUrl;
					document.body.appendChild( tempInput );
					tempInput.select();
					var copied = false;
					try {
						copied = document.execCommand( 'copy' );
					} catch ( e ) {}
					document.body.removeChild( tempInput );
					if ( copied ) {
						showCopiedFeedback();
					}
				};

				if ( navigator.clipboard && typeof navigator.clipboard.writeText === 'function' ) {
					navigator.clipboard.writeText( targetUrl ).then( showCopiedFeedback ).catch( fallbackCopyText );
				} else {
					fallbackCopyText();
				}
			} );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initStoryPage );
	} else {
		initStoryPage();
	}
}() );
