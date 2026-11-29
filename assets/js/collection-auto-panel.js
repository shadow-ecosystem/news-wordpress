(function () {
	'use strict';

	function el(tag, className, text) {
		var node = document.createElement(tag);
		if (className) {
			node.className = className;
		}
		if (typeof text === 'string') {
			node.textContent = text;
		}
		return node;
	}

	var ALLOWED_ORDERBY = ['date', 'title', 'read_count', 'comment_count'];

	function cloneRules(raw) {
		var r = raw && typeof raw === 'object' ? raw : {};
		var inc = r.include && typeof r.include === 'object' ? r.include : {};
		var exc = r.exclude && typeof r.exclude === 'object' ? r.exclude : {};
		var normalizedOrderBy = ALLOWED_ORDERBY.indexOf(r.orderby) !== -1 ? r.orderby : 'date';
		return {
			include: {
				categories: Array.isArray(inc.categories) ? inc.categories.slice() : [],
				tags: Array.isArray(inc.tags) ? inc.tags.slice() : [],
				authors: Array.isArray(inc.authors) ? inc.authors.slice() : [],
				templates: Array.isArray(inc.templates) ? inc.templates.slice() : [],
			},
			exclude: {
				categories: Array.isArray(exc.categories) ? exc.categories.slice() : [],
				tags: Array.isArray(exc.tags) ? exc.tags.slice() : [],
				authors: Array.isArray(exc.authors) ? exc.authors.slice() : [],
				templates: Array.isArray(exc.templates) ? exc.templates.slice() : [],
			},
			limit: typeof r.limit === 'number' ? r.limit : 10,
			orderby: normalizedOrderBy,
			order: r.order === 'ASC' ? 'ASC' : 'DESC',
		};
	}

	function createTokenPicker(opts) {
		var field = el('div', 'collection-token-field');
		field.appendChild(el('label', 'collection-token-label', opts.label));

		var box = el('div', 'collection-token-box');
		var input = el('input', 'collection-token-input');
		input.type = 'text';
		input.placeholder = opts.placeholder;
		input.autocomplete = 'off';
		input.setAttribute('aria-label', opts.label);

		var dropdown = el('div', 'collection-token-dropdown');
		dropdown.hidden = true;

		var searchTimer = null;
		var activeController = null;

		function renderChips() {
			box.querySelectorAll('.collection-token-chip').forEach(function (chip) {
				chip.remove();
			});

			opts.getSelected().forEach(function (itemId) {
				var key = String(itemId);
				var meta = opts.labelMap[key];
				var labelText = meta && meta.label ? meta.label : '#' + key;

				var chip = el('span', 'collection-token-chip');
				chip.appendChild(el('span', '', labelText));

				var removeBtn = el('button', 'collection-token-chip-remove', '×');
				removeBtn.type = 'button';
				removeBtn.setAttribute('aria-label', 'Remove ' + labelText);
				removeBtn.addEventListener('click', function (e) {
					e.stopPropagation();
					opts.onRemove(itemId);
					renderChips();
				});

				chip.appendChild(removeBtn);
				box.insertBefore(chip, input);
			});
		}

		function closeDropdown() {
			dropdown.hidden = true;
			dropdown.innerHTML = '';
		}

		function fetchSuggestions(term) {
			if (!opts.ajaxUrl || !opts.nonce) {
				return Promise.resolve([]);
			}
			if (activeController) {
				activeController.abort();
			}
			activeController = typeof AbortController === 'function' ? new AbortController() : null;

			var params = new URLSearchParams({
				action: 'search_collection_filter_terms',
				nonce: opts.nonce,
				filter_type: opts.filterType,
				search: term || '',
			});
			var fetchOpts = { credentials: 'same-origin' };
			if (activeController) {
				fetchOpts.signal = activeController.signal;
			}

			return window
				.fetch(opts.ajaxUrl + '?' + params.toString(), fetchOpts)
				.then(function (r) {
					return r.json();
				})
				.then(function (res) {
					if (res && res.success && res.data && Array.isArray(res.data.items)) {
						res.data.items.forEach(function (entry) {
							opts.labelMap[String(entry.id)] = entry;
						});
						return res.data.items;
					}
					return [];
				})
				.catch(function () {
					return [];
				});
		}

		function renderSuggestions(entries) {
			dropdown.innerHTML = '';
			var currentSet = new Set(opts.getSelected().map(String));
			var available = entries.filter(function (entry) {
				return !currentSet.has(String(entry.id));
			});

			if (available.length === 0) {
				dropdown.appendChild(el('div', 'collection-token-option-sub', 'No more matching items.'));
				dropdown.hidden = false;
				return;
			}

			available.forEach(function (entry) {
				var btn = el('button', 'collection-token-option');
				btn.type = 'button';
				btn.appendChild(el('span', '', entry.label));
				if (entry.sub) {
					btn.appendChild(el('span', 'collection-token-option-sub', entry.sub));
				}
				btn.addEventListener('mousedown', function (e) {
					e.preventDefault();
				});
				btn.addEventListener('click', function () {
					opts.labelMap[String(entry.id)] = entry;
					opts.onAdd(entry.id);
					input.value = '';
					closeDropdown();
					renderChips();
				});
				dropdown.appendChild(btn);
			});

			dropdown.hidden = false;
		}

		box.addEventListener('click', function () {
			input.focus();
		});

		input.addEventListener('focus', function () {
			fetchSuggestions(input.value.trim()).then(renderSuggestions);
		});

		input.addEventListener('input', function () {
			if (searchTimer) {
				clearTimeout(searchTimer);
			}
			var q = input.value.trim();
			searchTimer = setTimeout(function () {
				fetchSuggestions(q).then(renderSuggestions);
			}, 180);
		});

		input.addEventListener('keydown', function (e) {
			if (e.key === 'Backspace' && input.value === '') {
				var current = opts.getSelected();
				if (current.length > 0) {
					opts.onRemove(current[current.length - 1]);
					renderChips();
				}
			} else if (e.key === 'Escape') {
				closeDropdown();
			}
		});

		field.addEventListener('focusout', function () {
			setTimeout(function () {
				if (!field.contains(document.activeElement)) {
					closeDropdown();
				}
			}, 140);
		});

		box.appendChild(input);
		field.appendChild(box);
		field.appendChild(dropdown);
		renderChips();

		return {
			el: field,
			refreshChips: renderChips,
		};
	}

	function createWorkspaceHeader(options) {
		var container = el('div', 'collection-curator-topbar');
		var modeBar = el('div', 'collection-mode-bar');
		var modeLeft = el('div', 'collection-mode-bar-left');
		modeLeft.appendChild(el('span', 'collection-mode-title', 'Collection Source'));

		var segmented = el('div', 'collection-mode-segmented');
		segmented.setAttribute('role', 'group');
		segmented.setAttribute('aria-label', 'Collection source mode');

		var manualBtn = el('button', 'components-button collection-mode-btn', 'Manual');
		manualBtn.type = 'button';
		var autoBtn = el('button', 'components-button collection-mode-btn', 'Auto');
		autoBtn.type = 'button';

		var helpSpan = el('span', 'collection-mode-help', '');

		segmented.appendChild(manualBtn);
		segmented.appendChild(autoBtn);
		modeLeft.appendChild(segmented);
		modeBar.appendChild(modeLeft);
		modeBar.appendChild(helpSpan);
		container.appendChild(modeBar);

		var autoPanel = el('section', 'collection-auto-panel');
		autoPanel.setAttribute('aria-label', 'Auto query rules');

		var labelMaps = {
			categories: Object.assign({}, (options.labelMaps && options.labelMaps.categories) || {}),
			tags: Object.assign({}, (options.labelMaps && options.labelMaps.tags) || {}),
			authors: Object.assign({}, (options.labelMaps && options.labelMaps.authors) || {}),
			templates: Object.assign({}, (options.labelMaps && options.labelMaps.templates) || {}),
		};

		var columns = el('div', 'collection-auto-columns');

		['include', 'exclude'].forEach(function (bucket) {
			var isExclude = bucket === 'exclude';
			var group = el('div', 'collection-auto-group' + (isExclude ? ' is-exclude' : ''));
			group.appendChild(el('h4', 'collection-auto-group-title', isExclude ? 'Exclude Posts Matching' : 'Include Posts Matching'));

			[
				{ key: 'categories', filterType: 'category', label: 'Categories', placeholder: 'Search categories...' },
				{ key: 'tags', filterType: 'tag', label: 'Tags', placeholder: 'Search tags...' },
				{ key: 'authors', filterType: 'author', label: 'Authors', placeholder: 'Search users or authors...' },
				{ key: 'templates', filterType: 'template', label: 'Post Templates', placeholder: 'Search templates (Standard, Video, Photo)...' },
			].forEach(function (spec) {
				var picker = createTokenPicker({
					label: spec.label,
					placeholder: spec.placeholder,
					filterType: spec.filterType,
					ajaxUrl: options.ajaxUrl,
					nonce: options.nonce,
					labelMap: labelMaps[spec.key],
					getSelected: function () {
						return options.getRules()[bucket][spec.key];
					},
					onAdd: function (id) {
						var next = cloneRules(options.getRules());
						if (next[bucket][spec.key].indexOf(id) === -1) {
							next[bucket][spec.key].push(id);
							options.onRulesChange(next);
						}
					},
					onRemove: function (id) {
						var next = cloneRules(options.getRules());
						next[bucket][spec.key] = next[bucket][spec.key].filter(function (v) {
							return String(v) !== String(id);
						});
						options.onRulesChange(next);
					},
				});
				group.appendChild(picker.el);
			});

			columns.appendChild(group);
		});

		autoPanel.appendChild(columns);

		var controlsRow = el('div', 'collection-auto-controls-row');
		var controlsLeft = el('div', 'collection-auto-controls-left');

		var limitWrap = el('div', 'collection-auto-control');
		var limitLabel = el('label', '', 'Auto Post Limit');
		limitLabel.setAttribute('for', 'collection-auto-limit');
		var limitInput = document.createElement('input');
		limitInput.type = 'number';
		limitInput.id = 'collection-auto-limit';
		limitInput.min = '0';
		limitInput.max = '100';
		limitInput.value = String(options.getRules().limit);
		limitInput.addEventListener('input', function () {
			if (limitInput.value.trim() === '') {
				return;
			}
			var next = cloneRules(options.getRules());
			var parsed = parseInt(limitInput.value, 10);
			next.limit = isNaN(parsed) || parsed < 0 ? 0 : Math.min(100, parsed);
			options.onRulesChange(next);
		});
		limitInput.addEventListener('change', function () {
			if (limitInput.value.trim() === '') {
				limitInput.value = String(options.getRules().limit);
			}
		});
		limitWrap.appendChild(limitLabel);
		limitWrap.appendChild(limitInput);

		var orderByWrap = el('div', 'collection-auto-control');
		var orderByLabel = el('label', '', 'Sort By');
		orderByLabel.setAttribute('for', 'collection-auto-orderby');
		var orderBySelect = document.createElement('select');
		orderBySelect.id = 'collection-auto-orderby';
		[
			{ value: 'date', label: 'Publish Time' },
			{ value: 'title', label: 'Title' },
			{ value: 'read_count', label: 'Read Count' },
			{ value: 'comment_count', label: 'Comment Count' },
		].forEach(function (opt) {
			var o = document.createElement('option');
			o.value = opt.value;
			o.textContent = opt.label;
			orderBySelect.appendChild(o);
		});
		orderBySelect.value = options.getRules().orderby;
		orderBySelect.addEventListener('change', function () {
			var next = cloneRules(options.getRules());
			next.orderby = ALLOWED_ORDERBY.indexOf(orderBySelect.value) !== -1 ? orderBySelect.value : 'date';
			options.onRulesChange(next);
		});
		orderByWrap.appendChild(orderByLabel);
		orderByWrap.appendChild(orderBySelect);

		var orderWrap = el('div', 'collection-auto-control');
		var orderLabel = el('label', '', 'Order');
		orderLabel.setAttribute('for', 'collection-auto-order');
		var orderSelect = document.createElement('select');
		orderSelect.id = 'collection-auto-order';
		[
			{ value: 'DESC', label: 'Descending' },
			{ value: 'ASC', label: 'Ascending' },
		].forEach(function (opt) {
			var o = document.createElement('option');
			o.value = opt.value;
			o.textContent = opt.label;
			orderSelect.appendChild(o);
		});
		orderSelect.value = options.getRules().order;
		orderSelect.addEventListener('change', function () {
			var next = cloneRules(options.getRules());
			next.order = orderSelect.value === 'ASC' ? 'ASC' : 'DESC';
			options.onRulesChange(next);
		});
		orderWrap.appendChild(orderLabel);
		orderWrap.appendChild(orderSelect);

		controlsLeft.appendChild(limitWrap);
		controlsLeft.appendChild(orderByWrap);
		controlsLeft.appendChild(orderWrap);

		var controlsRight = el('div', 'collection-auto-controls-right');
		var statusLabel = el('span', 'collection-auto-preview-status', '');
		var refreshBtn = el('button', 'components-button is-secondary', 'Refresh Preview');
		refreshBtn.type = 'button';
		refreshBtn.addEventListener('click', function () {
			options.onRefreshPreview();
		});
		controlsRight.appendChild(statusLabel);
		controlsRight.appendChild(refreshBtn);

		controlsRow.appendChild(controlsLeft);
		controlsRow.appendChild(controlsRight);
		autoPanel.appendChild(controlsRow);
		container.appendChild(autoPanel);

		manualBtn.addEventListener('click', function () {
			if (options.getMode() !== 'manual') {
				options.onModeChange('manual');
			}
		});
		autoBtn.addEventListener('click', function () {
			if (options.getMode() !== 'auto') {
				options.onModeChange('auto');
			}
		});

		function syncHeaderUI(mode, statusText, isLoading) {
			var isAuto = mode === 'auto';
			manualBtn.classList.toggle('is-active', !isAuto);
			manualBtn.setAttribute('aria-pressed', !isAuto ? 'true' : 'false');
			autoBtn.classList.toggle('is-active', isAuto);
			autoBtn.setAttribute('aria-pressed', isAuto ? 'true' : 'false');
			helpSpan.textContent = isAuto
				? 'Auto queries matching posts and places your manual posts or widgets at their assigned slots (manually placed posts are automatically omitted from auto).'
				: 'Manual mode: search, drag, pin, and customize exact items.';
			autoPanel.hidden = !isAuto;
			refreshBtn.disabled = Boolean(isLoading);
			statusLabel.textContent = statusText || '';
		}

		return {
			el: container,
			sync: syncHeaderUI,
		};
	}

	window.themeCollectionAutoPanel = {
		cloneRules: cloneRules,
		createWorkspaceHeader: createWorkspaceHeader,
	};
})();
