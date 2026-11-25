( function () {
	'use strict';

	var brandRow = document.querySelector( '.header-brand-row' );
	var navRow = document.querySelector( '.header-nav-row' );
	var navPlaceholder = document.querySelector( '.header-nav-placeholder' );
	var drawer = document.getElementById( 'header-drawer' );
	var openDrawerButtons = document.querySelectorAll( '[data-drawer-open]' );
	var closeDrawerButtons = document.querySelectorAll( '[data-drawer-close]' );
	var searchPanel = document.getElementById( 'header-search-panel' );
	var searchToggleButtons = document.querySelectorAll( '[data-search-toggle]' );
	var searchCloseBtn = document.querySelector( '[data-search-close]' );
	var searchInput = document.getElementById( 'header-search-input' );
	var accordionToggles = document.querySelectorAll( '[data-accordion-toggle]' );
	var lastTrigger = null;
	var ticking = false;

	function updateStickyNav() {
		ticking = false;
		if ( ! brandRow || ! navRow || ! navPlaceholder ) return;

		var threshold = brandRow.offsetHeight;
		var shouldStick = window.scrollY >= threshold;

		navRow.classList.toggle( 'is-stuck', shouldStick );
		navPlaceholder.classList.toggle( 'is-active', shouldStick );
		if ( shouldStick ) {
			navPlaceholder.style.height = navRow.offsetHeight + 'px';
		}
	}

	function onScrollOrResize() {
		if ( ticking ) return;
		ticking = true;
		window.requestAnimationFrame( updateStickyNav );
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

	function toggleSearch( forceOpen ) {
		if ( ! searchPanel ) return;
		var shouldOpen = typeof forceOpen === 'boolean'
			? forceOpen
			: ! searchPanel.classList.contains( 'is-open' );

		searchPanel.classList.toggle( 'is-open', shouldOpen );
		searchPanel.setAttribute( 'aria-hidden', shouldOpen ? 'false' : 'true' );
		searchToggleButtons.forEach( function ( btn ) {
			btn.classList.toggle( 'is-active', shouldOpen );
			btn.setAttribute( 'aria-expanded', shouldOpen ? 'true' : 'false' );
		} );

		if ( shouldOpen && searchInput ) {
			window.setTimeout( function () {
				searchInput.focus();
			}, 120 );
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

	searchToggleButtons.forEach( function ( btn ) {
		btn.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			if ( drawer && drawer.classList.contains( 'is-open' ) ) {
				closeDrawer();
				toggleSearch( true );
			} else {
				toggleSearch();
			}
		} );
	} );

	if ( searchCloseBtn ) {
		searchCloseBtn.addEventListener( 'click', function () {
			toggleSearch( false );
		} );
	}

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
			toggleSearch( false );
		}
	} );

	window.addEventListener( 'scroll', onScrollOrResize, { passive: true } );
	window.addEventListener( 'resize', onScrollOrResize, { passive: true } );
	updateStickyNav();
}() );
