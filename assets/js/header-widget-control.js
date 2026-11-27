(function (api) {
	'use strict';

	if (!api || !api.controlConstructor) {
		return;
	}

	function createEl(tag, className, text) {
		const node = document.createElement(tag);
		if (className) {
			node.className = className;
		}
		if (typeof text === 'string') {
			node.textContent = text;
		}
		return node;
	}

	function parseConfig(rootEl) {
		try {
			return JSON.parse(rootEl.getAttribute('data-config') || '{}');
		} catch (e) {
			return {};
		}
	}

	function initControlInstance(control) {
		const rootEl = control.container[0] ? control.container[0].querySelector('.header-widget-customizer-root') : null;
		if (!rootEl || rootEl.dataset.initialized === '1') {
			return;
		}
		rootEl.dataset.initialized = '1';

		const config = parseConfig(rootEl);
		const widgets = Array.isArray(config.widgets) ? config.widgets : [];
		const preloadedCollections = Array.isArray(config.collections) ? config.collections : [];
		const initialVal = config.value && typeof config.value === 'object' ? config.value : {};

		const state = {
			widgetId: typeof initialVal.widget_id === 'string' ? initialVal.widget_id : '',
			instance: initialVal.instance && typeof initialVal.instance === 'object' ? Object.assign({}, initialVal.instance) : {},
			collections: preloadedCollections.slice(),
			colSearch: '',
			formSeq: 0,
			colSeq: 0,
			formController: null,
			sanitizeController: null,
			colController: null,
			sanitizeTimer: null,
		};

		function commitToCustomizer() {
			control.setting.set({
				widget_id: state.widgetId,
				instance: Object.assign({}, state.instance),
			});
		}

		// Widget Selector Dropdown
		const selectorWrap = createEl('div', 'header-widget-select-wrap');
		const selectEl = createEl('select', 'header-widget-select');
		selectEl.setAttribute('aria-label', 'Select Header Widget');

		const noneOpt = createEl('option', '', '— None —');
		noneOpt.value = '';
		selectEl.appendChild(noneOpt);

		widgets.forEach((w) => {
			const opt = createEl('option', '', w.name);
			opt.value = w.id;
			selectEl.appendChild(opt);
		});
		selectEl.value = state.widgetId;

		const descEl = createEl('p', 'header-widget-selected-desc', '');
		selectorWrap.appendChild(selectEl);
		selectorWrap.appendChild(descEl);

		const optionsHost = createEl('div', 'header-widget-options-host');
		rootEl.appendChild(selectorWrap);
		rootEl.appendChild(optionsHost);

		function updateWidgetDescription() {
			const match = widgets.find((w) => w.id === state.widgetId);
			descEl.textContent = match && match.description ? match.description : '';
			descEl.hidden = !descEl.textContent;
		}

		// Rich searchable picker + Name / URL / Open in a new tab / Limit UI for Collection Widget
		function renderCollectionOptionsUI() {
			optionsHost.innerHTML = '';

			const card = createEl('div', 'header-widget-options-card');

			// 1. Searchable Latest Collections Picker
			const colGroup = createEl('div', 'header-widget-field-group');
			colGroup.appendChild(createEl('label', 'header-widget-field-label', 'Collection'));

			const searchInput = createEl('input', 'header-widget-input');
			searchInput.type = 'search';
			searchInput.placeholder = 'Search by name or slug...';
			searchInput.value = state.colSearch;

			const listBox = createEl('div', 'header-widget-collection-list');

			function filterLocalCollections(query) {
				const q = (query || '').trim().toLowerCase();
				if (!q) {
					return preloadedCollections;
				}
				return preloadedCollections.filter((c) => {
					const byTitle = c.title && c.title.toLowerCase().indexOf(q) !== -1;
					const bySlug = c.slug && c.slug.toLowerCase().indexOf(q) !== -1;
					return Boolean(byTitle || bySlug);
				});
			}

			function renderCollectionChoices() {
				listBox.innerHTML = '';
				const selectedId = Number(state.instance.collection_id || 0);

				if (state.collections.length === 0) {
					listBox.appendChild(
						createEl(
							'div',
							'header-widget-collection-empty',
							state.colSearch ? 'No collections matched "' + state.colSearch + '".' : 'No collections found.'
						)
					);
					return;
				}

				state.collections.forEach((col) => {
					const isSelected = Number(col.id) === selectedId;
					const btn = createEl('button', 'header-widget-collection-item' + (isSelected ? ' is-selected' : ''));
					btn.type = 'button';

					const main = createEl('span', 'header-widget-collection-item-main');
					main.appendChild(createEl('span', 'header-widget-collection-item-title', col.title));

					const meta = createEl('span', 'header-widget-collection-item-meta');
					const slugTag = createEl('code', 'header-widget-collection-slug', col.slug);
					meta.appendChild(slugTag);
					meta.appendChild(document.createTextNode(' • ' + (col.itemCount || 0) + ' items'));
					main.appendChild(meta);

					btn.appendChild(main);
					btn.appendChild(
						createEl('span', 'header-widget-collection-badge', isSelected ? 'Selected' : 'Select')
					);

					btn.addEventListener('click', () => {
						state.instance.collection_id = Number(col.id) || 0;
						renderCollectionChoices();
						commitToCustomizer();
					});

					listBox.appendChild(btn);
				});
			}

			let colSearchTimer = null;
			searchInput.addEventListener('input', () => {
				state.colSearch = searchInput.value;
				const trimmed = state.colSearch.trim();
				if (!trimmed) {
					state.collections = preloadedCollections.slice();
					renderCollectionChoices();
					return;
				}

				state.collections = filterLocalCollections(trimmed);
				renderCollectionChoices();

				if (!config.ajaxUrl || !config.colNonce) {
					return;
				}
				if (colSearchTimer) {
					window.clearTimeout(colSearchTimer);
				}
				if (state.colController) {
					state.colController.abort();
				}

				const seq = ++state.colSeq;
				const controller = typeof AbortController === 'function' ? new AbortController() : null;
				state.colController = controller;

				colSearchTimer = window.setTimeout(() => {
					const params = new URLSearchParams({
						action: 'search_widget_collections',
						nonce: config.colNonce,
						search: trimmed,
					});
					const opts = { credentials: 'same-origin' };
					if (controller) {
						opts.signal = controller.signal;
					}

					window
						.fetch(config.ajaxUrl + '?' + params.toString(), opts)
						.then((r) => r.json())
						.then((res) => {
							if (seq !== state.colSeq) {
								return;
							}
							if (res && res.success && res.data && Array.isArray(res.data.collections)) {
								state.collections = res.data.collections;
								renderCollectionChoices();
							}
						})
						.catch(() => {});
				}, 200);
			});

			colGroup.appendChild(searchInput);
			colGroup.appendChild(listBox);
			card.appendChild(colGroup);

			// 2. Configurable Options: Name / URL / Open in a new tab / Limit
			const nameGroup = createEl('div', 'header-widget-field-group');
			nameGroup.appendChild(createEl('label', 'header-widget-field-label', 'Name'));
			const nameInput = createEl('input', 'header-widget-input');
			nameInput.type = 'text';
			nameInput.placeholder = 'Optional heading name...';
			nameInput.value = state.instance.section_name || '';
			nameInput.addEventListener('input', () => {
				state.instance.section_name = nameInput.value;
				commitToCustomizer();
			});
			nameGroup.appendChild(nameInput);
			card.appendChild(nameGroup);

			const urlGroup = createEl('div', 'header-widget-field-group');
			urlGroup.appendChild(createEl('label', 'header-widget-field-label', 'URL'));
			const urlInput = createEl('input', 'header-widget-input');
			urlInput.type = 'url';
			urlInput.placeholder = 'https://... or /section';
			urlInput.value = state.instance.section_url || '';
			urlInput.addEventListener('input', () => {
				state.instance.section_url = urlInput.value;
				commitToCustomizer();
			});
			urlGroup.appendChild(urlInput);
			card.appendChild(urlGroup);

			const tabCheckLabel = createEl('label', 'header-widget-checkbox-row');
			const tabCheckInput = createEl('input');
			tabCheckInput.type = 'checkbox';
			tabCheckInput.checked = Boolean(state.instance.open_in_new_tab);
			tabCheckInput.addEventListener('change', () => {
				state.instance.open_in_new_tab = Boolean(tabCheckInput.checked);
				commitToCustomizer();
			});
			tabCheckLabel.appendChild(tabCheckInput);
			tabCheckLabel.appendChild(document.createTextNode('Open in a new tab'));
			card.appendChild(tabCheckLabel);

			const limitGroup = createEl('div', 'header-widget-field-group');
			limitGroup.appendChild(createEl('label', 'header-widget-field-label', 'Limit'));
			const limitInput = createEl('input', 'header-widget-input');
			limitInput.type = 'number';
			limitInput.min = '0';
			limitInput.placeholder = 'All items (0 = all)';
			limitInput.value = state.instance.limit && Number(state.instance.limit) > 0 ? String(state.instance.limit) : '';
			limitInput.addEventListener('input', () => {
				const parsed = parseInt(limitInput.value, 10);
				state.instance.limit = Number.isNaN(parsed) || parsed < 0 ? 0 : parsed;
				commitToCustomizer();
			});
			limitGroup.appendChild(limitInput);
			card.appendChild(limitGroup);

			optionsHost.appendChild(card);
			renderCollectionChoices();
		}

		// Native WordPress WP_Widget::form() loader + sanitizer for any other widget
		function loadNativeWidgetOptionsForm() {
			optionsHost.innerHTML = '';
			if (!config.ajaxUrl || !config.nonce) {
				return;
			}

			if (state.formController) {
				state.formController.abort();
			}

			const seq = ++state.formSeq;
			const controller = typeof AbortController === 'function' ? new AbortController() : null;
			state.formController = controller;

			const card = createEl('div', 'header-widget-options-card');
			const loadingEl = createEl('p', 'header-widget-loading', 'Loading widget options...');
			card.appendChild(loadingEl);
			optionsHost.appendChild(card);

			const body = new URLSearchParams({
				action: 'render_header_widget_form',
				nonce: config.nonce,
				widget_id: state.widgetId,
				instance: JSON.stringify(state.instance),
			});

			const fetchOpts = {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString(),
			};
			if (controller) {
				fetchOpts.signal = controller.signal;
			}

			window
				.fetch(config.ajaxUrl, fetchOpts)
				.then((r) => r.json())
				.then((res) => {
					if (seq !== state.formSeq) {
						return;
					}
					card.innerHTML = '';
					if (!res || !res.success || !res.data) {
						card.appendChild(createEl('p', 'header-widget-loading', 'Could not load options for this widget.'));
						return;
					}

					const formEl = createEl('form', 'header-widget-native-form');
					formEl.innerHTML = res.data.html || '';
					formEl.addEventListener('submit', (e) => e.preventDefault());

					const syncFormFields = (delayMs) => {
						if (state.sanitizeTimer) {
							window.clearTimeout(state.sanitizeTimer);
						}
						if (state.sanitizeController) {
							state.sanitizeController.abort();
						}

						const runSync = () => {
							const formData = new FormData(formEl);
							formData.set('action', 'sanitize_header_widget_instance');
							formData.set('nonce', config.nonce);
							formData.set('widget_id', state.widgetId);

							const sController = typeof AbortController === 'function' ? new AbortController() : null;
							state.sanitizeController = sController;

							const sOpts = {
								method: 'POST',
								credentials: 'same-origin',
								body: formData,
							};
							if (sController) {
								sOpts.signal = sController.signal;
							}

							window
								.fetch(config.ajaxUrl, sOpts)
								.then((r) => r.json())
								.then((sRes) => {
									if (sRes && sRes.success && sRes.data && sRes.data.widget_id === state.widgetId) {
										state.instance = sRes.data.instance || {};
										commitToCustomizer();
									}
								})
								.catch(() => {});
						};

						if (!delayMs) {
							runSync();
							return;
						}

						state.sanitizeTimer = window.setTimeout(runSync, delayMs);
					};

					formEl.addEventListener('input', () => syncFormFields(220));
					formEl.addEventListener('change', () => syncFormFields(0));
					card.appendChild(formEl);
				})
				.catch((err) => {
					if (seq !== state.formSeq || (err && err.name === 'AbortError')) {
						return;
					}
					card.innerHTML = '';
					card.appendChild(createEl('p', 'header-widget-loading', 'Could not load options for this widget.'));
				});
		}

		function renderActiveWidgetOptions() {
			updateWidgetDescription();

			if (!state.widgetId) {
				optionsHost.innerHTML = '';
				return;
			}

			if (state.widgetId === 'theme_collection_widget') {
				renderCollectionOptionsUI();
			} else {
				loadNativeWidgetOptionsForm();
			}
		}

		selectEl.addEventListener('change', () => {
			state.widgetId = selectEl.value || '';
			state.instance = {};
			state.colSearch = '';
			state.collections = preloadedCollections.slice();
			renderActiveWidgetOptions();
			commitToCustomizer();
		});

		renderActiveWidgetOptions();
	}

	api.controlConstructor.theme_header_widget_picker = api.Control.extend({
		ready: function () {
			initControlInstance(this);
		},
	});
})(window.wp && window.wp.customize);
