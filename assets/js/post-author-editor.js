( function ( wp ) {
	'use strict';

	var config = window.themePostAuthorConfig || {};
	var REF_KEY = config.refKey || 'theme_byline_ref';
	var MODE_KEY = config.modeKey || 'theme_byline_mode';
	var TEXT_KEY = config.textKey || 'theme_byline_text';
	var TARGET_POST_TYPE = config.postType || 'post';
	var PLACEHOLDER_TEXT = config.placeholder || 'Author';
	var AJAX_URL = config.ajaxUrl || window.ajaxurl || '';
	var NONCE = config.nonce || '';

	var MASK_SVG =
		'<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
		'<path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6 0 9.5 7 9.5 7a16.86 16.86 0 0 1-3.17 4.19"/>' +
		'<path d="M14.12 14.12A3 3 0 0 1 9.88 9.88"/>' +
		'<path d="M6.61 6.61A16.52 16.52 0 0 0 2.5 12s3.5 7 9.5 7a10.2 10.2 0 0 0 5.39-1.61"/>' +
		'<line x1="2.5" y1="2.5" x2="21.5" y2="21.5"/>' +
		'</svg>';

	var CLEAR_SVG =
		'<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">' +
		'<path d="M18 6 6 18M6 6l12 12"/>' +
		'</svg>';

	var profileCache = {};
	if ( config.initialProfile && config.initialProfile.ref ) {
		profileCache[ config.initialProfile.ref ] = config.initialProfile;
	}
	if ( config.creatorProfile && config.creatorProfile.ref ) {
		profileCache[ config.creatorProfile.ref ] = config.creatorProfile;
	}

	var mountedWidgets = [];

	function getEditorStore() {
		return wp && wp.data ? wp.data.select( 'core/editor' ) : null;
	}

	function getPostType() {
		var editor = getEditorStore();
		return editor && typeof editor.getCurrentPostType === 'function' ? editor.getCurrentPostType() : '';
	}

	function getCreatorFallbackProfile() {
		var editor = getEditorStore();
		if ( editor && typeof editor.getEditedPostAttribute === 'function' && wp.data.select( 'core' ) ) {
			var authorId = editor.getEditedPostAttribute( 'author' );
			if ( authorId ) {
				var core = wp.data.select( 'core' );
				var users = typeof core.getUsers === 'function' ? core.getUsers( { include: [ authorId ] } ) : null;
				if ( Array.isArray( users ) && users[ 0 ] && users[ 0 ].name ) {
					var refKey = 'user:' + authorId;
					var cached = profileCache[ refKey ];
					var resolvedProfile = {
						ref: refKey,
						type: 'user',
						id: authorId,
						name: users[ 0 ].name,
						slug: users[ 0 ].slug || ( cached && cached.slug ) || '',
						designation: ( cached && cached.designation ) || '',
					};
					profileCache[ refKey ] = resolvedProfile;
					return resolvedProfile;
				}
				if ( profileCache[ 'user:' + authorId ] ) {
					return profileCache[ 'user:' + authorId ];
				}
			}
		}
		if ( config.creatorProfile && config.creatorProfile.name ) {
			return config.creatorProfile;
		}
		if ( config.creatorName ) {
			return {
				ref: '',
				type: 'user',
				id: 0,
				name: config.creatorName,
				slug: '',
				designation: '',
			};
		}
		return null;
	}

	function getCreatorFallbackName() {
		var creator = getCreatorFallbackProfile();
		return creator && creator.name ? creator.name : '';
	}

	function getMetaState() {
		var editor = getEditorStore();
		var meta = editor && typeof editor.getEditedPostAttribute === 'function' ? editor.getEditedPostAttribute( 'meta' ) : null;
		if ( ! meta || 'object' !== typeof meta ) {
			return { ref: '', mode: '', text: '' };
		}
		return {
			ref: 'string' === typeof meta[ REF_KEY ] ? meta[ REF_KEY ] : '',
			mode: 'string' === typeof meta[ MODE_KEY ] ? meta[ MODE_KEY ] : '',
			text: 'string' === typeof meta[ TEXT_KEY ] ? meta[ TEXT_KEY ] : '',
		};
	}

	function updateMetaState( patch ) {
		var editor = getEditorStore();
		var dispatch = wp && wp.data ? wp.data.dispatch( 'core/editor' ) : null;
		if ( ! editor || ! dispatch || typeof dispatch.editPost !== 'function' ) {
			return;
		}
		var currentMeta = editor.getEditedPostAttribute( 'meta' );
		var nextMeta = Object.assign( {}, currentMeta && 'object' === typeof currentMeta ? currentMeta : {} );
		if ( Object.prototype.hasOwnProperty.call( patch, 'ref' ) ) {
			nextMeta[ REF_KEY ] = patch.ref;
		}
		if ( Object.prototype.hasOwnProperty.call( patch, 'mode' ) ) {
			nextMeta[ MODE_KEY ] = patch.mode;
		}
		if ( Object.prototype.hasOwnProperty.call( patch, 'text' ) ) {
			nextMeta[ TEXT_KEY ] = patch.text;
		}
		dispatch.editPost( { meta: nextMeta } );
	}

	function ensureInlineStylesheetFallback( doc ) {
		if ( ! doc || ! doc.head || doc.getElementById( 'theme-post-author-inline-css' ) ) {
			return;
		}
		if ( doc.querySelector( 'link[href*="post-author-editor.css"]' ) ) {
			return;
		}
		var style = doc.createElement( 'style' );
		style.id = 'theme-post-author-inline-css';
		style.textContent =
			'.theme-editor-byline-wrap{position:relative;display:block;width:100%;max-width:100%;margin:8px 0 12px;padding:0;border:0;box-sizing:border-box}' +
			'.theme-editor-byline-wrap [hidden]{display:none!important}' +
			'.theme-editor-byline-bar{display:flex;align-items:center;gap:6px;width:100%;height:18px;min-height:18px;margin:0;padding:0 0 0 10px;border-left:4px solid #d60000;box-sizing:border-box}' +
			'.theme-editor-byline-wrap.is-masked .theme-editor-byline-bar{border-left-color:#b32d2e}' +
			'.theme-editor-byline-input,.theme-editor-byline-mask-input{flex:1 1 auto;min-width:0;width:100%;height:18px!important;min-height:0!important;margin:0!important;padding:0!important;border:0!important;border-radius:0!important;outline:none!important;background:transparent!important;box-shadow:none!important;font-family:inherit;font-size:15px;font-weight:700!important;line-height:18px!important;color:#1e1e1e;box-sizing:border-box}' +
			'.theme-editor-byline-input::placeholder,.theme-editor-byline-mask-input::placeholder{color:rgba(30,30,30,0.45);font-weight:700;opacity:1}' +
			'.theme-editor-byline-controls{display:inline-flex;align-items:center;gap:4px;height:18px;flex-shrink:0}' +
			'.theme-editor-byline-pill{display:inline-flex;align-items:center;height:16px;padding:0 6px;border-radius:2px;background-color:#f0f0f0;color:#1e1e1e;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;font-size:10px;font-weight:600;line-height:1;white-space:nowrap}' +
			'.theme-editor-byline-pill.is-term{background-color:rgba(56,88,233,0.12);color:#3858e9}' +
			'.theme-editor-byline-pill.is-masked{background-color:#fce8e8;color:#b32d2e}' +
			'.theme-editor-byline-pill.is-plain{background-color:#f0f0f0;color:#50575e}' +
			'.theme-editor-byline-icon-btn{position:relative;display:inline-flex;align-items:center;justify-content:center;min-width:18px;width:18px;height:18px;padding:1px;margin:0;border:0;border-radius:2px;background-color:transparent;color:#50575e;cursor:pointer;box-sizing:border-box}' +
			'.theme-editor-byline-icon-btn:hover{background-color:rgba(0,0,0,0.06);color:#3858e9}' +
			'.theme-editor-byline-icon-btn.is-active{background-color:#1e1e1e;color:#ffffff}' +
			'.theme-editor-byline-icon-btn::after{content:attr(data-tooltip);position:absolute;bottom:calc(100% + 6px);right:0;z-index:40;padding:4px 8px;border-radius:2px;background-color:#1e1e1e;color:#ffffff;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;font-size:12px;font-weight:400;line-height:1.4;white-space:nowrap;box-shadow:0 2px 6px rgba(0,0,0,0.16);opacity:0;visibility:hidden;pointer-events:none}' +
			'.theme-editor-byline-icon-btn:hover::after,.theme-editor-byline-icon-btn:focus-visible::after{opacity:1;visibility:visible}' +
			'.theme-editor-byline-mask-row{margin-top:6px;padding:4px 0 0 14px}' +
			'.theme-editor-byline-mask-input{font-size:13px;color:#d60000}' +
			'.theme-editor-byline-audit-note{margin-top:2px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;font-size:11px;font-weight:400;color:#757575;line-height:1.4}' +
			'.theme-editor-byline-dropdown{position:absolute;top:calc(100% + 6px);left:14px;z-index:120;width:min(360px,calc(100% - 14px));max-height:280px;overflow-y:auto;padding:4px;border:1px solid #cccccc;border-radius:2px;background-color:#ffffff;box-shadow:0 2px 8px rgba(0,0,0,0.12);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;box-sizing:border-box}' +
			'.theme-editor-byline-option{display:flex;align-items:center;justify-content:space-between;gap:8px;width:100%;padding:6px 10px;margin:0;border:0;border-radius:2px;background:transparent;color:#1e1e1e;font-size:13px;text-align:left;cursor:pointer;box-sizing:border-box}' +
			'.theme-editor-byline-option:hover,.theme-editor-byline-option:focus-visible{background-color:#f0f0f0;color:#3858e9;outline:none}' +
			'.theme-editor-byline-option-text{display:flex;flex-direction:column;min-width:0}' +
			'.theme-editor-byline-option-name{font-weight:600;line-height:1.35}' +
			'.theme-editor-byline-option-sub{font-size:11px;color:#757575;line-height:1.3}' +
			'.theme-editor-byline-option.is-create .theme-editor-byline-option-name{color:#3858e9}';
		doc.head.appendChild( style );
	}

	function fetchAuthors( query, abortSignal ) {
		var trimmed = ( query || '' ).trim();
		if ( ! AJAX_URL || ! NONCE || '' === trimmed ) {
			return Promise.resolve( [] );
		}
		var params = new URLSearchParams( {
			action: 'search_post_byline_authors',
			nonce: NONCE,
			search: trimmed,
		} );
		return window
			.fetch( AJAX_URL + '?' + params.toString(), {
				credentials: 'same-origin',
				signal: abortSignal,
			} )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( res ) {
				if ( res && res.success && res.data && Array.isArray( res.data.authors ) ) {
					res.data.authors.forEach( function ( a ) {
						if ( a && a.ref ) {
							profileCache[ a.ref ] = a;
						}
					} );
					return res.data.authors;
				}
				return [];
			} )
			.catch( function () {
				return [];
			} );
	}

	function createAuthorTermQuick( name, designation ) {
		if ( ! AJAX_URL || ! NONCE || ! name ) {
			return Promise.resolve( null );
		}
		var body = new URLSearchParams( {
			action: 'create_author_term_quick',
			nonce: NONCE,
			name: name,
			designation: designation || '',
		} );
		return window
			.fetch( AJAX_URL, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString(),
			} )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( res ) {
				if ( res && res.success && res.data && res.data.author ) {
					profileCache[ res.data.author.ref ] = res.data.author;
					return res.data.author;
				}
				return null;
			} )
			.catch( function () {
				return null;
			} );
	}

	function matchBylineGeometry( doc, wrap, titleEl, titleWrapper ) {
		var view = doc.defaultView || window;
		if ( ! view || ! titleEl || ! wrap ) {
			return;
		}
		var titleStyle = view.getComputedStyle( titleEl );
		if ( ! titleStyle ) {
			return;
		}

		wrap.style.width = '';
		wrap.style.maxWidth = '100%';
		wrap.style.marginLeft = '0px';

		var titleRect = titleEl.getBoundingClientRect();
		if ( titleWrapper ) {
			var wrapperRect = titleWrapper.getBoundingClientRect();
			var wrapperStyle = view.getComputedStyle( titleWrapper );
			var padLeft = wrapperStyle ? parseFloat( wrapperStyle.paddingLeft ) || 0 : 0;
			var borderLeft = wrapperStyle ? parseFloat( wrapperStyle.borderLeftWidth ) || 0 : 0;
			var innerLeft = wrapperRect.left + padLeft + borderLeft;
			wrap.style.marginLeft = Math.max( 0, Math.round( titleRect.left - innerLeft ) ) + 'px';
		}

		if ( titleRect.width > 0 ) {
			wrap.style.width = Math.round( titleRect.width ) + 'px';
		}
	}

	function createBylineWidget( doc, initialState, onChangeState ) {
		var wrap = doc.createElement( 'div' );
		wrap.className = 'theme-editor-byline-wrap';

		var bar = doc.createElement( 'div' );
		bar.className = 'theme-editor-byline-bar';

		var input = doc.createElement( 'input' );
		input.type = 'text';
		input.className = 'theme-editor-byline-input';
		input.placeholder = PLACEHOLDER_TEXT;
		input.autocomplete = 'off';
		input.setAttribute( 'aria-label', config.label || 'Author' );

		var controls = doc.createElement( 'div' );
		controls.className = 'theme-editor-byline-controls';

		var pill = doc.createElement( 'span' );
		pill.className = 'theme-editor-byline-pill';
		pill.hidden = true;

		var maskBtn = doc.createElement( 'button' );
		maskBtn.type = 'button';
		maskBtn.className = 'theme-editor-byline-icon-btn';
		maskBtn.innerHTML = MASK_SVG;
		maskBtn.hidden = true;

		var clearBtn = doc.createElement( 'button' );
		clearBtn.type = 'button';
		clearBtn.className = 'theme-editor-byline-icon-btn';
		clearBtn.innerHTML = CLEAR_SVG;
		clearBtn.setAttribute( 'data-tooltip', 'Clear author' );
		clearBtn.setAttribute( 'aria-label', 'Clear author' );
		clearBtn.hidden = true;

		controls.appendChild( pill );
		controls.appendChild( maskBtn );
		controls.appendChild( clearBtn );
		bar.appendChild( input );
		bar.appendChild( controls );
		wrap.appendChild( bar );

		var maskRow = doc.createElement( 'div' );
		maskRow.className = 'theme-editor-byline-mask-row';
		maskRow.hidden = true;

		var maskInput = doc.createElement( 'input' );
		maskInput.type = 'text';
		maskInput.className = 'theme-editor-byline-mask-input';
		maskInput.placeholder = 'Public designation (e.g. বিশেষ প্রতিনিধি)...';
		maskInput.setAttribute( 'aria-label', 'Masked public designation' );

		var auditNote = doc.createElement( 'div' );
		auditNote.className = 'theme-editor-byline-audit-note';

		maskRow.appendChild( maskInput );
		maskRow.appendChild( auditNote );
		wrap.appendChild( maskRow );

		var dropdown = doc.createElement( 'div' );
		dropdown.className = 'theme-editor-byline-dropdown';
		dropdown.hidden = true;
		wrap.appendChild( dropdown );

		var currentState = Object.assign( { ref: '', mode: '', text: '' }, initialState || {} );
		var searchTimer = null;
		var activeController = null;

		function closeDropdown() {
			dropdown.hidden = true;
			dropdown.innerHTML = '';
		}

		function syncUI( nextState, creatorName ) {
			currentState = Object.assign( { ref: '', mode: '', text: '' }, nextState || {} );
			var explicitProfile = currentState.ref ? profileCache[ currentState.ref ] : null;
			var isMasked = Boolean( explicitProfile && 'designation_only' === currentState.mode );
			var isPlain = ! explicitProfile && ( 'plain' === currentState.mode || '' !== currentState.text );
			var isDefaultCreator = ! explicitProfile && ! isPlain;
			var creatorProfile = getCreatorFallbackProfile();
			var activeProfile = explicitProfile || ( isDefaultCreator ? creatorProfile : null );

			wrap.classList.toggle( 'is-masked', isMasked );

			var fallbackName = ( creatorProfile && creatorProfile.name ) || creatorName || '';
			if ( fallbackName ) {
				input.title = 'Default author: ' + fallbackName;
			}

			if ( input.placeholder !== PLACEHOLDER_TEXT ) {
				input.placeholder = PLACEHOLDER_TEXT;
			}

			if ( doc.activeElement !== input ) {
				var targetInputVal = '';
				if ( explicitProfile ) {
					targetInputVal = explicitProfile.name;
				} else if ( isPlain ) {
					targetInputVal = currentState.text;
				} else if ( fallbackName ) {
					targetInputVal = fallbackName;
				}
				if ( input.value !== targetInputVal ) {
					input.value = targetInputVal;
				}
			}

			if ( activeProfile ) {
				pill.hidden = false;
				pill.className = 'theme-editor-byline-pill ' + ( isMasked ? 'is-masked' : 'term' === activeProfile.type ? 'is-term' : 'is-user' );
				pill.textContent = isMasked ? 'Masked' : 'term' === activeProfile.type ? 'Author' : 'User';

				maskBtn.hidden = ! activeProfile.ref;
				maskBtn.classList.toggle( 'is-active', isMasked );
				maskBtn.setAttribute( 'aria-pressed', isMasked ? 'true' : 'false' );
				var tip = isMasked ? 'Show author name & profile' : 'Show designation only (hide author link)';
				maskBtn.setAttribute( 'data-tooltip', tip );
				maskBtn.setAttribute( 'aria-label', tip );

				clearBtn.hidden = isDefaultCreator;
				clearBtn.setAttribute( 'data-tooltip', 'Reset to default author' );
				clearBtn.setAttribute( 'aria-label', 'Reset to default author' );

				maskRow.hidden = ! isMasked;
				if ( doc.activeElement !== maskInput ) {
					var maskVal = currentState.text || activeProfile.designation || '';
					if ( maskInput.value !== maskVal ) {
						maskInput.value = maskVal;
					}
				}
				auditNote.textContent = 'Backend tracked: ' + activeProfile.name + ' • Public displays unlinked designation only';
			} else if ( isPlain ) {
				pill.hidden = false;
				pill.className = 'theme-editor-byline-pill is-plain';
				pill.textContent = 'Text only';
				maskBtn.hidden = true;
				maskRow.hidden = true;
				clearBtn.hidden = false;
				clearBtn.setAttribute( 'data-tooltip', 'Reset to default author' );
				clearBtn.setAttribute( 'aria-label', 'Reset to default author' );
			} else {
				pill.hidden = true;
				maskBtn.hidden = true;
				maskRow.hidden = true;
				clearBtn.hidden = true;
			}
		}

		function renderDropdown( term, authors ) {
			dropdown.innerHTML = '';
			var trimmed = ( term || '' ).trim();
			if ( '' === trimmed ) {
				dropdown.hidden = true;
				return;
			}

			authors.forEach( function ( item ) {
				var btn = doc.createElement( 'button' );
				btn.type = 'button';
				btn.className = 'theme-editor-byline-option';

				var textBox = doc.createElement( 'span' );
				textBox.className = 'theme-editor-byline-option-text';
				var nameEl = doc.createElement( 'span' );
				nameEl.className = 'theme-editor-byline-option-name';
				nameEl.textContent = item.name;
				textBox.appendChild( nameEl );
				if ( item.designation ) {
					var subEl = doc.createElement( 'span' );
					subEl.className = 'theme-editor-byline-option-sub';
					subEl.textContent = item.designation + ' • /author/' + item.slug;
					textBox.appendChild( subEl );
				}

				var badge = doc.createElement( 'span' );
				badge.className = 'theme-editor-byline-pill ' + ( 'term' === item.type ? 'is-term' : 'is-user' );
				badge.textContent = 'term' === item.type ? 'Author' : 'User';

				btn.appendChild( textBox );
				btn.appendChild( badge );

				btn.addEventListener( 'mousedown', function ( evt ) {
					evt.preventDefault();
				} );
				btn.addEventListener( 'click', function () {
					profileCache[ item.ref ] = item;
					var nextPatch = {
						ref: item.ref,
						mode: 'linked',
						text: '',
					};
					input.value = item.name;
					closeDropdown();
					onChangeState( nextPatch );
					syncUI( nextPatch );
				} );
				dropdown.appendChild( btn );
			} );

			var hasExactAuthor = authors.some( function ( a ) {
				return a.name && a.name.toLowerCase() === trimmed.toLowerCase();
			} );
			if ( ! hasExactAuthor ) {
				var createBtn = doc.createElement( 'button' );
				createBtn.type = 'button';
				createBtn.className = 'theme-editor-byline-option is-create';
				createBtn.innerHTML =
					'<span class="theme-editor-byline-option-text"><span class="theme-editor-byline-option-name">+ Add "' +
					escapeHtml( trimmed ) +
					'" as Author</span><span class="theme-editor-byline-option-sub">Adds to Authors taxonomy with /author/[slug]/ profile</span></span>' +
					'<span class="theme-editor-byline-pill is-term">Author</span>';
				createBtn.addEventListener( 'mousedown', function ( evt ) {
					evt.preventDefault();
				} );
				createBtn.addEventListener( 'click', function () {
					createBtn.disabled = true;
					createAuthorTermQuick( trimmed, '' ).then( function ( created ) {
						if ( created ) {
							var nextPatch = { ref: created.ref, mode: 'linked', text: '' };
							input.value = created.name;
							closeDropdown();
							onChangeState( nextPatch );
							syncUI( nextPatch );
						} else {
							closeDropdown();
						}
					} );
				} );
				dropdown.appendChild( createBtn );
			}

			var plainBtn = doc.createElement( 'button' );
			plainBtn.type = 'button';
			plainBtn.className = 'theme-editor-byline-option';
			plainBtn.innerHTML =
				'<span class="theme-editor-byline-option-text"><span class="theme-editor-byline-option-name">Use "' +
				escapeHtml( trimmed ) +
				'" (Text only)</span><span class="theme-editor-byline-option-sub">Display name only without an author profile link</span></span>' +
				'<span class="theme-editor-byline-pill is-plain">Text only</span>';
			plainBtn.addEventListener( 'mousedown', function ( evt ) {
				evt.preventDefault();
			} );
			plainBtn.addEventListener( 'click', function () {
				var nextPatch = { ref: '', mode: 'plain', text: trimmed };
				input.value = trimmed;
				closeDropdown();
				onChangeState( nextPatch );
				syncUI( nextPatch );
			} );
			dropdown.appendChild( plainBtn );

			dropdown.hidden = dropdown.children.length === 0;
		}

		function triggerSearch( term ) {
			if ( searchTimer ) {
				clearTimeout( searchTimer );
			}
			if ( activeController ) {
				activeController.abort();
				activeController = null;
			}

			var trimmed = ( term || '' ).trim();
			if ( '' === trimmed ) {
				closeDropdown();
				return;
			}

			searchTimer = setTimeout( function () {
				var controller = 'undefined' !== typeof AbortController ? new AbortController() : null;
				activeController = controller;
				fetchAuthors( trimmed, controller ? controller.signal : undefined ).then( function ( authors ) {
					if ( input.value.trim() !== trimmed ) {
						return;
					}
					renderDropdown( trimmed, authors );
				} );
			}, 180 );
		}

		input.addEventListener( 'input', function () {
			var val = input.value;
			var trimmed = val.trim();
			if ( '' === trimmed ) {
				onChangeState( { ref: '', mode: '', text: '' } );
				syncUI( { ref: '', mode: '', text: '' } );
				closeDropdown();
				return;
			}

			var nextPatch = { ref: '', mode: 'plain', text: val };
			onChangeState( nextPatch );
			syncUI( nextPatch );
			triggerSearch( val );
		} );

		wrap.addEventListener( 'focusout', function () {
			setTimeout( function () {
				if ( ! wrap.contains( doc.activeElement ) ) {
					closeDropdown();
					syncUI( currentState );
				}
			}, 140 );
		} );

		wrap.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! dropdown.hidden ) {
				var wasInsideDropdown = dropdown.contains( doc.activeElement );
				closeDropdown();
				if ( wasInsideDropdown ) {
					input.focus();
				}
				return;
			}
			if ( 'ArrowDown' === e.key && ! dropdown.hidden ) {
				var opts = dropdown.querySelectorAll( '.theme-editor-byline-option' );
				if ( opts.length > 0 ) {
					e.preventDefault();
					var idx = Array.prototype.indexOf.call( opts, doc.activeElement );
					var nextIdx = idx >= 0 && idx + 1 < opts.length ? idx + 1 : 0;
					opts[ nextIdx ].focus();
				}
				return;
			}
			if ( 'ArrowUp' === e.key && ! dropdown.hidden ) {
				var upOpts = dropdown.querySelectorAll( '.theme-editor-byline-option' );
				if ( upOpts.length > 0 ) {
					e.preventDefault();
					var curIdx = Array.prototype.indexOf.call( upOpts, doc.activeElement );
					if ( curIdx <= 0 ) {
						input.focus();
					} else {
						upOpts[ curIdx - 1 ].focus();
					}
				}
			}
		} );

		maskBtn.addEventListener( 'click', function () {
			var fallbackProfile = getCreatorFallbackProfile();
			var targetRef = currentState.ref || ( fallbackProfile && fallbackProfile.ref ) || '';
			if ( ! targetRef ) {
				return;
			}
			var profile = profileCache[ targetRef ] || fallbackProfile;
			var nextMasked = 'designation_only' !== currentState.mode;
			var nextPatch = nextMasked
				? {
						ref: targetRef,
						mode: 'designation_only',
						text: currentState.text || ( profile && profile.designation ) || '',
				  }
				: {
						ref: fallbackProfile && targetRef === fallbackProfile.ref ? '' : targetRef,
						mode: fallbackProfile && targetRef === fallbackProfile.ref ? '' : 'linked',
						text: '',
				  };
			onChangeState( nextPatch );
			syncUI( nextPatch );
			if ( nextMasked ) {
				maskInput.focus();
			}
		} );

		maskInput.addEventListener( 'input', function () {
			onChangeState( {
				ref: currentState.ref,
				mode: 'designation_only',
				text: maskInput.value,
			} );
		} );

		clearBtn.addEventListener( 'click', function () {
			input.value = '';
			maskInput.value = '';
			closeDropdown();
			var nextPatch = { ref: '', mode: '', text: '' };
			onChangeState( nextPatch );
			syncUI( nextPatch );
		} );

		return {
			el: wrap,
			sync: syncUI,
		};
	}

	function escapeHtml( str ) {
		return String( str )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' );
	}

	function bindResizeSync( doc, wrap, titleEl, titleWrapper ) {
		if ( ! doc || wrap.dataset.themeBylineResizeBound ) {
			return;
		}
		wrap.dataset.themeBylineResizeBound = '1';
		var syncing = false;
		var onResize = function () {
			if ( syncing || ! wrap.isConnected || ! titleEl.isConnected ) {
				return;
			}
			syncing = true;
			matchBylineGeometry( doc, wrap, titleEl, titleWrapper );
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
		if ( ! doc || getPostType() !== TARGET_POST_TYPE ) {
			return;
		}

		var titleWrapper = doc.querySelector( '.editor-visual-editor__post-title-wrapper, .edit-post-visual-editor__post-title-wrapper' );
		var titleBlock = titleWrapper ? titleWrapper.querySelector( '.wp-block-post-title' ) : null;
		if ( ! titleWrapper || ! titleBlock ) {
			return;
		}

		ensureInlineStylesheetFallback( doc );

		var existingWrap = titleWrapper.querySelector( '.theme-editor-byline-wrap' );
		if ( existingWrap ) {
			matchBylineGeometry( doc, existingWrap, titleBlock, titleWrapper );
			return;
		}

		var widget = createBylineWidget( doc, getMetaState(), updateMetaState );
		if ( titleBlock.nextSibling ) {
			titleWrapper.insertBefore( widget.el, titleBlock.nextSibling );
		} else {
			titleWrapper.appendChild( widget.el );
		}

		widget.sync( getMetaState(), getCreatorFallbackName() );
		matchBylineGeometry( doc, widget.el, titleBlock, titleWrapper );
		bindResizeSync( doc, widget.el, titleBlock, titleWrapper );

		mountedWidgets.push( widget );
	}

	function syncWidgetsFromStore() {
		var metaState = getMetaState();
		var creator = getCreatorFallbackName();
		mountedWidgets.forEach( function ( widget ) {
			if ( widget && widget.el && widget.el.isConnected ) {
				widget.sync( metaState, creator );
			}
		} );
	}

	function scanAllCanvases() {
		mountedWidgets = mountedWidgets.filter( function ( w ) {
			return w && w.el && w.el.isConnected;
		} );

		mountInDocument( document );

		var iframe = document.querySelector( 'iframe[name="editor-canvas"]' );
		if ( iframe ) {
			if ( ! iframe.dataset.themeBylineBound ) {
				iframe.dataset.themeBylineBound = '1';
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

		syncWidgetsFromStore();
	}

	function observeDocument( targetDoc ) {
		if ( ! targetDoc || ! targetDoc.body || targetDoc.body.dataset.themeBylineObserved ) {
			return;
		}
		targetDoc.body.dataset.themeBylineObserved = '1';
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

	function initClassicBylineField() {
		var host = document.getElementById( 'theme-classic-byline-host' );
		var refInput = document.getElementById( 'theme-classic-byline-ref' );
		var modeInput = document.getElementById( 'theme-classic-byline-mode' );
		var textInput = document.getElementById( 'theme-classic-byline-text' );
		if ( ! host || ! refInput || ! modeInput || ! textInput ) {
			return;
		}

		var state = {
			ref: refInput.value || '',
			mode: modeInput.value || '',
			text: textInput.value || '',
		};

		var widget = createBylineWidget( document, state, function ( patch ) {
			state = Object.assign( {}, state, patch );
			refInput.value = state.ref || '';
			modeInput.value = state.mode || '';
			textInput.value = state.text || '';
		} );

		host.appendChild( widget.el );
		widget.sync( state, config.creatorName || '' );
	}

	function bootstrap() {
		initClassicBylineField();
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
