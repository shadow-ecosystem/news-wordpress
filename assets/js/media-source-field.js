( function ( wp ) {
	'use strict';

	var config = window.themeMediaSourceConfig || {};
	var FIELD_LABEL = config.label || 'Source';

	function isImageModel( model ) {
		if ( ! model || typeof model.get !== 'function' ) {
			return false;
		}
		var type = model.get( 'type' );
		var mime = model.get( 'mime' );
		return 'image' === type || ( 'string' === typeof mime && 0 === mime.indexOf( 'image/' ) );
	}

	function getScopeRoot( container ) {
		if ( ! container ) {
			return null;
		}
		if ( container.closest ) {
			var sidebar = container.closest( '.media-sidebar' );
			if ( sidebar ) {
				return sidebar;
			}
			var details = container.closest( '.attachment-details' );
			if ( details ) {
				return details;
			}
		}
		return container;
	}

	function findCompatInput( container ) {
		var scope = getScopeRoot( container );
		if ( ! scope ) {
			return null;
		}
		return scope.querySelector( '.compat-field-theme_media_source input[type="text"], .compat-field-theme_media_source input:not([type="hidden"])' );
	}

	function resolveSourceValue( container, model ) {
		var compatInput = findCompatInput( container );
		if ( compatInput ) {
			return compatInput.value || '';
		}
		if ( model && typeof model.get === 'function' ) {
			var fromModel = model.get( 'themeMediaSource' );
			if ( 'string' === typeof fromModel ) {
				return fromModel;
			}
		}
		return '';
	}

	function triggerCompatSave( container, model, nextValue ) {
		if ( model && typeof model.set === 'function' ) {
			model.set( 'themeMediaSource', nextValue );
		}

		var compatInput = findCompatInput( container );
		if ( compatInput ) {
			compatInput.value = nextValue;
			compatInput.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			return;
		}

		var attachmentId = model && typeof model.get === 'function' ? Number( model.get( 'id' ) || 0 ) : 0;
		var nonces = model && typeof model.get === 'function' ? model.get( 'nonces' ) : null;
		if ( attachmentId > 0 && nonces && nonces.update && wp && wp.media && typeof wp.media.post === 'function' ) {
			var payload = {
				id: attachmentId,
				nonce: nonces.update,
			};
			payload[ 'attachments[' + attachmentId + '][theme_media_source]' ] = nextValue;
			wp.media.post( 'save-attachment-compat', payload );
		}
	}

	function mountSourceAfterCaption( container, model ) {
		if ( ! container ) {
			return;
		}

		var scope = getScopeRoot( container );
		if ( ! isImageModel( model ) ) {
			if ( scope && scope.classList ) {
				scope.classList.remove( 'theme-media-source-enhanced' );
			}
			var staleSetting = container.querySelector( '.theme-media-source-setting' );
			if ( staleSetting && staleSetting.parentNode ) {
				staleSetting.parentNode.removeChild( staleSetting );
			}
			return;
		}

		var captionSetting = container.querySelector( '[data-setting="caption"]' );
		if ( ! captionSetting || ! captionSetting.parentNode ) {
			if ( scope && scope.classList ) {
				scope.classList.remove( 'theme-media-source-enhanced' );
			}
			return;
		}

		if ( scope && scope.classList ) {
			scope.classList.add( 'theme-media-source-enhanced' );
		}

		var existingSetting = container.querySelector( '.theme-media-source-setting' );
		var attachmentId = model && typeof model.get === 'function' ? String( model.get( 'id' ) || '0' ) : '0';
		var resolvedValue = resolveSourceValue( container, model );

		if ( existingSetting ) {
			var existingInput = existingSetting.querySelector( 'input' );
			if ( existingInput ) {
				if ( existingSetting.dataset.attachmentId !== attachmentId ) {
					existingSetting.dataset.attachmentId = attachmentId;
					existingInput.value = resolvedValue;
				} else if ( document.activeElement !== existingInput && resolvedValue !== existingInput.value ) {
					existingInput.value = resolvedValue;
				}
			}
			return;
		}

		var inputId = 'theme-attachment-source-' + attachmentId;
		var settingEl = document.createElement( 'span' );
		settingEl.className = 'setting theme-media-source-setting';
		settingEl.dataset.attachmentId = attachmentId;

		var labelEl = document.createElement( 'label' );
		labelEl.className = 'name';
		labelEl.setAttribute( 'for', inputId );
		labelEl.textContent = FIELD_LABEL;

		var inputEl = document.createElement( 'input' );
		inputEl.type = 'text';
		inputEl.id = inputId;
		inputEl.value = resolvedValue;

		inputEl.addEventListener( 'input', function () {
			if ( model && typeof model.set === 'function' ) {
				model.set( 'themeMediaSource', inputEl.value );
			}
			var compatInput = findCompatInput( container );
			if ( compatInput ) {
				compatInput.value = inputEl.value;
			}
		} );

		inputEl.addEventListener( 'change', function () {
			triggerCompatSave( container, model, inputEl.value );
		} );

		settingEl.appendChild( labelEl );
		settingEl.appendChild( inputEl );
		captionSetting.parentNode.insertBefore( settingEl, captionSetting.nextSibling );
	}

	function patchMediaAttachmentViews() {
		if ( ! wp || ! wp.media || ! wp.media.view || ! wp.media.view.Attachment ) {
			return false;
		}

		var Details = wp.media.view.Attachment.Details;
		if ( Details && Details.prototype && ! Object.prototype.hasOwnProperty.call( Details.prototype, '__themeSourcePatched' ) ) {
			var origRender = Details.prototype.render;
			Details.prototype.render = function () {
				var res = origRender.apply( this, arguments );
				mountSourceAfterCaption( this.el, this.model );
				return res;
			};
			Details.prototype.__themeSourcePatched = true;
		}

		var TwoCol = Details && Details.TwoColumn;
		if ( TwoCol && TwoCol.prototype && ! Object.prototype.hasOwnProperty.call( TwoCol.prototype, '__themeSourcePatched' ) ) {
			var origTwoColRender = TwoCol.prototype.render;
			TwoCol.prototype.render = function () {
				var res = origTwoColRender.apply( this, arguments );
				mountSourceAfterCaption( this.el, this.model );
				return res;
			};
			TwoCol.prototype.__themeSourcePatched = true;
		}

		return true;
	}

	function mountClassicAttachmentEditScreen() {
		var captionTextarea = document.getElementById( 'attachment_caption' );
		if ( ! captionTextarea ) {
			return;
		}
		var captionContainer = captionTextarea.closest( '.wp_attachment_details' ) || captionTextarea.parentNode;
		if ( ! captionContainer ) {
			return;
		}

		var formContainer = document.getElementById( 'post' ) || document.documentElement;
		var compatInput = formContainer ? formContainer.querySelector( '.compat-field-theme_media_source input[type="text"], .compat-field-theme_media_source input:not([type="hidden"])' ) : null;
		if ( ! compatInput ) {
			return;
		}

		if ( formContainer.classList ) {
			formContainer.classList.add( 'theme-media-source-enhanced' );
		}
		if ( formContainer.querySelector( '.theme-classic-media-source-wrap' ) ) {
			return;
		}

		var wrap = document.createElement( 'p' );
		wrap.className = 'theme-classic-media-source-wrap';

		var label = document.createElement( 'label' );
		label.setAttribute( 'for', 'theme-classic-attachment-source' );
		label.textContent = FIELD_LABEL;

		var input = document.createElement( 'input' );
		input.type = 'text';
		input.id = 'theme-classic-attachment-source';
		input.value = compatInput.value || '';

		input.addEventListener( 'input', function () {
			compatInput.value = input.value;
		} );
		input.addEventListener( 'change', function () {
			compatInput.value = input.value;
		} );

		wrap.appendChild( label );
		wrap.appendChild( input );

		var captionPara = captionTextarea.closest( 'p' ) || captionTextarea;
		if ( captionPara && captionPara.parentNode ) {
			captionPara.parentNode.insertBefore( wrap, captionPara.nextSibling );
		}
	}

	function bootstrap() {
		patchMediaAttachmentViews();
		mountClassicAttachmentEditScreen();

		if ( 'undefined' !== typeof MutationObserver && document.body ) {
			var obs = new MutationObserver( function ( mutations ) {
				patchMediaAttachmentViews();
				for ( var i = 0; i < mutations.length; i++ ) {
					var m = mutations[ i ];
					if ( ! m.addedNodes || ! m.addedNodes.length ) {
						continue;
					}
					for ( var j = 0; j < m.addedNodes.length; j++ ) {
						var node = m.addedNodes[ j ];
						if ( ! node || 1 !== node.nodeType ) {
							continue;
						}
						var compat = node.matches && node.matches( '.compat-attachment-fields' )
							? node
							: ( node.querySelector ? node.querySelector( '.compat-attachment-fields' ) : null );
						if ( ! compat || ! compat.closest ) {
							continue;
						}
						var scope = compat.closest( '.media-sidebar' ) || compat.closest( '.attachment-details' );
						if ( ! scope ) {
							continue;
						}
						var sourceSetting = scope.querySelector( '.theme-media-source-setting' );
						if ( ! sourceSetting ) {
							if ( scope.classList ) {
								scope.classList.remove( 'theme-media-source-enhanced' );
							}
							continue;
						}
						var compatInp = findCompatInput( scope );
						var sourceInp = sourceSetting.querySelector( 'input' );
						if ( compatInp && sourceInp && document.activeElement !== sourceInp ) {
							sourceInp.value = compatInp.value || '';
						}
						if ( scope.classList ) {
							scope.classList.add( 'theme-media-source-enhanced' );
						}
					}
				}
			} );
			obs.observe( document.body, { childList: true, subtree: true } );
		}
	}

	patchMediaAttachmentViews();

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', bootstrap );
	} else {
		bootstrap();
	}
} )( window.wp );
