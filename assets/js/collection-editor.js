(function () {
	'use strict';

	const ICONS = {
		search: '<svg class="collection-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="6"></circle><path d="m20 20-4.2-4.2"></path></svg>',
		clear: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"></path></svg>',
		pinOutline: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 17v5"></path><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"></path></svg>',
		pinFilled: '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16 4a2 2 0 0 1 0 4v2.76a2 2 0 0 0 1.11 1.79l1.78.9A2 2 0 0 1 20 15.24V16a1 1 0 0 1-1 1h-6v5h-2v-5H5a1 1 0 0 1-1-1v-.76a2 2 0 0 1 1.11-1.79l1.78-.9A2 2 0 0 0 8 10.76V8a2 2 0 0 1 0-4h8Z"></path></svg>',
		remove: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"></path></svg>',
		plus: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>',
		edit: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path></svg>',
		collection: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect></svg>',
		widget: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M3 10h18M9 10v10"></path></svg>',
		externalLink: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>',
		trash: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"></path><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path></svg>',
		devices: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="14" height="11" rx="1.5"></rect><path d="M6 19h6M9 15v4"></path><rect x="16" y="9" width="6" height="11" rx="1.2"></rect><path d="M19 17.5h.01"></path></svg>',
		check: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"></path></svg>',
	};

	const SOURCE_TABS = [
		{ id: 'post', label: 'Posts', placeholder: 'Search posts...' },
		{ id: 'collection', label: 'Collections', placeholder: 'Search collections...' },
		{ id: 'sidebar', label: 'Widgets', placeholder: 'Search widgets...' },
	];

	const DEVICE_OPTIONS = [
		{ id: 'mobile', label: 'Mobile' },
		{ id: 'tablet', label: 'Tablet' },
		{ id: 'desktop', label: 'Desktop' },
	];

	const DEFAULT_DEVICE_IDS = DEVICE_OPTIONS.map((opt) => opt.id);

	function normalizeItemDevices(rawDevices) {
		if (!Array.isArray(rawDevices)) {
			return DEFAULT_DEVICE_IDS.slice();
		}
		const clean = [];
		DEFAULT_DEVICE_IDS.forEach((id) => {
			if (rawDevices.indexOf(id) !== -1) {
				clean.push(id);
			}
		});
		return clean;
	}

	function formatDeviceBadgeText(rawDevices) {
		const active = normalizeItemDevices(rawDevices);
		if (active.length === DEFAULT_DEVICE_IDS.length) {
			return '';
		}
		if (active.length === 0) {
			return 'Hidden';
		}
		const labels = active
			.map((id) => {
				const found = DEVICE_OPTIONS.find((opt) => opt.id === id);
				return found ? found.label : '';
			})
			.filter(Boolean);
		if (labels.length === 1) {
			return labels[0] + ' only';
		}
		return labels.join(' • ');
	}

	function emptyOverrideState() {
		return { title: '', imageId: 0, imageUrl: '', excerpt: '' };
	}

	function hasOverrideValues(ov) {
		return Boolean(ov && ((ov.title && ov.title.trim() !== '') || ov.imageId > 0 || (ov.excerpt && ov.excerpt.trim() !== '')));
	}

	/**
	 * Resolve effective headline, image, excerpt, and override scope using hierarchy:
	 * 1. Manual local override for this collection
	 * 2. Post-level global override (saved with "Apply to other collections")
	 * 3. Original post title, image, and excerpt
	 *
	 * @param {Object} item
	 * @return {Object}
	 */
	function resolvePostDisplay(item) {
		if (!item || item.type !== 'post') {
			return item;
		}

		const local = Object.assign(emptyOverrideState(), item.localOverride || {});
		const globalOv = item.clearGlobal ? emptyOverrideState() : Object.assign(emptyOverrideState(), item.globalOverride || {});
		const orig = Object.assign(emptyOverrideState(), item.original || {});

		const resolvedTitle = local.title || globalOv.title || orig.title || item.title || '';
		let resolvedImageId = 0;
		let resolvedImageUrl = '';

		if (local.imageId > 0 && local.imageUrl) {
			resolvedImageId = local.imageId;
			resolvedImageUrl = local.imageUrl;
		} else if (globalOv.imageId > 0 && globalOv.imageUrl) {
			resolvedImageId = globalOv.imageId;
			resolvedImageUrl = globalOv.imageUrl;
		} else {
			resolvedImageId = orig.imageId || 0;
			resolvedImageUrl = orig.imageUrl || '';
		}

		const resolvedExcerpt = local.excerpt || globalOv.excerpt || orig.excerpt || '';
		const hasLocal = hasOverrideValues(local);
		const hasGlobal = !item.clearGlobal && hasOverrideValues(globalOv);
		const scope = hasLocal ? 'local' : hasGlobal ? 'global' : 'original';

		return {
			title: resolvedTitle,
			imageId: resolvedImageId,
			thumbnail: resolvedImageUrl,
			excerpt: resolvedExcerpt,
			hasLocal: hasLocal,
			hasGlobal: hasGlobal,
			scope: scope,
		};
	}

	/**
	 * Rebuild item array keeping pinned items locked at their slot positions.
	 *
	 * @param {number} totalLength
	 * @param {Map<number, Object>} pinnedMap
	 * @param {Array<Object>} unpinnedStream
	 * @return {Array<Object>}
	 */
	function rebuildWithPinnedSlots(totalLength, pinnedMap, unpinnedStream) {
		const next = new Array(totalLength);
		let streamIndex = 0;

		for (let slot = 0; slot < totalLength; slot++) {
			if (pinnedMap.has(slot)) {
				next[slot] = pinnedMap.get(slot);
			} else {
				next[slot] = unpinnedStream[streamIndex++];
			}
		}

		return next;
	}

	/**
	 * Insert a new item (post, collection, or sidebar) at targetIndex while preserving pinned slots.
	 *
	 * @param {Array<Object>} items
	 * @param {Object} sourceItem
	 * @param {number} targetIndex
	 * @return {Array<Object>}
	 */
	function insertItemKeepingPinned(items, sourceItem, targetIndex) {
		const initialGlobalVer = sourceItem.globalOverride && sourceItem.globalOverride.version
			? Number(sourceItem.globalOverride.version)
			: Number(sourceItem.latestGlobalVersion || 0);
		const itemToInsert = Object.assign({}, sourceItem, {
			pinned: false,
			devices: normalizeItemDevices(sourceItem.devices),
			globalVersion: initialGlobalVer,
			localOverride: emptyOverrideState(),
			saveGlobal: false,
			updatePrevious: false,
			clearGlobal: false,
		});

		if (items.some((entry) => entry.key === itemToInsert.key)) {
			return items;
		}

		const pinnedMap = new Map();
		const unpinnedStream = [];
		let unpinnedBeforeTarget = 0;

		items.forEach((entry, idx) => {
			if (entry.pinned) {
				pinnedMap.set(idx, entry);
			} else {
				if (idx < targetIndex) {
					unpinnedBeforeTarget++;
				}
				unpinnedStream.push(entry);
			}
		});

		const insertAt = Math.max(0, Math.min(unpinnedBeforeTarget, unpinnedStream.length));
		unpinnedStream.splice(insertAt, 0, itemToInsert);

		return rebuildWithPinnedSlots(items.length + 1, pinnedMap, unpinnedStream);
	}

	/**
	 * Reorder an unpinned item to targetIndex while keeping every pinned item fixed at its slot.
	 *
	 * @param {Array<Object>} items
	 * @param {number} fromIndex
	 * @param {number} targetIndex
	 * @return {Array<Object>}
	 */
	function reorderKeepingPinned(items, fromIndex, targetIndex) {
		if (fromIndex < 0 || fromIndex >= items.length || items[fromIndex].pinned) {
			return items;
		}

		const movingItem = items[fromIndex];
		const pinnedMap = new Map();
		const unpinnedStream = [];
		let fromUnpinnedPos = -1;
		let targetUnpinnedPos = 0;

		items.forEach((entry, idx) => {
			if (entry.pinned) {
				pinnedMap.set(idx, entry);
			} else {
				if (idx === fromIndex) {
					fromUnpinnedPos = unpinnedStream.length;
				}
				if (idx < targetIndex) {
					targetUnpinnedPos++;
				}
				unpinnedStream.push(entry);
			}
		});

		if (fromUnpinnedPos === -1) {
			return items;
		}

		unpinnedStream.splice(fromUnpinnedPos, 1);
		let insertAt = targetUnpinnedPos;
		if (fromIndex < targetIndex) {
			insertAt--;
		}
		insertAt = Math.max(0, Math.min(insertAt, unpinnedStream.length));
		unpinnedStream.splice(insertAt, 0, movingItem);

		return rebuildWithPinnedSlots(items.length, pinnedMap, unpinnedStream);
	}

	/**
	 * Remove an item while preserving pinned positions across remaining slots.
	 *
	 * @param {Array<Object>} items
	 * @param {number} removeIndex
	 * @return {Array<Object>}
	 */
	function removeKeepingPinned(items, removeIndex) {
		const nextLength = items.length - 1;
		const preservedPinned = new Map();
		const overflowPinned = [];
		const unpinnedStream = [];

		items.forEach((entry, idx) => {
			if (idx === removeIndex) {
				return;
			}
			if (entry.pinned) {
				if (idx < nextLength) {
					preservedPinned.set(idx, entry);
				} else {
					overflowPinned.push(entry);
				}
			} else {
				unpinnedStream.push(entry);
			}
		});

		for (let slot = nextLength - 1; slot >= 0 && overflowPinned.length > 0; slot--) {
			if (!preservedPinned.has(slot)) {
				preservedPinned.set(slot, overflowPinned.pop());
			}
		}

		return rebuildWithPinnedSlots(nextLength, preservedPinned, unpinnedStream);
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

	function parseCuratorConfig(rootEl) {
		try {
			return JSON.parse(rootEl.getAttribute('data-config') || '{}');
		} catch (e) {
			return {};
		}
	}

	function syncTitleCanvasHeight() {
		const visualEditor = document.querySelector('.editor-visual-editor, .edit-post-visual-editor');
		const iframe = document.querySelector('iframe[name="editor-canvas"]');
		if (!visualEditor || !iframe) {
			return;
		}

		const applyMeasuredHeight = () => {
			try {
				const doc = iframe.contentDocument;
				if (!doc || !doc.body) {
					return;
				}
				const wrapper = doc.querySelector('.editor-styles-wrapper') || doc.body;
				const titleBlock = doc.querySelector('.editor-visual-editor__post-title-wrapper, .edit-post-visual-editor__post-title-wrapper');
				const measured = Math.ceil((wrapper || titleBlock).getBoundingClientRect().height);
				if (measured > 0) {
					const targetHeight = Math.max(76, measured + 2);
					visualEditor.style.setProperty('flex', '0 0 ' + targetHeight + 'px', 'important');
					visualEditor.style.setProperty('flex-basis', targetHeight + 'px', 'important');
					visualEditor.style.setProperty('min-height', targetHeight + 'px', 'important');
					visualEditor.style.setProperty('height', targetHeight + 'px', 'important');
					visualEditor.style.setProperty('max-height', targetHeight + 'px', 'important');
				}
			} catch (e) {}
		};

		const bindIframeObservers = () => {
			applyMeasuredHeight();
			try {
				const doc = iframe.contentDocument;
				if (!doc || !doc.body || doc.body.dataset.curatorTitleObserved === '1') {
					return;
				}
				doc.body.dataset.curatorTitleObserved = '1';
				if (typeof ResizeObserver === 'function') {
					const ro = new ResizeObserver(applyMeasuredHeight);
					ro.observe(doc.querySelector('.editor-styles-wrapper') || doc.body);
				}
				doc.body.addEventListener('input', applyMeasuredHeight);
			} catch (e) {}
		};

		if (iframe.dataset.curatorLoadBound !== '1') {
			iframe.dataset.curatorLoadBound = '1';
			iframe.addEventListener('load', bindIframeObservers);
		}
		bindIframeObservers();
	}

	function ensureMetaBoxesPaneOpen() {
		if (window.wp && window.wp.data && window.wp.data.dispatch) {
			try {
				window.wp.data.dispatch('core/preferences').set('core/edit-post', 'metaBoxesMainIsOpen', true);
			} catch (e) {}
		}
	}

	function initCollectionCurator() {
		ensureMetaBoxesPaneOpen();
		syncTitleCanvasHeight();
		const rootEl = document.getElementById('collection-curator-root');
		const stateField = document.getElementById('collection-items-input');
		const modeField = document.getElementById('collection-mode-input');
		const rulesField = document.getElementById('collection-auto-rules-input');
		if (!rootEl || !stateField || rootEl.dataset.initialized === '1') {
			return;
		}
		rootEl.dataset.initialized = '1';

		const config = parseCuratorConfig(rootEl);
		const initialQuery = config.initialQuery || {};
		const autoHelper = window.themeCollectionAutoPanel || null;

		const state = {
			collectionId: config.collectionId || 0,
			ajaxUrl: config.ajaxUrl || window.ajaxurl || '',
			nonce: config.nonce || '',
			mode: config.mode === 'auto' ? 'auto' : 'manual',
			autoRules: autoHelper ? autoHelper.cloneRules(config.autoRules) : (config.autoRules || {}),
			autoPreviewItems: Array.isArray(config.initialAutoPreview) ? config.initialAutoPreview.slice() : [],
			autoPreviewLoading: false,
			previewSeq: 0,
			previewTimer: null,
			previewController: null,
			sourceType: 'post',
			availableItems: Array.isArray(initialQuery.items) ? initialQuery.items.slice() : [],
			selectedItems: Array.isArray(config.selected) ? config.selected.slice() : [],
			page: initialQuery.page || 1,
			maxPages: initialQuery.maxPages || 1,
			total: initialQuery.total || 0,
			hasMore: Boolean(initialQuery.hasMore),
			search: '',
			loading: false,
			dragContext: null,
			highlightedKey: null,
			editingKey: null,
			deviceMenuKey: null,
			requestSeq: 0,
			activeController: null,
			searchTimer: null,
		};

		function clearPendingSearchDebounce() {
			if (state.searchTimer) {
				window.clearTimeout(state.searchTimer);
				state.searchTimer = null;
			}
		}

		// Build Left Panel (Add Items: Posts, Collections, Widgets)
		const leftPanel = createEl('section', 'collection-panel collection-panel-source');
		leftPanel.setAttribute('aria-label', 'Add Items');

		const leftHeader = createEl('div', 'collection-panel-header');
		const leftTitleRow = createEl('div', 'collection-panel-title-row');
		leftTitleRow.appendChild(createEl('h3', 'collection-panel-title', 'Add Items'));
		const availableBadge = createEl('span', 'collection-count-badge', String(state.total));
		leftTitleRow.appendChild(availableBadge);
		leftHeader.appendChild(leftTitleRow);
		leftHeader.appendChild(createEl('p', 'collection-panel-subtitle', 'Drag items or click Add.'));

		const tabBar = createEl('div', 'components-tab-panel__tabs collection-source-tabs');
		tabBar.setAttribute('role', 'tablist');
		const tabButtons = new Map();

		SOURCE_TABS.forEach((tabDef) => {
			const tabBtn = createEl(
				'button',
				'components-button components-tab-panel__tabs-item collection-source-tab' + (tabDef.id === state.sourceType ? ' is-active' : ''),
				tabDef.label
			);
			tabBtn.type = 'button';
			tabBtn.setAttribute('role', 'tab');
			tabBtn.setAttribute('aria-selected', tabDef.id === state.sourceType ? 'true' : 'false');
			tabBtn.addEventListener('click', () => {
				if (state.sourceType === tabDef.id) {
					return;
				}
				clearPendingSearchDebounce();
				state.sourceType = tabDef.id;
				state.search = '';
				searchInput.value = '';
				searchInput.placeholder = tabDef.placeholder;
				clearSearchBtn.hidden = true;

				tabButtons.forEach((btn, id) => {
					const active = id === state.sourceType;
					btn.classList.toggle('is-active', active);
					btn.setAttribute('aria-selected', active ? 'true' : 'false');
				});

				sidebarCreator.hidden = state.sourceType !== 'sidebar';
				fetchSourceItems(state.sourceType, '', 1, false);
			});
			tabButtons.set(tabDef.id, tabBtn);
			tabBar.appendChild(tabBtn);
		});
		leftHeader.appendChild(tabBar);

		const sidebarCreator = createEl('div', 'collection-sidebar-creator');
		sidebarCreator.hidden = true;
		let creatorFeedback = null;

		if (config.canManageSidebars) {
			const creatorRow = createEl('div', 'collection-sidebar-creator-row');
			const sidebarNameInput = createEl('input', 'collection-sidebar-name-input');
			sidebarNameInput.type = 'text';
			sidebarNameInput.placeholder = 'New custom widget name...';
			sidebarNameInput.setAttribute('aria-label', 'New custom widget name');

			const registerSidebarBtn = createEl('button', 'components-button is-secondary', 'Register Widget');
			registerSidebarBtn.type = 'button';

			creatorFeedback = createEl('p', 'collection-sidebar-feedback', '');
			creatorFeedback.hidden = true;

			const submitNewSidebar = () => {
				const rawName = sidebarNameInput.value.trim();
				if (!rawName) {
					creatorFeedback.textContent = 'Please enter a widget name.';
					creatorFeedback.className = 'collection-sidebar-feedback is-error';
					creatorFeedback.hidden = false;
					sidebarNameInput.focus();
					return;
				}
				registerSidebarBtn.disabled = true;
				creatorFeedback.hidden = true;

				const formBody = new URLSearchParams({
					action: 'create_custom_sidebar',
					nonce: state.nonce,
					name: rawName,
				});

				window
					.fetch(state.ajaxUrl, {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
						body: formBody.toString(),
					})
					.then((r) => r.json())
					.then((res) => {
						registerSidebarBtn.disabled = false;
						if (!res || !res.success || !res.data || !res.data.sidebar) {
							const msg = (res && res.data && res.data.message) ? res.data.message : 'Could not register widget.';
							creatorFeedback.textContent = msg;
							creatorFeedback.className = 'collection-sidebar-feedback is-error';
							creatorFeedback.hidden = false;
							return;
						}
						sidebarNameInput.value = '';
						creatorFeedback.textContent = 'Registered "' + res.data.sidebar.title + '". Add blocks in Appearance → Widgets.';
						creatorFeedback.className = 'collection-sidebar-feedback';
						creatorFeedback.hidden = false;
						fetchSourceItems('sidebar', state.search, 1, false);
					})
					.catch(() => {
						registerSidebarBtn.disabled = false;
						creatorFeedback.textContent = 'Could not register widget.';
						creatorFeedback.className = 'collection-sidebar-feedback is-error';
						creatorFeedback.hidden = false;
					});
			};

			registerSidebarBtn.addEventListener('click', submitNewSidebar);
			sidebarNameInput.addEventListener('keydown', (e) => {
				if (e.key === 'Enter') {
					e.preventDefault();
					submitNewSidebar();
				}
			});

			creatorRow.appendChild(sidebarNameInput);
			creatorRow.appendChild(registerSidebarBtn);
			sidebarCreator.appendChild(creatorRow);
			sidebarCreator.appendChild(creatorFeedback);
		}

		const creatorLinks = createEl('div', 'collection-sidebar-creator-links');
		creatorLinks.appendChild(createEl('span', '', 'Manage widget contents inside WordPress Widgets:'));
		const openWidgetsLink = createEl('a', 'components-button is-link collection-sidebar-edit-link');
		openWidgetsLink.href = config.widgetsUrl || 'widgets.php';
		openWidgetsLink.target = '_blank';
		openWidgetsLink.rel = 'noopener noreferrer';
		openWidgetsLink.innerHTML = '<span>Manage</span>' + ICONS.externalLink;
		openWidgetsLink.setAttribute('aria-label', 'Manage widgets in new tab');
		creatorLinks.appendChild(openWidgetsLink);
		sidebarCreator.appendChild(creatorLinks);
		leftHeader.appendChild(sidebarCreator);

		const searchWrap = createEl('div', 'collection-search-wrap');
		searchWrap.innerHTML = ICONS.search;
		const searchInput = createEl('input', 'collection-search-input');
		searchInput.type = 'search';
		searchInput.placeholder = SOURCE_TABS[0].placeholder;
		searchInput.setAttribute('aria-label', 'Search available items');

		const clearSearchBtn = createEl('button', 'components-button has-icon collection-search-clear');
		clearSearchBtn.type = 'button';
		clearSearchBtn.setAttribute('aria-label', 'Clear search');
		clearSearchBtn.innerHTML = ICONS.clear;
		clearSearchBtn.hidden = true;

		searchWrap.appendChild(searchInput);
		searchWrap.appendChild(clearSearchBtn);
		leftHeader.appendChild(searchWrap);

		const sourceList = createEl('div', 'collection-panel-body');

		const leftFooter = createEl('div', 'collection-panel-footer');
		const paginationStatus = createEl('span', 'collection-pagination-status', '');
		const loadMoreBtn = createEl('button', 'components-button is-secondary collection-load-more-btn', 'Load more');
		loadMoreBtn.type = 'button';
		leftFooter.appendChild(paginationStatus);
		leftFooter.appendChild(loadMoreBtn);

		leftPanel.appendChild(leftHeader);
		leftPanel.appendChild(sourceList);
		leftPanel.appendChild(leftFooter);

		// Build Right Panel (Collection Items)
		const rightPanel = createEl('section', 'collection-panel collection-panel-target');
		rightPanel.setAttribute('aria-label', 'Collection Items');

		const rightHeader = createEl('div', 'collection-panel-header');
		const rightTitleRow = createEl('div', 'collection-panel-title-row');
		const rightTitleEl = createEl('h3', 'collection-panel-title', 'Collection Items');
		rightTitleRow.appendChild(rightTitleEl);
		const selectedBadge = createEl('span', 'collection-count-badge', String(state.selectedItems.length));
		rightTitleRow.appendChild(selectedBadge);
		rightHeader.appendChild(rightTitleRow);
		const rightSubtitleEl = createEl(
			'p',
			'collection-panel-subtitle',
			'Drag to reorder, pin slots, or edit post details.'
		);
		rightHeader.appendChild(rightSubtitleEl);

		const targetList = createEl('div', 'collection-panel-body');
		rightPanel.appendChild(rightHeader);
		rightPanel.appendChild(targetList);

		const workspaceHeader = autoHelper
			? autoHelper.createWorkspaceHeader({
					ajaxUrl: state.ajaxUrl,
					nonce: state.nonce,
					labelMaps: config.autoRuleLabels || {},
					getMode: () => state.mode,
					getRules: () => state.autoRules,
					onModeChange: (nextMode) => {
						state.mode = nextMode === 'auto' ? 'auto' : 'manual';
						if (state.mode === 'auto') {
							state.selectedItems = state.selectedItems.map((entry, idx) =>
								entry.slot && Number(entry.slot) > 0 ? entry : Object.assign({}, entry, { slot: idx + 1 })
							);
						}
						syncHiddenField(true);
						syncModeChrome();
						if (state.mode === 'auto') {
							fetchAutoPreview();
						} else {
							renderTargetList();
							renderSourceList();
						}
					},
					onRulesChange: (nextRules) => {
						state.autoRules = nextRules;
						syncHiddenField(true);
						if (state.mode === 'auto') {
							scheduleAutoPreview(240);
						}
					},
					onRefreshPreview: () => {
						if (state.mode === 'auto') {
							fetchAutoPreview();
						}
					},
			  })
			: null;

		if (workspaceHeader) {
			rootEl.appendChild(workspaceHeader.el);
		}
		rootEl.appendChild(leftPanel);
		rootEl.appendChild(rightPanel);

		function getAutoPreviewStatusText() {
			if (state.mode !== 'auto') {
				return '';
			}
			if (state.autoPreviewLoading) {
				return 'Loading preview...';
			}
			const autoCount = state.autoPreviewItems.filter((entry) => entry.origin !== 'manual').length;
			const manualCount = state.autoPreviewItems.filter((entry) => entry.origin === 'manual').length;
			return autoCount + ' auto • ' + manualCount + ' manual';
		}

		function syncModeChrome() {
			const isAuto = state.mode === 'auto';
			rightTitleEl.textContent = isAuto ? 'Live Feed Preview (Auto + Manual)' : 'Collection Items';
			rightSubtitleEl.textContent = isAuto
				? 'Set Slot # or drag manual posts & widgets into any position. Manual posts are omitted from auto.'
				: 'Drag to reorder, pin slots, or edit post details.';
			if (workspaceHeader) {
				workspaceHeader.sync(state.mode, getAutoPreviewStatusText(), state.autoPreviewLoading);
			}
		}

		function buildSerializedItems() {
			return state.selectedItems.map((entry) => {
				const devices = normalizeItemDevices(entry.devices);
				const slotVal = entry.slot && Number(entry.slot) > 0 ? Math.floor(Number(entry.slot)) : 0;

				if (entry.type === 'sidebar') {
					const outSidebar = {
						type: 'sidebar',
						sidebar_id: entry.sidebarId,
						pinned: Boolean(entry.pinned),
						devices: devices,
					};
					if (slotVal > 0) {
						outSidebar.slot = slotVal;
					}
					return outSidebar;
				}

				if (entry.type === 'widget') {
					const serializedWidget = {
						type: 'widget',
						widget_id: entry.widgetId,
						instance_id: entry.instanceId,
						pinned: Boolean(entry.pinned),
						devices: devices,
					};
					if (slotVal > 0) {
						serializedWidget.slot = slotVal;
					}
					if (typeof entry.content === 'string' && entry.content !== '') {
						serializedWidget.content = entry.content;
					}
					if (entry.label) {
						serializedWidget.label = String(entry.label);
					}
					if (entry.legacyId) {
						serializedWidget.legacy_id = String(entry.legacyId);
					}
					if (entry.instance && typeof entry.instance === 'object' && Object.keys(entry.instance).length > 0) {
						serializedWidget.instance = entry.instance;
					}
					return serializedWidget;
				}

				if (entry.type === 'collection') {
					const outCol = {
						type: 'collection',
						id: entry.id,
						pinned: Boolean(entry.pinned),
						devices: devices,
					};
					if (slotVal > 0) {
						outCol.slot = slotVal;
					}
					return outCol;
				}

				const local = Object.assign(emptyOverrideState(), entry.localOverride || {});
				const serialized = {
					type: 'post',
					id: entry.id,
					pinned: Boolean(entry.pinned),
					devices: devices,
					global_version: typeof entry.globalVersion === 'number' ? entry.globalVersion : Number(entry.latestGlobalVersion || 0),
				};
				if (slotVal > 0) {
					serialized.slot = slotVal;
				}

				if (hasOverrideValues(local)) {
					serialized.override = {
						title: local.title,
						image_id: local.imageId || 0,
						excerpt: local.excerpt,
					};
					if (entry.saveGlobal) {
						serialized.save_global = true;
						if (entry.updatePrevious) {
							serialized.update_previous = true;
						}
					}
				}
				if (entry.clearGlobal) {
					serialized.clear_global = true;
				}

				return serialized;
			});
		}

		function syncHiddenField(markDirty) {
			const payload = buildSerializedItems();
			stateField.value = JSON.stringify(payload);
			if (modeField) {
				modeField.value = state.mode;
			}
			if (rulesField) {
				rulesField.value = JSON.stringify(state.autoRules);
			}

			if (markDirty) {
				stateField.dispatchEvent(new Event('input', { bubbles: true }));
				stateField.dispatchEvent(new Event('change', { bubbles: true }));
			}
		}

		function scheduleAutoPreview(delayMs) {
			if (state.previewTimer) {
				window.clearTimeout(state.previewTimer);
			}
			state.previewTimer = window.setTimeout(() => {
				state.previewTimer = null;
				fetchAutoPreview();
			}, typeof delayMs === 'number' ? delayMs : 150);
		}

		function fetchAutoPreview() {
			if (!state.ajaxUrl || !state.nonce || state.mode !== 'auto') {
				return;
			}
			if (state.previewController) {
				state.previewController.abort();
			}
			const seq = ++state.previewSeq;
			const controller = typeof AbortController === 'function' ? new AbortController() : null;
			state.previewController = controller;
			state.autoPreviewLoading = true;
			syncModeChrome();

			const body = new URLSearchParams({
				action: 'preview_collection_auto_items',
				nonce: state.nonce,
				collection_id: String(state.collectionId),
				rules: JSON.stringify(state.autoRules),
				manual_items: JSON.stringify(buildSerializedItems()),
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
				.fetch(state.ajaxUrl, fetchOpts)
				.then((r) => r.json())
				.then((res) => {
					if (seq !== state.previewSeq) {
						return;
					}
					state.previewController = null;
					state.autoPreviewLoading = false;
					if (res && res.success && res.data && Array.isArray(res.data.items)) {
						state.autoPreviewItems = res.data.items;
					}
					syncModeChrome();
					renderTargetList();
					renderSourceList();
				})
				.catch((err) => {
					if (seq !== state.previewSeq || (err && err.name === 'AbortError')) {
						return;
					}
					state.previewController = null;
					state.autoPreviewLoading = false;
					syncModeChrome();
				});
		}

		// Sync client state after Gutenberg completes metabox save so versioned Global overrides stay accurate
		if (window.wp && window.wp.data && window.wp.data.subscribe) {
			let wasSavingMetaBoxes = false;
			window.wp.data.subscribe(() => {
				try {
					const selectEditPost = window.wp.data.select('core/edit-post');
					const isSaving = selectEditPost && selectEditPost.isSavingMetaBoxes ? selectEditPost.isSavingMetaBoxes() : false;
					if (wasSavingMetaBoxes && !isSaving) {
						const updatedGlobals = new Map();
						state.selectedItems = state.selectedItems.map((entry) => {
							if (entry.type !== 'post') {
								return entry;
							}
							if (entry.clearGlobal) {
								const nextGlobal = Object.assign(emptyOverrideState(), { version: 0 });
								updatedGlobals.set(entry.id, { version: 0, override: nextGlobal });
								return Object.assign({}, entry, {
									globalVersion: 0,
									latestGlobalVersion: 0,
									globalOverride: nextGlobal,
									clearGlobal: false,
								});
							}
							if (entry.saveGlobal && hasOverrideValues(entry.localOverride)) {
								const curGlobal = Object.assign(emptyOverrideState(), entry.globalOverride || {});
								const local = Object.assign(emptyOverrideState(), entry.localOverride || {});
								const nextVer = Math.max(entry.globalVersion || 0, entry.latestGlobalVersion || 0) + 1;
								const mergedGlobal = {
									version: nextVer,
									title: local.title || curGlobal.title || '',
									imageId: local.imageId || curGlobal.imageId || 0,
									imageUrl: (local.imageId ? local.imageUrl : curGlobal.imageUrl) || '',
									excerpt: local.excerpt || curGlobal.excerpt || '',
								};
								updatedGlobals.set(entry.id, { version: nextVer, override: mergedGlobal });
								return Object.assign({}, entry, {
									globalVersion: nextVer,
									latestGlobalVersion: nextVer,
									globalOverride: mergedGlobal,
									localOverride: emptyOverrideState(),
									saveGlobal: false,
									updatePrevious: false,
								});
							}
							return entry;
						});
						if (updatedGlobals.size > 0) {
							state.availableItems = state.availableItems.map((avail) => {
								if (avail.type === 'post' && updatedGlobals.has(avail.id)) {
									const info = updatedGlobals.get(avail.id);
									return Object.assign({}, avail, {
										globalVersion: info.version,
										latestGlobalVersion: info.version,
										globalOverride: info.override,
										clearGlobal: false,
									});
								}
								return avail;
							});
							syncHiddenField(false);
							renderTargetList();
							renderSourceList();
						}
					}
					wasSavingMetaBoxes = isSaving;
				} catch (e) {}
			});
		}

		function highlightSelectedKey(itemKey) {
			state.highlightedKey = itemKey;
			renderTargetList();
			window.setTimeout(() => {
				if (state.highlightedKey === itemKey) {
					state.highlightedKey = null;
					renderTargetList();
				}
			}, 900);
		}

		function createItemVisualEl(item, thumbOverrideUrl) {
			const thumb = typeof thumbOverrideUrl === 'string' ? thumbOverrideUrl : item.thumbnail;
			if (thumb) {
				const img = createEl('img', 'collection-thumb');
				img.src = thumb;
				img.alt = '';
				img.loading = 'lazy';
				img.draggable = false;
				return img;
			}

			if (item.type === 'collection') {
				const glyph = createEl('span', 'collection-type-glyph is-collection');
				glyph.innerHTML = ICONS.collection;
				return glyph;
			}

			if (item.type === 'sidebar' || item.type === 'widget') {
				const glyph = createEl('span', 'collection-type-glyph is-sidebar');
				glyph.innerHTML = ICONS.widget;
				return glyph;
			}

			return null;
		}

		function createItemInfoEl(item, options) {
			const opts = options || {};
			const info = createEl('div', 'collection-card-info');
			const heading = createEl('div', 'collection-card-heading');
			const displayTitle = opts.title || item.title;
			heading.appendChild(createEl('p', 'collection-card-title', displayTitle));

			if (item.type === 'collection') {
				heading.appendChild(createEl('span', 'collection-type-pill is-collection', item.badge || 'Collection'));
			} else if (item.type === 'sidebar') {
				heading.appendChild(createEl('span', 'collection-type-pill is-sidebar', item.badge || 'Widget'));
			} else if (item.type === 'widget') {
				heading.appendChild(createEl('span', 'collection-type-pill is-widget', item.badge || 'Widget'));
			} else if (opts.overrideScope === 'local') {
				heading.appendChild(createEl('span', 'collection-type-pill is-override-local', 'Custom'));
			} else if (opts.overrideScope === 'global') {
				heading.appendChild(createEl('span', 'collection-type-pill is-override-global', 'Global'));
			}

			if (opts.origin === 'auto') {
				heading.appendChild(createEl('span', 'collection-type-pill is-origin-auto', 'Auto'));
			} else if (opts.origin === 'manual') {
				heading.appendChild(createEl('span', 'collection-type-pill is-origin-manual', 'Manual'));
			}

			if (opts.deviceBadge) {
				heading.appendChild(
					createEl(
						'span',
						'collection-type-pill is-device-vis' + (opts.deviceBadge === 'Hidden' ? ' is-device-hidden' : ''),
						opts.deviceBadge
					)
				);
			}

			info.appendChild(heading);
			if (item.meta) {
				info.appendChild(createEl('div', 'collection-card-meta', item.meta));
			}
			return info;
		}

		function clearDropIndicators() {
			targetList.classList.remove('is-drag-over');
			targetList.querySelectorAll('.collection-card').forEach((card) => {
				card.classList.remove('is-drop-before', 'is-drop-after');
			});
			const emptyEl = targetList.querySelector('.collection-empty-state');
			if (emptyEl) {
				emptyEl.classList.remove('is-drop-ready');
			}
		}

		function resolveCardTargetIndex(cardEl, clientY, cardIndex) {
			const rect = cardEl.getBoundingClientRect();
			const isAfter = clientY > rect.top + rect.height / 2;
			return {
				isAfter: isAfter,
				targetIndex: isAfter ? cardIndex + 1 : cardIndex,
			};
		}

		function openWordPressMediaPicker(currentAttachmentId, onSelectAttachment) {
			if (!window.wp || !window.wp.media) {
				return;
			}
			const frame = window.wp.media({
				title: 'Featured Image',
				library: { type: 'image' },
				button: { text: 'Set featured image' },
				multiple: false,
			});

			frame.on('open', () => {
				if (currentAttachmentId > 0 && window.wp.media.attachment) {
					const selection = frame.state().get('selection');
					const attachment = window.wp.media.attachment(currentAttachmentId);
					attachment.fetch();
					selection.add(attachment ? [attachment] : []);
				}
			});

			frame.on('select', () => {
				const selected = frame.state().get('selection').first();
				if (!selected) {
					return;
				}
				const data = selected.toJSON();
				const previewUrl =
					(data.sizes && data.sizes.medium_large && data.sizes.medium_large.url) ||
					(data.sizes && data.sizes.large && data.sizes.large.url) ||
					(data.sizes && data.sizes.medium && data.sizes.medium.url) ||
					data.url ||
					'';
				onSelectAttachment({
					id: Number(data.id) || 0,
					url: previewUrl,
				});
			});

			frame.open();
		}

		function updatePostOverrideItem(index, updater) {
			state.selectedItems = state.selectedItems.map((entry, idx) => {
				if (idx !== index) {
					return entry;
				}
				return updater(Object.assign({}, entry));
			});
			syncHiddenField(true);
		}

		function updateCardSummaryHeader(card, item) {
			const resolved = resolvePostDisplay(item);
			const mainRow = card.querySelector('.collection-card-main');
			if (!mainRow) {
				return;
			}
			const oldVisual = mainRow.querySelector('.collection-thumb');
			if (oldVisual) {
				oldVisual.remove();
			}
			const info = mainRow.querySelector('.collection-card-info');
			if (resolved.thumbnail) {
				const newThumb = createItemVisualEl(item, resolved.thumbnail);
				if (newThumb && info) {
					mainRow.insertBefore(newThumb, info);
				}
			}
			if (info) {
				const newInfo = createItemInfoEl(item, {
					title: resolved.title,
					overrideScope: resolved.scope,
					deviceBadge: formatDeviceBadgeText(item.devices),
					origin: state.mode === 'auto' ? (item.origin === 'auto' ? 'auto' : 'manual') : '',
				});
				mainRow.replaceChild(newInfo, info);
			}
		}

		function buildDeviceVisibilityAction(item, index, card) {
			const wrap = createEl('div', 'collection-device-dropdown');
			const isOpen = state.deviceMenuKey === item.key;
			const badgeText = formatDeviceBadgeText(item.devices);
			const isFiltered = badgeText !== '';

			const triggerBtn = createEl(
				'button',
				'components-button has-icon collection-btn-devices' + (isOpen || isFiltered ? ' is-pressed' : '')
			);
			triggerBtn.type = 'button';
			triggerBtn.innerHTML = ICONS.devices;
			triggerBtn.title = isFiltered ? 'Visible on: ' + badgeText : 'Viewport visibility (All devices)';
			triggerBtn.setAttribute('aria-haspopup', 'true');
			triggerBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
			triggerBtn.setAttribute('aria-label', triggerBtn.title);
			triggerBtn.addEventListener('click', (evt) => {
				evt.stopPropagation();
				state.deviceMenuKey = isOpen ? null : item.key;
				renderTargetList();
			});
			wrap.appendChild(triggerBtn);

			if (!isOpen) {
				return wrap;
			}

			const popover = createEl('div', 'components-popover components-dropdown__content collection-device-popover');
			popover.setAttribute('role', 'dialog');
			popover.setAttribute('aria-label', 'Display on devices');
			popover.addEventListener('click', (evt) => {
				evt.stopPropagation();
			});
			popover.addEventListener('mousedown', (evt) => {
				evt.stopPropagation();
			});

			const content = createEl('div', 'components-popover__content');
			const group = createEl('div', 'components-menu-group');
			group.appendChild(createEl('div', 'components-menu-group__label', 'Show on'));

			const syncTriggerChrome = (updatedItem) => {
				const nextBadge = formatDeviceBadgeText(updatedItem.devices);
				const nextFiltered = nextBadge !== '';
				const nextTitle = nextFiltered ? 'Visible on: ' + nextBadge : 'Viewport visibility (All devices)';
				triggerBtn.title = nextTitle;
				triggerBtn.setAttribute('aria-label', nextTitle);
				triggerBtn.classList.toggle('is-pressed', true);
			};

			const activeDevices = normalizeItemDevices(item.devices);
			DEVICE_OPTIONS.forEach((opt) => {
				const isChecked = activeDevices.indexOf(opt.id) !== -1;
				const itemBtn = createEl(
					'button',
					'components-button components-menu-item__button collection-device-menu-item'
				);
				itemBtn.type = 'button';
				itemBtn.setAttribute('role', 'menuitemcheckbox');
				itemBtn.setAttribute('aria-checked', isChecked ? 'true' : 'false');

				const textCol = createEl('span', 'components-menu-item__item collection-device-menu-label');
				textCol.appendChild(createEl('span', 'collection-device-menu-title', opt.label));

				const checkSlot = createEl('span', 'collection-device-menu-check');
				if (isChecked) {
					checkSlot.innerHTML = ICONS.check;
				}

				itemBtn.appendChild(textCol);
				itemBtn.appendChild(checkSlot);

				itemBtn.addEventListener('click', (evt) => {
					evt.preventDefault();
					let nextChecked = false;
					updatePostOverrideItem(index, (copy) => {
						const cur = normalizeItemDevices(copy.devices);
						if (cur.indexOf(opt.id) !== -1) {
							copy.devices = cur.filter((dev) => dev !== opt.id);
							nextChecked = false;
						} else {
							cur.push(opt.id);
							copy.devices = normalizeItemDevices(cur);
							nextChecked = true;
						}
						return copy;
					});

					itemBtn.setAttribute('aria-checked', nextChecked ? 'true' : 'false');
					checkSlot.innerHTML = nextChecked ? ICONS.check : '';

					const updatedItem = state.selectedItems[index];
					if (updatedItem) {
						syncTriggerChrome(updatedItem);
						updateCardSummaryHeader(card, updatedItem);
					}
				});

				group.appendChild(itemBtn);
			});

			content.appendChild(group);
			popover.appendChild(content);
			wrap.appendChild(popover);
			return wrap;
		}

		function buildOverrideDrawer(item, index, card) {
			const resolved = resolvePostDisplay(item);
			const local = Object.assign(emptyOverrideState(), item.localOverride || {});
			const globalOv = Object.assign(emptyOverrideState(), item.globalOverride || {});
			const orig = Object.assign(emptyOverrideState(), item.original || {});

			const drawer = createEl('div', 'collection-override-drawer');

			// Status banner clarifying active source cleanly
			function getBannerText(currentItem) {
				const curResolved = resolvePostDisplay(currentItem);
				if (curResolved.scope === 'local') {
					return 'Custom for this collection';
				}
				if (curResolved.scope === 'global') {
					return 'Using shared collection content';
				}
				return 'Using original post';
			}

			const banner = createEl('div', 'collection-override-banner');
			const bannerSpan = createEl('span', '', getBannerText(item));
			banner.appendChild(bannerSpan);
			drawer.appendChild(banner);

			let resetLocalBtn = null;
			let globalSyncGroup = null;
			let globalCheckbox = null;
			let prevSwitchRow = null;
			let toggleWrap = null;
			let toggleInput = null;
			let toggleHelp = null;
			function syncDrawerChrome(currentItem) {
				let activeItem = currentItem;
				const isModified = hasOverrideValues(activeItem.localOverride);
				bannerSpan.textContent = getBannerText(activeItem);
				if (resetLocalBtn) {
					resetLocalBtn.hidden = !isModified;
				}
				if (!isModified && (activeItem.saveGlobal || activeItem.updatePrevious)) {
					updatePostOverrideItem(index, (copy) => {
						copy.saveGlobal = false;
						copy.updatePrevious = false;
						return copy;
					});
					activeItem = state.selectedItems[index];
				}
				if (globalCheckbox) {
					globalCheckbox.checked = Boolean(activeItem.saveGlobal);
				}
				if (toggleWrap && toggleInput && toggleHelp) {
					const isPrevOn = Boolean(activeItem.updatePrevious);
					toggleWrap.classList.toggle('is-checked', isPrevOn);
					toggleInput.checked = isPrevOn;
					toggleInput.setAttribute('aria-checked', isPrevOn ? 'true' : 'false');
					toggleHelp.textContent = isPrevOn
						? 'Previous collections without custom edits will update to this override.'
						: 'Previous collections keep their earlier content; new collections will use this update.';
				}
				if (globalSyncGroup) {
					globalSyncGroup.hidden = !isModified;
				}
				if (prevSwitchRow) {
					const hasEarlierPlacements =
						Number(activeItem.latestGlobalVersion || 0) > 0 ||
						Number(activeItem.otherCollectionCount || 0) > 0 ||
						hasOverrideValues(activeItem.globalOverride);
					prevSwitchRow.hidden = !(isModified && activeItem.saveGlobal && hasEarlierPlacements);
				}
			}

			// Headline
			const titleField = createEl('div', 'collection-override-field');
			const titleLabel = createEl('label', 'collection-override-label', 'Headline');
			const titleInput = createEl('input', 'collection-override-input');
			titleInput.type = 'text';
			titleInput.value = local.title;
			titleInput.placeholder = (item.clearGlobal ? orig.title : globalOv.title || orig.title) || 'Enter headline...';
			titleInput.addEventListener('input', () => {
				updatePostOverrideItem(index, (copy) => {
					const nextLocal = Object.assign(emptyOverrideState(), copy.localOverride || {});
					nextLocal.title = titleInput.value;
					copy.localOverride = nextLocal;
					return copy;
				});
				const updated = state.selectedItems[index];
				updateCardSummaryHeader(card, updated);
				syncDrawerChrome(updated);
			});
			titleField.appendChild(titleLabel);
			titleField.appendChild(titleInput);
			drawer.appendChild(titleField);

			// Featured Image (matches native WordPress Block Editor Featured Image UI & behavior)
			const imageField = createEl('div', 'collection-override-field collection-featured-image');
			imageField.appendChild(createEl('span', 'collection-override-label', 'Featured Image'));

			const activeImageId = local.imageId > 0 ? local.imageId : item.clearGlobal ? orig.imageId : globalOv.imageId || orig.imageId;
			const activeImageUrl = local.imageUrl || (item.clearGlobal ? orig.imageUrl : globalOv.imageUrl || orig.imageUrl);
			const imageContainer = createEl('div', 'collection-featured-image__container');

			const pickAndSetImage = () => {
				openWordPressMediaPicker(activeImageId, (attachment) => {
					updatePostOverrideItem(index, (copy) => {
						const nextLocal = Object.assign(emptyOverrideState(), copy.localOverride || {});
						nextLocal.imageId = attachment.id;
						nextLocal.imageUrl = attachment.url;
						copy.localOverride = nextLocal;
						return copy;
					});
					renderTargetList();
				});
			};

			if (activeImageUrl) {
				const previewBtn = createEl('button', 'collection-featured-image__preview');
				previewBtn.type = 'button';
				previewBtn.setAttribute('aria-label', 'Replace featured image');
				const previewImg = createEl('img', 'collection-featured-image__preview-img');
				previewImg.src = activeImageUrl;
				previewImg.alt = '';
				previewImg.draggable = false;
				previewBtn.appendChild(previewImg);
				previewBtn.addEventListener('click', pickAndSetImage);
				imageContainer.appendChild(previewBtn);

				const overlayActions = createEl('div', 'collection-featured-image__actions');
				const replaceBtn = createEl('button', 'collection-featured-image__action', 'Replace');
				replaceBtn.type = 'button';
				replaceBtn.addEventListener('click', pickAndSetImage);
				overlayActions.appendChild(replaceBtn);

				if (local.imageId > 0) {
					const removeImgBtn = createEl('button', 'collection-featured-image__action is-remove', 'Remove');
					removeImgBtn.type = 'button';
					removeImgBtn.addEventListener('click', () => {
						updatePostOverrideItem(index, (copy) => {
							const nextLocal = Object.assign(emptyOverrideState(), copy.localOverride || {});
							nextLocal.imageId = 0;
							nextLocal.imageUrl = '';
							copy.localOverride = nextLocal;
							return copy;
						});
						renderTargetList();
					});
					overlayActions.appendChild(removeImgBtn);
				}

				imageContainer.appendChild(overlayActions);
			} else {
				const toggleBtn = createEl('button', 'collection-featured-image__toggle', 'Set featured image');
				toggleBtn.type = 'button';
				toggleBtn.addEventListener('click', pickAndSetImage);
				imageContainer.appendChild(toggleBtn);
			}

			imageField.appendChild(imageContainer);
			drawer.appendChild(imageField);

			// Excerpt
			const excerptField = createEl('div', 'collection-override-field');
			const excerptLabel = createEl('label', 'collection-override-label', 'Excerpt');
			const excerptInput = createEl('textarea', 'collection-override-textarea');
			excerptInput.rows = 2;
			excerptInput.value = local.excerpt;
			excerptInput.placeholder = (item.clearGlobal ? orig.excerpt : globalOv.excerpt || orig.excerpt) || 'Enter excerpt...';
			excerptInput.addEventListener('input', () => {
				updatePostOverrideItem(index, (copy) => {
					const nextLocal = Object.assign(emptyOverrideState(), copy.localOverride || {});
					nextLocal.excerpt = excerptInput.value;
					copy.localOverride = nextLocal;
					return copy;
				});
				const updated = state.selectedItems[index];
				updateCardSummaryHeader(card, updated);
				syncDrawerChrome(updated);
			});
			excerptField.appendChild(excerptLabel);
			excerptField.appendChild(excerptInput);
			drawer.appendChild(excerptField);

			// Save for other collections too (visible ONLY when content has been modified)
			const hasModified = hasOverrideValues(local);
			const hasPriorOrOtherCollections =
				Number(item.latestGlobalVersion || 0) > 0 ||
				Number(item.otherCollectionCount || 0) > 0 ||
				hasOverrideValues(globalOv);

			globalSyncGroup = createEl('div', 'collection-global-sync-group');
			globalSyncGroup.hidden = !hasModified;

			const checkRow = createEl('label', 'collection-override-checkbox-row');
			globalCheckbox = createEl('input');
			globalCheckbox.type = 'checkbox';
			globalCheckbox.checked = Boolean(item.saveGlobal);
			globalCheckbox.addEventListener('change', () => {
				updatePostOverrideItem(index, (copy) => {
					copy.saveGlobal = globalCheckbox.checked;
					if (globalCheckbox.checked) {
						copy.clearGlobal = false;
					} else {
						copy.updatePrevious = false;
					}
					return copy;
				});
				renderTargetList();
			});

			const checkTextWrap = createEl('span', 'collection-override-checkbox-text', 'Save for other collections too');
			checkTextWrap.appendChild(
				createEl(
					'span',
					'collection-override-checkbox-help',
					'Shared for future placements unless overridden locally.'
				)
			);
			checkRow.appendChild(globalCheckbox);
			checkRow.appendChild(checkTextWrap);
			globalSyncGroup.appendChild(checkRow);

			// Switch asking whether previous collections should also update to this override
			prevSwitchRow = createEl('label', 'collection-toggle-row');
			prevSwitchRow.hidden = !(hasModified && item.saveGlobal && hasPriorOrOtherCollections);

			toggleWrap = createEl(
				'span',
				'components-form-toggle' + (item.updatePrevious ? ' is-checked' : '')
			);
			toggleInput = createEl('input', 'components-form-toggle__input');
			toggleInput.type = 'checkbox';
			toggleInput.setAttribute('role', 'switch');
			toggleInput.checked = Boolean(item.updatePrevious);
			toggleInput.setAttribute('aria-checked', item.updatePrevious ? 'true' : 'false');
			toggleInput.setAttribute('aria-label', 'Update previous collections too');
			toggleInput.addEventListener('change', () => {
				updatePostOverrideItem(index, (copy) => {
					copy.updatePrevious = toggleInput.checked;
					return copy;
				});
				renderTargetList();
			});

			toggleWrap.appendChild(toggleInput);
			toggleWrap.appendChild(createEl('span', 'components-form-toggle__track'));
			toggleWrap.appendChild(createEl('span', 'components-form-toggle__thumb'));

			const toggleTextWrap = createEl('span', 'collection-override-checkbox-text', 'Update previous collections too');
			toggleHelp = createEl(
				'span',
				'collection-override-checkbox-help',
				item.updatePrevious
					? 'Previous collections without custom edits will update to this override.'
					: 'Previous collections keep their earlier content; new collections will use this update.'
			);
			toggleTextWrap.appendChild(toggleHelp);

			prevSwitchRow.appendChild(toggleWrap);
			prevSwitchRow.appendChild(toggleTextWrap);
			globalSyncGroup.appendChild(prevSwitchRow);
			drawer.appendChild(globalSyncGroup);

			// Footer actions
			const footer = createEl('div', 'collection-override-footer');
			const leftActions = createEl('div', 'collection-override-footer-left');

			resetLocalBtn = createEl('button', 'components-button is-tertiary is-destructive', 'Reset');
			resetLocalBtn.type = 'button';
			resetLocalBtn.hidden = !hasModified;
			resetLocalBtn.addEventListener('click', () => {
				updatePostOverrideItem(index, (copy) => {
					copy.localOverride = emptyOverrideState();
					copy.saveGlobal = false;
					copy.updatePrevious = false;
					return copy;
				});
				renderTargetList();
			});
			leftActions.appendChild(resetLocalBtn);

			if (!item.clearGlobal && hasOverrideValues(globalOv)) {
				const clearGlobalBtn = createEl('button', 'components-button is-tertiary is-destructive', 'Clear global');
				clearGlobalBtn.type = 'button';
				clearGlobalBtn.addEventListener('click', () => {
					updatePostOverrideItem(index, (copy) => {
						copy.clearGlobal = true;
						copy.saveGlobal = false;
						return copy;
					});
					renderTargetList();
				});
				leftActions.appendChild(clearGlobalBtn);
			}

			const doneBtn = createEl('button', 'components-button is-secondary', 'Done');
			doneBtn.type = 'button';
			doneBtn.addEventListener('click', () => {
				state.editingKey = null;
				renderTargetList();
			});

			footer.appendChild(leftActions);
			footer.appendChild(doneBtn);
			drawer.appendChild(footer);

			return drawer;
		}

		function renderSourceList() {
			const selectedKeys = new Set(state.selectedItems.map((entry) => entry.key));
			sourceList.innerHTML = '';

			availableBadge.textContent = String(state.total);
			const unitLabel =
				state.sourceType === 'collection'
					? 'collections'
					: state.sourceType === 'sidebar'
						? 'widgets'
						: 'posts';
			paginationStatus.textContent =
				state.total > 0
					? 'Showing ' + state.availableItems.length + ' of ' + state.total + ' ' + unitLabel
					: '0 ' + unitLabel;

			loadMoreBtn.hidden = !state.hasMore;
			loadMoreBtn.disabled = state.loading;
			loadMoreBtn.textContent = state.loading ? 'Loading...' : 'Load more';

			if (state.availableItems.length === 0) {
				const emptyMsg = state.search
					? 'No ' + unitLabel + ' matched "' + state.search + '".'
					: 'No ' + unitLabel + ' found yet.';
				sourceList.appendChild(createEl('div', 'collection-empty-state', emptyMsg));
				return;
			}

			state.availableItems.forEach((item) => {
				const isAdded = selectedKeys.has(item.key);
				const resolved = item.type === 'post' ? resolvePostDisplay(item) : { title: item.title, thumbnail: item.thumbnail, scope: 'original' };

				const card = createEl('div', 'collection-card' + (isAdded ? ' is-added' : ''));
				card.draggable = !isAdded;
				card.dataset.itemKey = item.key;

				const mainRow = createEl('div', 'collection-card-main');

				const visual = createItemVisualEl(item, resolved.thumbnail);
				if (visual) {
					mainRow.appendChild(visual);
				}

				mainRow.appendChild(
					createItemInfoEl(item, {
						title: resolved.title,
						overrideScope: resolved.scope,
					})
				);

				const actions = createEl('div', 'collection-card-actions');
				if (item.type === 'sidebar') {
					const manageWidgetsLink = createEl('a', 'components-button is-tertiary collection-manage-widget-link');
					manageWidgetsLink.href = item.widgetsUrl || config.widgetsUrl || 'widgets.php';
					manageWidgetsLink.target = '_blank';
					manageWidgetsLink.rel = 'noopener noreferrer';
					manageWidgetsLink.innerHTML = '<span>Manage</span>' + ICONS.externalLink;
					manageWidgetsLink.title = 'Manage widgets in Appearance → Widgets (opens in new tab)';
					manageWidgetsLink.setAttribute('aria-label', 'Manage ' + resolved.title + ' in new tab');
					actions.appendChild(manageWidgetsLink);

					if (item.isCustom && config.canManageSidebars) {
						const deleteWidgetBtn = createEl('button', 'components-button has-icon is-destructive collection-delete-widget-btn');
						deleteWidgetBtn.type = 'button';
						deleteWidgetBtn.innerHTML = ICONS.trash;
						deleteWidgetBtn.title = 'Delete custom widget "' + resolved.title + '"';
						deleteWidgetBtn.setAttribute('aria-label', 'Delete ' + resolved.title);
						deleteWidgetBtn.addEventListener('click', () => {
							if (!window.confirm('Delete custom widget "' + resolved.title + '"? This removes it from Appearance → Widgets and collections.')) {
								return;
							}
							deleteWidgetBtn.disabled = true;
							if (creatorFeedback) {
								creatorFeedback.hidden = true;
							}
							const delBody = new URLSearchParams({
								action: 'delete_custom_sidebar',
								nonce: state.nonce,
								sidebar_id: item.sidebarId || '',
							});
							window
								.fetch(state.ajaxUrl, {
									method: 'POST',
									credentials: 'same-origin',
									headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
									body: delBody.toString(),
								})
								.then((r) => r.json())
								.then((res) => {
									if (!res || !res.success) {
										deleteWidgetBtn.disabled = false;
										if (creatorFeedback) {
											creatorFeedback.textContent = (res && res.data && res.data.message) ? res.data.message : 'Could not delete widget.';
											creatorFeedback.className = 'collection-sidebar-feedback is-error';
											creatorFeedback.hidden = false;
										}
										return;
									}
									const prevLen = state.selectedItems.length;
									state.selectedItems = state.selectedItems.filter((entry) => entry.key !== item.key);
									if (state.selectedItems.length !== prevLen) {
										syncHiddenField(true);
										renderTargetList();
									}
									if (creatorFeedback) {
										creatorFeedback.textContent = 'Deleted "' + resolved.title + '".';
										creatorFeedback.className = 'collection-sidebar-feedback';
										creatorFeedback.hidden = false;
									}
									fetchSourceItems('sidebar', state.search, 1, false);
								})
								.catch(() => {
									deleteWidgetBtn.disabled = false;
									if (creatorFeedback) {
										creatorFeedback.textContent = 'Could not delete widget.';
										creatorFeedback.className = 'collection-sidebar-feedback is-error';
										creatorFeedback.hidden = false;
									}
								});
						});
						actions.appendChild(deleteWidgetBtn);
					}
				}
				const addBtn = createEl('button', 'components-button is-secondary collection-add-btn');
				addBtn.type = 'button';

				if (isAdded) {
					addBtn.textContent = 'Added';
					addBtn.disabled = true;
				} else {
					addBtn.innerHTML = ICONS.plus + '<span>Add</span>';
					addBtn.setAttribute('aria-label', 'Add ' + resolved.title);
					addBtn.addEventListener('click', () => {
						if (state.mode === 'auto') {
							const nextSlot = state.autoPreviewItems.length + 1;
							const nextItem = createSelectedItemFromSource(item, { slot: nextSlot });
							if (!state.selectedItems.some((entry) => entry.key === nextItem.key)) {
								state.selectedItems = placeManualItemAtSlot(nextItem, nextSlot, -1);
							}
							commitSelectionChange();
						} else {
							state.selectedItems = insertItemKeepingPinned(
								state.selectedItems,
								item,
								state.selectedItems.length
							);
							commitSelectionChange();
						}
					});
				}
				actions.appendChild(addBtn);
				mainRow.appendChild(actions);
				card.appendChild(mainRow);

				if (!isAdded) {
					card.addEventListener('dragstart', (event) => {
						state.dragContext = {
							source: 'available',
							item: item,
						};
						card.classList.add('is-dragging');
						if (event.dataTransfer) {
							event.dataTransfer.effectAllowed = 'copy';
							event.dataTransfer.setData('text/plain', item.key);
						}
					});

					card.addEventListener('dragend', () => {
						state.dragContext = null;
						card.classList.remove('is-dragging');
						clearDropIndicators();
					});
				}

				sourceList.appendChild(card);
			});
		}

		function renderTargetList() {
			const isAutoMode = state.mode === 'auto';
			const displayList = isAutoMode ? state.autoPreviewItems : state.selectedItems;
			selectedBadge.textContent = String(displayList.length);
			targetList.innerHTML = '';

			if (displayList.length === 0) {
				const emptyZone = createEl(
					'div',
					'collection-empty-state',
					isAutoMode
						? 'No posts match the current Auto filters yet. Adjust Include/Exclude rules or drag an item from the left.'
						: 'Drag posts, collections, or widgets here from the left, or click Add.'
				);
				targetList.appendChild(emptyZone);
				return;
			}

			displayList.forEach((rawDisplayItem, index) => {
				const isAutoItem = isAutoMode && rawDisplayItem.origin !== 'manual';
				const manualIdx = !isAutoItem
					? state.selectedItems.findIndex((entry) => entry.key === rawDisplayItem.key)
					: -1;
				const item = (!isAutoItem && manualIdx !== -1) ? state.selectedItems[manualIdx] : rawDisplayItem;
				const actionIdx = isAutoMode ? manualIdx : index;

				const isEditing = !isAutoItem && item.type === 'post' && state.editingKey === item.key;
				const resolved = item.type === 'post' ? resolvePostDisplay(item) : { title: item.title, thumbnail: item.thumbnail, scope: 'original' };

				const isDeviceMenuOpen = !isAutoItem && state.deviceMenuKey === item.key;

				const classes = ['collection-card'];
				if (isAutoItem) {
					classes.push('is-auto-card');
				}
				if (item.pinned && !isAutoMode) {
					classes.push('is-pinned');
				}
				if (isEditing) {
					classes.push('is-editing');
				}
				if (state.highlightedKey === item.key) {
					classes.push('is-highlighted');
				}
				if (isDeviceMenuOpen) {
					classes.push('is-device-menu-open');
				}

				const card = createEl('div', classes.join(' '));
				card.draggable = !isAutoItem && (!item.pinned || isAutoMode) && !isEditing && !isDeviceMenuOpen;
				card.dataset.itemKey = item.key;
				card.dataset.index = String(index);

				const mainRow = createEl('div', 'collection-card-main');

				const slotNum = createEl('span', 'collection-slot-num', String(index + 1));
				if (item.pinned && !isAutoMode) {
					slotNum.title = 'Pinned at slot ' + (index + 1);
				}
				mainRow.appendChild(slotNum);

				const visual = createItemVisualEl(item, resolved.thumbnail);
				if (visual) {
					mainRow.appendChild(visual);
				}

				mainRow.appendChild(
					createItemInfoEl(item, {
						title: resolved.title,
						overrideScope: resolved.scope,
						origin: isAutoMode ? (isAutoItem ? 'auto' : 'manual') : '',
						deviceBadge: isAutoItem ? '' : formatDeviceBadgeText(item.devices),
					})
				);

				const actions = createEl('div', 'collection-card-actions');

				if (!isAutoItem && actionIdx !== -1) {
					if (isAutoMode) {
						const slotWrap = createEl('label', 'collection-slot-input-wrap');
						slotWrap.appendChild(createEl('span', '', 'Slot'));
						const slotInput = createEl('input', 'collection-slot-input');
						slotInput.type = 'number';
						slotInput.min = '1';
						slotInput.max = '200';
						slotInput.value = String(item.slot && Number(item.slot) > 0 ? item.slot : (index + 1));
						slotInput.setAttribute('aria-label', 'Slot position for ' + resolved.title);
						slotInput.addEventListener('change', () => {
							const parsedSlot = Math.max(1, parseInt(slotInput.value, 10) || (index + 1));
							slotInput.value = String(parsedSlot);
							state.selectedItems = placeManualItemAtSlot(item, parsedSlot, actionIdx);
							commitSelectionChange();
						});
						slotWrap.appendChild(slotInput);
						actions.appendChild(slotWrap);
					}

					actions.appendChild(buildDeviceVisibilityAction(item, actionIdx, card));

					if (item.type === 'sidebar') {
						const editWidgetsLink = createEl('a', 'components-button has-icon collection-btn-edit');
						editWidgetsLink.href = item.widgetsUrl || config.widgetsUrl || 'widgets.php';
						editWidgetsLink.target = '_blank';
						editWidgetsLink.rel = 'noopener noreferrer';
						editWidgetsLink.innerHTML = ICONS.edit;
						editWidgetsLink.title = 'Manage widget in Appearance → Widgets (opens in new tab)';
						editWidgetsLink.setAttribute('aria-label', 'Manage ' + resolved.title + ' in new tab');
						actions.appendChild(editWidgetsLink);
					} else if (item.type === 'post') {
						const editBtn = createEl(
							'button',
							'components-button has-icon collection-btn-edit' + (isEditing ? ' is-pressed' : '')
						);
						editBtn.type = 'button';
						editBtn.innerHTML = ICONS.edit;
						editBtn.title = isEditing ? 'Close override panel' : 'Customize headline, image, or excerpt';
						editBtn.setAttribute('aria-expanded', isEditing ? 'true' : 'false');
						editBtn.setAttribute('aria-label', editBtn.title);
						editBtn.addEventListener('click', () => {
							state.editingKey = isEditing ? null : item.key;
							renderTargetList();
						});
						actions.appendChild(editBtn);
					}

					if (!isAutoMode) {
						const pinBtn = createEl(
							'button',
							'components-button has-icon collection-btn-pin' + (item.pinned ? ' is-pressed' : '')
						);
						pinBtn.type = 'button';
						pinBtn.innerHTML = item.pinned ? ICONS.pinFilled : ICONS.pinOutline;
						pinBtn.title = item.pinned
							? 'Unpin from position ' + (index + 1)
							: 'Pin in position ' + (index + 1);
						pinBtn.setAttribute('aria-pressed', item.pinned ? 'true' : 'false');
						pinBtn.setAttribute('aria-label', pinBtn.title);
						pinBtn.addEventListener('click', () => {
							state.selectedItems = state.selectedItems.map((entry, idx) =>
								idx === actionIdx ? Object.assign({}, entry, { pinned: !entry.pinned }) : entry
							);
							commitSelectionChange();
						});
						actions.appendChild(pinBtn);
					}

					const removeBtn = createEl('button', 'components-button has-icon is-destructive collection-btn-remove');
					removeBtn.type = 'button';
					removeBtn.innerHTML = ICONS.remove;
					removeBtn.title = 'Remove from collection';
					removeBtn.setAttribute('aria-label', 'Remove ' + resolved.title);
					removeBtn.addEventListener('click', () => {
						if (state.editingKey === item.key) {
							state.editingKey = null;
						}
						state.selectedItems = isAutoMode
							? state.selectedItems.filter((_, idx) => idx !== actionIdx)
							: removeKeepingPinned(state.selectedItems, actionIdx);
						commitSelectionChange();
					});
					actions.appendChild(removeBtn);
				}

				mainRow.appendChild(actions);
				card.appendChild(mainRow);

				if (isEditing && actionIdx !== -1) {
					card.appendChild(buildOverrideDrawer(item, actionIdx, card));
				}

				if (card.draggable) {
					card.addEventListener('dragstart', (event) => {
						if (state.deviceMenuKey) {
							state.deviceMenuKey = null;
							targetList.querySelectorAll('.collection-device-popover').forEach((pop) => pop.remove());
							targetList.querySelectorAll('.collection-card.is-device-menu-open').forEach((openCard) => {
								openCard.classList.remove('is-device-menu-open');
							});
						}
						state.dragContext = {
							source: 'selected',
							fromIndex: actionIdx,
							item: item,
						};
						card.classList.add('is-dragging');
						if (event.dataTransfer) {
							event.dataTransfer.effectAllowed = 'move';
							event.dataTransfer.setData('text/plain', item.key);
						}
					});

					card.addEventListener('dragend', () => {
						state.dragContext = null;
						card.classList.remove('is-dragging');
						clearDropIndicators();
					});
				}

				card.addEventListener('dragover', (event) => {
					if (!state.dragContext) {
						return;
					}
					event.preventDefault();
					event.stopPropagation();

					clearDropIndicators();
					targetList.classList.add('is-drag-over');
					const pos = resolveCardTargetIndex(card, event.clientY, index);
					card.classList.add(pos.isAfter ? 'is-drop-after' : 'is-drop-before');
				});

				card.addEventListener('drop', (event) => {
					if (!state.dragContext) {
						return;
					}
					event.preventDefault();
					event.stopPropagation();

					const pos = resolveCardTargetIndex(card, event.clientY, index);
					applyDropAtTargetIndex(pos.targetIndex);
				});

				targetList.appendChild(card);

				if (isDeviceMenuOpen) {
					const openPopover = card.querySelector('.collection-device-popover');
					const openTrigger = card.querySelector('.collection-btn-devices');
					if (openPopover && openTrigger) {
						const triggerRect = openTrigger.getBoundingClientRect();
						if (triggerRect.bottom + 185 > window.innerHeight && triggerRect.top > 190) {
							openPopover.classList.add('is-above');
						}
					}
				}
			});
		}

		function createSelectedItemFromSource(rawItem, extraFields) {
			return Object.assign(
				{},
				rawItem,
				{
					pinned: false,
					devices: normalizeItemDevices(rawItem.devices),
					globalVersion: rawItem.globalOverride && rawItem.globalOverride.version
						? Number(rawItem.globalOverride.version)
						: Number(rawItem.latestGlobalVersion || 0),
					localOverride: emptyOverrideState(),
					saveGlobal: false,
					updatePrevious: false,
					clearGlobal: false,
				},
				extraFields || {}
			);
		}

		function placeManualItemAtSlot(movedItem, targetSlot, excludeIndex) {
			const normalizedSlot = Math.max(1, parseInt(targetSlot, 10) || 1);
			const updatedItem = Object.assign({}, movedItem, { slot: normalizedSlot });
			const remaining = state.selectedItems.filter((_, idx) => idx !== excludeIndex);
			const insertAt = remaining.findIndex((entry) => {
				const entrySlot = entry.slot && Number(entry.slot) > 0 ? Number(entry.slot) : 1;
				return entrySlot >= normalizedSlot;
			});
			if (insertAt === -1) {
				return remaining.concat([updatedItem]);
			}
			const next = remaining.slice();
			next.splice(insertAt, 0, updatedItem);
			return next;
		}

		function applyDropAtTargetIndex(targetIndex) {
			const drag = state.dragContext;
			clearDropIndicators();
			state.dragContext = null;
			state.deviceMenuKey = null;

			if (!drag) {
				return;
			}

			if (state.mode === 'auto') {
				const targetSlot = Math.max(1, targetIndex + 1);
				if (drag.source === 'available' && drag.item) {
					if (state.selectedItems.some((entry) => entry.key === drag.item.key)) {
						highlightSelectedKey(drag.item.key);
						return;
					}
					const insertedItem = createSelectedItemFromSource(drag.item, { slot: targetSlot });
					state.selectedItems = placeManualItemAtSlot(insertedItem, targetSlot, -1);
					commitSelectionChange();
					highlightSelectedKey(insertedItem.key);
				} else if (drag.source === 'selected' && drag.fromIndex >= 0 && drag.fromIndex < state.selectedItems.length) {
					state.selectedItems = placeManualItemAtSlot(
						state.selectedItems[drag.fromIndex],
						targetSlot,
						drag.fromIndex
					);
					commitSelectionChange();
				}
				return;
			}

			if (drag.source === 'available' && drag.item) {
				if (drag.item.type !== 'widget' && state.selectedItems.some((entry) => entry.key === drag.item.key)) {
					highlightSelectedKey(drag.item.key);
					return;
				}
				const nextItems = insertItemKeepingPinned(state.selectedItems, drag.item, targetIndex);
				const inserted = nextItems.find((entry) => !state.selectedItems.some((prev) => prev.key === entry.key));
				state.selectedItems = nextItems;
				commitSelectionChange();
				if (inserted) {
					highlightSelectedKey(inserted.key);
				}
			} else if (drag.source === 'selected') {
				state.selectedItems = reorderKeepingPinned(state.selectedItems, drag.fromIndex, targetIndex);
				commitSelectionChange();
			}
		}

		function commitSelectionChange() {
			syncHiddenField(true);
			if (state.mode === 'auto') {
				fetchAutoPreview();
			} else {
				renderTargetList();
				renderSourceList();
			}
		}

		targetList.addEventListener('dragover', (event) => {
			if (!state.dragContext) {
				return;
			}
			event.preventDefault();
			clearDropIndicators();
			targetList.classList.add('is-drag-over');
			const emptyEl = targetList.querySelector('.collection-empty-state');
			if (emptyEl) {
				emptyEl.classList.add('is-drop-ready');
			}
		});

		targetList.addEventListener('dragleave', (event) => {
			if (!targetList.contains(event.relatedTarget)) {
				clearDropIndicators();
			}
		});

		targetList.addEventListener('drop', (event) => {
			if (!state.dragContext) {
				return;
			}
			event.preventDefault();
			const endIndex = state.mode === 'auto' ? state.autoPreviewItems.length : state.selectedItems.length;
			applyDropAtTargetIndex(endIndex);
		});

		function fetchSourceItems(sourceType, searchTerm, pageNum, append) {
			if (!state.ajaxUrl) {
				return;
			}

			if (state.activeController) {
				state.activeController.abort();
			}

			const seq = ++state.requestSeq;
			const controller = typeof AbortController === 'function' ? new AbortController() : null;
			state.activeController = controller;
			state.loading = true;
			renderSourceList();

			const params = new URLSearchParams({
				action: 'query_collection_sources',
				nonce: state.nonce,
				source_type: sourceType,
				search: searchTerm,
				page: String(pageNum),
				per_page: '12',
				exclude_id: String(state.collectionId),
			});

			const fetchOptions = {
				credentials: 'same-origin',
			};
			if (controller) {
				fetchOptions.signal = controller.signal;
			}

			window
				.fetch(state.ajaxUrl + '?' + params.toString(), fetchOptions)
				.then((response) => response.json())
				.then((result) => {
					if (seq !== state.requestSeq) {
						return;
					}

					state.activeController = null;
					state.loading = false;
					if (!result || !result.success || !result.data) {
						renderSourceList();
						return;
					}

					const payload = result.data;
					const incoming = Array.isArray(payload.items) ? payload.items : [];

					state.availableItems = append ? state.availableItems.concat(incoming) : incoming;
					state.page = payload.page || pageNum;
					state.maxPages = payload.maxPages || 1;
					state.total = payload.total || 0;
					state.hasMore = Boolean(payload.hasMore);
					renderSourceList();
				})
				.catch((error) => {
					if (seq !== state.requestSeq || (error && error.name === 'AbortError')) {
						return;
					}
					state.activeController = null;
					state.loading = false;
					renderSourceList();
				});
		}

		searchInput.addEventListener('input', () => {
			const nextQuery = searchInput.value.trim();
			clearSearchBtn.hidden = nextQuery.length === 0;
			state.search = nextQuery;

			clearPendingSearchDebounce();
			state.searchTimer = window.setTimeout(() => {
				state.searchTimer = null;
				fetchSourceItems(state.sourceType, state.search, 1, false);
			}, 260);
		});

		clearSearchBtn.addEventListener('click', () => {
			clearPendingSearchDebounce();
			searchInput.value = '';
			clearSearchBtn.hidden = true;
			state.search = '';
			fetchSourceItems(state.sourceType, '', 1, false);
			searchInput.focus();
		});

		loadMoreBtn.addEventListener('click', () => {
			if (state.loading || !state.hasMore) {
				return;
			}
			fetchSourceItems(state.sourceType, state.search, state.page + 1, true);
		});

		document.addEventListener('click', (evt) => {
			if (state.deviceMenuKey && !evt.target.closest('.collection-device-dropdown')) {
				state.deviceMenuKey = null;
				renderTargetList();
			}
		});

		document.addEventListener('keydown', (evt) => {
			if (evt.key === 'Escape' && state.deviceMenuKey) {
				state.deviceMenuKey = null;
				renderTargetList();
			}
		});

		syncHiddenField(false);
		syncModeChrome();
		renderSourceList();
		renderTargetList();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initCollectionCurator);
	} else {
		initCollectionCurator();
	}

	// Re-check if Gutenberg renders metaboxes or editor-canvas iframe asynchronously after DOMContentLoaded
	const observer = new MutationObserver(() => {
		const rootEl = document.getElementById('collection-curator-root');
		const iframe = document.querySelector('iframe[name="editor-canvas"]');
		if (rootEl && rootEl.dataset.initialized !== '1') {
			initCollectionCurator();
		} else if (iframe && iframe.dataset.curatorLoadBound !== '1') {
			syncTitleCanvasHeight();
		}
		if (
			document.getElementById('collection-curator-root')?.dataset.initialized === '1' &&
			document.querySelector('iframe[name="editor-canvas"]')?.dataset.curatorLoadBound === '1'
		) {
			observer.disconnect();
		}
	});
	if (document.body) {
		observer.observe(document.body, { childList: true, subtree: true });
	}
})();
