( function () {
	'use strict';

	var wrap = document.querySelector( '.header-headroom-wrap' );
	var siteHeader = document.querySelector( '.site-header' );
	var brandRow = document.querySelector( '.header-brand-row' );
	var spacer = document.querySelector( '.header-headroom-spacer' );
	var drawer = document.getElementById( 'header-drawer' );
	var openDrawerButtons = document.querySelectorAll( '[data-drawer-open]' );
	var closeDrawerButtons = document.querySelectorAll( '[data-drawer-close]' );
	var accordionToggles = document.querySelectorAll( '[data-accordion-toggle]' );
	var lastTrigger = null;
	var lastScrollY = window.scrollY || 0;
	var currentState = 'unfixed';
	var ticking = false;

	function setHeadroomState( state ) {
		if ( ! siteHeader || ! spacer || state === currentState ) return;
		var prevState = currentState;
		var headerHeight = siteHeader.offsetHeight;
		var skipTransition = ( prevState === 'unfixed' || state === 'unfixed' );

		currentState = state;

		if ( state === 'unfixed' ) {
			spacer.style.height = '0px';
		} else {
			spacer.style.height = headerHeight + 'px';
		}

		if ( skipTransition ) {
			siteHeader.classList.add( 'headroom--no-transform-transition' );
		}

		siteHeader.classList.remove( 'headroom--unfixed', 'headroom--pinned', 'headroom--unpinned' );
		siteHeader.classList.add( 'headroom--' + state );

		if ( skipTransition ) {
			void siteHeader.offsetHeight;
			siteHeader.classList.remove( 'headroom--no-transform-transition' );
		}
	}

	function syncAdminBarOffset() {
		if ( ! document.body.classList.contains( 'admin-bar' ) ) {
			document.documentElement.style.removeProperty( '--admin-bar-offset' );
			return;
		}
		var adminBar = document.getElementById( 'wpadminbar' );
		var offset = 0;
		if ( adminBar ) {
			var rect = adminBar.getBoundingClientRect();
			if ( rect.height > 0 && rect.bottom > 0 ) {
				offset = Math.max( 0, Math.round( Math.min( rect.height, rect.bottom ) ) );
			}
		} else {
			offset = window.innerWidth <= 782 ? 46 : 32;
		}
		document.documentElement.style.setProperty( '--admin-bar-offset', offset + 'px' );
	}

	function updateHeadroom() {
		ticking = false;
		syncAdminBarOffset();
		if ( ! siteHeader || ! wrap ) return;

		var stickyAttr = wrap.getAttribute( 'data-sticky-header' );
		if ( stickyAttr !== null && stickyAttr !== '1' ) {
			setHeadroomState( 'unfixed' );
			return;
		}

		var y = Math.max( 0, window.scrollY || 0 );
		var headerHeight = siteHeader.offsetHeight;
		var pinThreshold = ( window.innerWidth >= 834 && brandRow ) ? brandRow.offsetHeight : headerHeight;
		if ( window.innerWidth >= 834 && brandRow ) {
			siteHeader.style.setProperty( '--header-brand-height', brandRow.offsetHeight + 'px' );
		} else {
			siteHeader.style.removeProperty( '--header-brand-height' );
		}

		if ( y <= 0 ) {
			setHeadroomState( 'unfixed' );
		} else if ( y <= pinThreshold && currentState === 'unfixed' ) {
			setHeadroomState( 'unfixed' );
		} else if ( y < lastScrollY ) {
			setHeadroomState( 'pinned' );
		} else if ( y > lastScrollY && y > pinThreshold ) {
			setHeadroomState( 'unpinned' );
		} else if ( y > pinThreshold && currentState === 'unfixed' ) {
			setHeadroomState( 'unpinned' );
		}

		if ( currentState !== 'unfixed' && spacer ) {
			spacer.style.height = headerHeight + 'px';
		}
		lastScrollY = y;
	}

	function onScrollOrResize() {
		if ( ticking ) return;
		ticking = true;
		window.requestAnimationFrame( updateHeadroom );
	}

	function resetAccordions() {
		accordionToggles.forEach( function ( btn ) {
			var row = btn.closest( '.drawer-category-row' );
			if ( row ) row.classList.remove( 'is-expanded' );
			btn.setAttribute( 'aria-expanded', 'false' );
		} );
	}

	function syncQuickLinksRowDividers() {
		if ( ! drawer || ! drawer.classList.contains( 'is-open' ) ) return;
		var container = drawer.querySelector( '.drawer-quick-links' );
		if ( ! container ) return;
		var links = container.querySelectorAll( '.drawer-quick-link' );
		if ( ! links.length ) return;

		container.style.setProperty( '--quick-links-width', container.getBoundingClientRect().width + 'px' );

		var rows = [];
		var currentTop = null;
		links.forEach( function ( link ) {
			link.classList.remove( 'is-row-divider' );
			var top = link.offsetTop;
			if ( currentTop === null || Math.abs( top - currentTop ) > 2 ) {
				rows.push( link );
				currentTop = top;
			}
		} );

		for ( var i = 0; i < rows.length - 1; i++ ) {
			rows[ i ].classList.add( 'is-row-divider' );
		}
	}

	function openDrawer( trigger ) {
		if ( ! drawer ) return;
		syncAdminBarOffset();
		lastTrigger = trigger || null;
		drawer.classList.add( 'is-open' );
		drawer.setAttribute( 'aria-hidden', 'false' );
		document.body.classList.add( 'drawer-open' );
		syncQuickLinksRowDividers();
		openDrawerButtons.forEach( function ( btn ) {
			btn.setAttribute( 'aria-expanded', 'true' );
		} );
		var closeBtn = drawer.querySelector( '[data-drawer-close]' );
		if ( closeBtn ) closeBtn.focus();
	}

	function closeDrawer() {
		if ( ! drawer || ! drawer.classList.contains( 'is-open' ) ) return;
		drawer.classList.remove( 'is-open' );
		drawer.setAttribute( 'aria-hidden', 'true' );
		document.body.classList.remove( 'drawer-open' );
		openDrawerButtons.forEach( function ( btn ) {
			btn.setAttribute( 'aria-expanded', 'false' );
		} );
		resetAccordions();
		if ( lastTrigger && typeof lastTrigger.focus === 'function' ) {
			lastTrigger.focus();
		}
	}

	openDrawerButtons.forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			openDrawer( btn );
		} );
	} );

	closeDrawerButtons.forEach( function ( btn ) {
		btn.addEventListener( 'click', closeDrawer );
	} );

	accordionToggles.forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var row = btn.closest( '.drawer-category-row' );
			if ( ! row ) return;
			var expanded = row.classList.toggle( 'is-expanded' );
			btn.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
		} );
	} );

	document.addEventListener( 'keydown', function ( event ) {
		if ( event.key === 'Escape' ) {
			closeDrawer();
		}
	} );

	window.addEventListener( 'scroll', onScrollOrResize, { passive: true } );
	window.addEventListener( 'resize', function () {
		onScrollOrResize();
		if ( drawer && drawer.classList.contains( 'is-open' ) ) {
			window.requestAnimationFrame( syncQuickLinksRowDividers );
		}
	}, { passive: true } );
	updateHeadroom();
}() );
