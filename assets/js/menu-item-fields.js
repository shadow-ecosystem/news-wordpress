( function () {
	'use strict';

	document.addEventListener( 'input', function ( event ) {
		var target = event.target;
		if ( ! target ) return;

		if ( target.hasAttribute( 'data-action-color-picker' ) ) {
			var box = target.closest( '.theme-action-fields' );
			var hexInput = box && box.querySelector( '[data-action-color-hex]' );
			if ( hexInput ) hexInput.value = target.value;
		} else if ( target.hasAttribute( 'data-action-color-hex' ) ) {
			var wrap = target.closest( '.theme-action-fields' );
			var picker = wrap && wrap.querySelector( '[data-action-color-picker]' );
			var raw = target.value.trim();
			if ( picker && /^#[0-9a-fA-F]{6}$/.test( raw ) ) {
				picker.value = raw.toLowerCase();
			} else if ( picker && /^#[0-9a-fA-F]{3}$/.test( raw ) ) {
				picker.value = '#' + ( raw[ 1 ] + raw[ 1 ] + raw[ 2 ] + raw[ 2 ] + raw[ 3 ] + raw[ 3 ] ).toLowerCase();
			}
		}
	} );

	document.addEventListener( 'change', function ( event ) {
		var select = event.target;
		if ( ! select || ! select.hasAttribute( 'data-action-icon-select' ) ) return;

		var box = select.closest( '.theme-action-fields' );
		var customWrap = box && box.querySelector( '[data-action-custom-icon-wrap]' );
		if ( customWrap ) {
			customWrap.style.display = ( select.value === 'custom' ) ? '' : 'none';
		}
	} );

	document.addEventListener( 'click', function ( event ) {
		var target = event.target;
		if ( ! target ) return;

		var box = target.closest( '.theme-action-fields' );
		if ( ! box ) return;

		if ( target.hasAttribute( 'data-action-color-preset' ) ) {
			var color = target.getAttribute( 'data-action-color-preset' );
			var hex = box.querySelector( '[data-action-color-hex]' );
			var picker = box.querySelector( '[data-action-color-picker]' );
			if ( hex ) hex.value = color;
			if ( picker ) picker.value = color;
		} else if ( target.hasAttribute( 'data-action-color-clear' ) ) {
			var hexEl = box.querySelector( '[data-action-color-hex]' );
			var pickerEl = box.querySelector( '[data-action-color-picker]' );
			if ( hexEl ) hexEl.value = '';
			if ( pickerEl ) pickerEl.value = '#ffffff';
		} else if ( target.hasAttribute( 'data-action-custom-icon-clear' ) ) {
			var idInput = box.querySelector( '[data-action-custom-icon-id]' );
			var preview = box.querySelector( '[data-action-custom-icon-preview]' );
			if ( idInput ) idInput.value = '';
			if ( preview ) preview.innerHTML = '';
		} else if ( target.hasAttribute( 'data-action-custom-icon-pick' ) ) {
			if ( typeof wp === 'undefined' || ! wp.media ) return;
			event.preventDefault();
			var frame = wp.media( {
				title: 'Select Header Action Icon',
				button: { text: 'Use Icon' },
				multiple: false,
				library: { type: 'image' }
			} );
			frame.on( 'select', function () {
				var selection = frame.state().get( 'selection' ).first();
				if ( ! selection ) return;
				var data = selection.toJSON();
				var idField = box.querySelector( '[data-action-custom-icon-id]' );
				var previewBox = box.querySelector( '[data-action-custom-icon-preview]' );
				if ( idField ) idField.value = data.id || '';
				if ( previewBox && data.url ) {
					var img = document.createElement( 'img' );
					img.src = data.url;
					img.alt = '';
					img.style.maxWidth = '22px';
					img.style.maxHeight = '22px';
					previewBox.innerHTML = '';
					previewBox.appendChild( img );
				}
			} );
			frame.open();
		}
	} );
}() );
