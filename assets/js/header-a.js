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
		var skipTransition = ( prevState === 'unfixed' );

		currentState = state;

		if ( state === 'unfixed' ) {
			spacer.style.height = '0px';
		} else {
			spacer.style.height = headerHeight + 'px';
		}

		if ( skipTransition ) {
			siteHeader.classList.add( 'headroom--no-transition' );
		}

		siteHeader.classList.remove( 'headroom--unfixed', 'headroom--pinned', 'headroom--unpinned' );
		siteHeader.classList.add( 'headroom--' + state );

		if ( skipTransition ) {
			void siteHeader.offsetHeight;
			siteHeader.classList.remove( 'headroom--no-transition' );
		}
	}

	function updateHeadroom() {
		ticking = false;
		if ( ! siteHeader || ! wrap ) return;

		var y = Math.max( 0, window.scrollY || 0 );
		var headerHeight = siteHeader.offsetHeight;
		var pinThreshold = ( window.innerWidth >= 834 && brandRow ) ? brandRow.offsetHeight : headerHeight;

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

	function openDrawer( trigger ) {
		if ( ! drawer ) return;
		lastTrigger = trigger || null;
		drawer.classList.add( 'is-open' );
		drawer.setAttribute( 'aria-hidden', 'false' );
		document.body.classList.add( 'drawer-open' );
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
	window.addEventListener( 'resize', onScrollOrResize, { passive: true } );
	updateHeadroom();
}() );
