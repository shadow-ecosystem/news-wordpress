( function () {
	'use strict';

	function normalizeHex( raw ) {
		var trimmed = ( raw || '' ).trim();
		if ( /^#[0-9a-fA-F]{6}$/.test( trimmed ) ) {
			return trimmed.toLowerCase();
		}
		if ( /^#[0-9a-fA-F]{3}$/.test( trimmed ) ) {
			return '#' + (
				trimmed[ 1 ] + trimmed[ 1 ] +
				trimmed[ 2 ] + trimmed[ 2 ] +
				trimmed[ 3 ] + trimmed[ 3 ]
			).toLowerCase();
		}
		return '';
	}

	document.addEventListener( 'input', function ( event ) {
		var target = event.target;
		if ( ! target ) return;

		var row = target.closest( '[data-menu-color-row]' );
		if ( ! row ) return;

		if ( target.hasAttribute( 'data-color-picker' ) ) {
			var hexInput = row.querySelector( '[data-color-hex]' );
			if ( hexInput ) hexInput.value = target.value;
		} else if ( target.hasAttribute( 'data-color-hex' ) ) {
			var picker = row.querySelector( '[data-color-picker]' );
			var normalized = normalizeHex( target.value );
			if ( picker && normalized ) {
				picker.value = normalized;
			}
		}
	} );

	function setCustomIconError( box, message ) {
		var errEl = box && box.querySelector( '[data-action-custom-icon-error]' );
		if ( ! errEl ) return;
		errEl.textContent = message || '';
		errEl.style.display = message ? '' : 'none';
	}

	function syncCustomIconButtons( box, hasIcon ) {
		var pickBtn  = box.querySelector( '[data-action-custom-icon-pick]' );
		var clearBtn = box.querySelector( '[data-action-custom-icon-clear]' );
		if ( pickBtn ) {
			pickBtn.textContent = hasIcon
				? ( pickBtn.getAttribute( 'data-label-set' ) || 'Change SVG' )
				: ( pickBtn.getAttribute( 'data-label-empty' ) || 'Upload SVG' );
		}
		if ( clearBtn ) {
			clearBtn.style.display = hasIcon ? '' : 'none';
		}
	}

	function isSvgMediaItem( data ) {
		if ( ! data ) return false;
		var mime    = ( data.mime || '' ).toLowerCase();
		var subtype = ( data.subtype || '' ).toLowerCase();
		var url     = ( data.url || data.filename || '' ).toLowerCase();
		return mime === 'image/svg+xml' || subtype === 'svg' || /\.svg(\?.*)?$/.test( url );
	}

	document.addEventListener( 'click', function ( event ) {
		var target = event.target;
		if ( ! target ) return;

		var colorRow = target.closest( '[data-menu-color-row]' );
		if ( colorRow ) {
			if ( target.hasAttribute( 'data-color-preset' ) ) {
				var preset = normalizeHex( target.getAttribute( 'data-color-preset' ) );
				var hex = colorRow.querySelector( '[data-color-hex]' );
				var picker = colorRow.querySelector( '[data-color-picker]' );
				if ( hex ) hex.value = preset;
				if ( picker && preset ) picker.value = preset;
				return;
			}
			if ( target.hasAttribute( 'data-color-clear' ) ) {
				var hexEl = colorRow.querySelector( '[data-color-hex]' );
				var pickerEl = colorRow.querySelector( '[data-color-picker]' );
				var emptyVal = ( pickerEl && pickerEl.getAttribute( 'data-color-empty' ) ) || '#ffffff';
				if ( hexEl ) hexEl.value = '';
				if ( pickerEl ) pickerEl.value = emptyVal;
				return;
			}
		}

		var box = target.closest( '.theme-action-fields' );
		if ( ! box ) return;

		if ( target.hasAttribute( 'data-action-custom-icon-clear' ) ) {
			var idInput = box.querySelector( '[data-action-custom-icon-id]' );
			var preview = box.querySelector( '[data-action-custom-icon-preview]' );
			if ( idInput ) {
				idInput.value = '';
				idInput.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
			if ( preview ) preview.innerHTML = '';
			setCustomIconError( box, '' );
			syncCustomIconButtons( box, false );
		} else if ( target.hasAttribute( 'data-action-custom-icon-pick' ) ) {
			if ( typeof wp === 'undefined' || ! wp.media ) return;
			event.preventDefault();
			var frame = wp.media( {
				title: 'Upload or Select SVG Icon',
				button: { text: 'Use SVG Icon' },
				multiple: false,
				library: { type: 'image/svg+xml' }
			} );
			frame.on( 'select', function () {
				var selection = frame.state().get( 'selection' ).first();
				if ( ! selection ) return;
				var data = selection.toJSON();
				if ( ! isSvgMediaItem( data ) ) {
					setCustomIconError( box, 'Please upload or select a valid .svg file.' );
					return;
				}
				var idField    = box.querySelector( '[data-action-custom-icon-id]' );
				var previewBox = box.querySelector( '[data-action-custom-icon-preview]' );
				if ( idField ) {
					idField.value = data.id || '';
					idField.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				}
				if ( previewBox && data.url ) {
					var img = document.createElement( 'img' );
					img.src = data.url;
					img.alt = '';
					img.style.maxWidth = '22px';
					img.style.maxHeight = '22px';
					img.style.display = 'block';
					previewBox.innerHTML = '';
					previewBox.appendChild( img );
				}
				setCustomIconError( box, '' );
				syncCustomIconButtons( box, true );
			} );
			frame.open();
		}
	} );
}() );
