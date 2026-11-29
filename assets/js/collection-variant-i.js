( function () {
	'use strict';

	function activateTabButton( root, targetBtn ) {
		if ( ! root || ! targetBtn ) {
			return;
		}

		var targetPanelId = targetBtn.getAttribute( 'aria-controls' );
		var buttons = root.querySelectorAll( '.vi-tab-btn' );
		var panels = root.querySelectorAll( '.vi-tab-panel' );

		for ( var i = 0; i < buttons.length; i++ ) {
			var btn = buttons[ i ];
			var isMatch = btn === targetBtn;
			btn.classList.toggle( 'is-active', isMatch );
			btn.setAttribute( 'aria-selected', isMatch ? 'true' : 'false' );
			btn.setAttribute( 'tabindex', isMatch ? '0' : '-1' );
		}

		for ( var j = 0; j < panels.length; j++ ) {
			var panel = panels[ j ];
			var showPanel = targetPanelId ? panel.id === targetPanelId : false;
			panel.classList.toggle( 'is-active', showPanel );
			if ( showPanel ) {
				panel.removeAttribute( 'hidden' );
			} else {
				panel.setAttribute( 'hidden', '' );
			}
		}
	}

	document.addEventListener( 'click', function ( event ) {
		var target = event.target;
		if ( ! target || typeof target.closest !== 'function' ) {
			return;
		}

		var tabBtn = target.closest( '.vi-tab-btn' );
		if ( ! tabBtn ) {
			return;
		}

		var root = tabBtn.closest( '[data-vi-tabs]' );
		if ( ! root ) {
			return;
		}

		event.preventDefault();
		activateTabButton( root, tabBtn );
	} );

	document.addEventListener( 'keydown', function ( event ) {
		var target = event.target;
		if ( ! target || typeof target.closest !== 'function' ) {
			return;
		}

		var tabBtn = target.closest( '.vi-tab-btn' );
		if ( ! tabBtn ) {
			return;
		}

		var root = tabBtn.closest( '[data-vi-tabs]' );
		if ( ! root ) {
			return;
		}

		var buttons = Array.prototype.slice.call( root.querySelectorAll( '.vi-tab-btn' ) );
		var currentIndex = buttons.indexOf( tabBtn );
		if ( currentIndex === -1 || buttons.length < 2 ) {
			return;
		}

		var nextIndex = -1;
		if ( event.key === 'ArrowRight' ) {
			nextIndex = ( currentIndex + 1 ) % buttons.length;
		} else if ( event.key === 'ArrowLeft' ) {
			nextIndex = ( currentIndex - 1 + buttons.length ) % buttons.length;
		} else if ( event.key === 'Home' ) {
			nextIndex = 0;
		} else if ( event.key === 'End' ) {
			nextIndex = buttons.length - 1;
		}

		if ( nextIndex !== -1 ) {
			event.preventDefault();
			activateTabButton( root, buttons[ nextIndex ] );
			buttons[ nextIndex ].focus();
		}
	} );
}() );
