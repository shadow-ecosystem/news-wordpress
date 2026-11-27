(function () {
	'use strict';

	const ICONS = {
		search: '<svg class="collection-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="6"></circle><path d="m20 20-4.2-4.2"></path></svg>',
		clear: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"></path></svg>',
		grip: '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"></circle><circle cx="15" cy="6" r="1.5"></circle><circle cx="9" cy="12" r="1.5"></circle><circle cx="15" cy="12" r="1.5"></circle><circle cx="9" cy="18" r="1.5"></circle><circle cx="15" cy="18" r="1.5"></circle></svg>',
		pinOutline: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 17v5"></path><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"></path></svg>',
		pinFilled: '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16 4a2 2 0 0 1 0 4v2.76a2 2 0 0 0 1.11 1.79l1.78.9A2 2 0 0 1 20 15.24V16a1 1 0 0 1-1 1h-6v5h-2v-5H5a1 1 0 0 1-1-1v-.76a2 2 0 0 1 1.11-1.79l1.78-.9A2 2 0 0 0 8 10.76V8a2 2 0 0 1 0-4h8Z"></path></svg>',
		lock: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>',
		remove: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"></path></svg>',
		plus: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>',
		edit: '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path></svg>',
		collection: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect></svg>',
		widget: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M3 10h18M9 10v10"></path></svg>',
	};

	const SOURCE_TABS = [
		{ id: 'post', label: 'Posts', placeholder: 'Search posts...' },
		{ id: 'collection', label: 'Collections', placeholder: 'Search collections...' },
		{ id: 'widget', label: 'Widgets', placeholder: 'Search widgets...' },
	];

	let widgetCounter = 1;
	let legacyWidgetsRegistered = false;

	const PRIORITY_WIDGET_BLOCKS = [
		'core/html',
		'core/search',
		'core/latest-posts',
		'core/categories',
		'core/archives',
		'core/calendar',
		'core/latest-comments',
		'core/page-list',
		'core/rss',
		'core/tag-cloud',
		'core/shortcode',
		'core/social-links',
		'core/paragraph',
		'core/heading',
		'core/list',
		'core/image',
		'core/gallery',
		'core/audio',
		'core/video',
		'core/quote',
		'core/buttons',
		'core/separator',
		'core/spacer',
		'core/embed',
	];

	const EXCLUDED_WIDGET_BLOCKS = new Set([
		'theme/collection-display',
		'core/widget-group',
		'core/legacy-widget',
		'core/more',
		'core/nextpage',
		'core/missing',
		'core/block',
		'core/freeform',
		'core/template-part',
		'core/query',
		'core/navigation',
		'core/navigation-link',
		'core/navigation-submenu',
	]);

	function ensureCoreWidgetBlocksRegistered() {
		if (legacyWidgetsRegistered || !window.wp || !window.wp.blocks) {
			return;
		}
		legacyWidgetsRegistered = true;
		try {
			if (window.wp.widgets) {
				if (typeof window.wp.widgets.registerLegacyWidgetBlock === 'function' && !window.wp.blocks.getBlockType('core/legacy-widget')) {
					window.wp.widgets.registerLegacyWidgetBlock();
				}
				if (typeof window.wp.widgets.registerLegacyWidgetVariations === 'function') {
					window.wp.widgets.registerLegacyWidgetVariations();
				}
			}
		} catch (e) {}
	}

	function getAvailableBlockWidgets() {
		ensureCoreWidgetBlocksRegistered();
		if (!window.wp || !window.wp.blocks || typeof window.wp.blocks.getBlockTypes !== 'function') {
			return [];
		}

		const blockTypes = window.wp.blocks.getBlockTypes();
		const allowedCategories = new Set(['widgets', 'media', 'text', 'design', 'embed']);
		const entries = [];
		const seenNames = new Set();

		function pushBlockEntry(bt) {
			if (!bt || !bt.name || seenNames.has(bt.name) || EXCLUDED_WIDGET_BLOCKS.has(bt.name)) {
				return;
			}
			if (bt.supports && bt.supports.inserter === false) {
				return;
			}
			seenNames.add(bt.name);
			entries.push({
				key: 'widget:' + bt.name,
				type: 'widget',
				widgetId: bt.name,
				blockName: bt.name,
				legacyId: '',
				title: bt.title || bt.name,
				meta: bt.description || '',
				keywords: Array.isArray(bt.keywords) ? bt.keywords.join(' ') : '',
				badge: bt.category === 'widgets' ? 'Widget' : 'Block',
				thumbnail: '',
				initialAttributes: null,
			});
		}

		PRIORITY_WIDGET_BLOCKS.forEach((name) => {
			pushBlockEntry(window.wp.blocks.getBlockType(name));
		});

		blockTypes.forEach((bt) => {
			if (!bt || !bt.name || seenNames.has(bt.name)) {
				return;
			}
			if (allowedCategories.has(bt.category) || bt.name.indexOf('core/') !== 0) {
				pushBlockEntry(bt);
			}
		});

		const legacyType = window.wp.blocks.getBlockType('core/legacy-widget');
		if (legacyType && typeof window.wp.blocks.getBlockVariations === 'function') {
			const variations = window.wp.blocks.getBlockVariations('core/legacy-widget') || [];
			variations.forEach((v) => {
				if (!v || !v.name || v.name === 'theme_collection_widget') {
					return;
				}
				entries.push({
					key: 'widget:legacy:' + v.name,
					type: 'widget',
					widgetId: 'core/legacy-widget',
					blockName: 'core/legacy-widget',
					legacyId: v.name,
					title: v.title || v.name,
					meta: v.description || 'Legacy WordPress widget',
					keywords: v.name,
					badge: 'Legacy Widget',
					thumbnail: '',
					initialAttributes: v.attributes || { idBase: v.name, instance: {} },
				});
			});
		}

		return entries;
	}

	function queryClientWidgetBlocks(searchTerm, pageNum, perPage) {
		const all = getAvailableBlockWidgets();
		const q = (searchTerm || '').trim().toLowerCase();
		const filtered = q
			? all.filter((item) => {
					return (
						(item.title && item.title.toLowerCase().indexOf(q) !== -1) ||
						(item.blockName && item.blockName.toLowerCase().indexOf(q) !== -1) ||
						(item.legacyId && item.legacyId.toLowerCase().indexOf(q) !== -1) ||
						(item.meta && item.meta.toLowerCase().indexOf(q) !== -1) ||
						(item.keywords && item.keywords.toLowerCase().indexOf(q) !== -1)
					);
			  })
			: all;

		const total = filtered.length;
		const limit = Math.max(1, perPage || 12);
		const maxPages = Math.max(1, Math.ceil(total / limit));
		const currentPage = Math.max(1, Math.min(pageNum || 1, maxPages));
		const start = (currentPage - 1) * limit;

		return {
			items: filtered.slice(start, start + limit),
			page: currentPage,
			maxPages: maxPages,
			total: total,
			hasMore: currentPage < maxPages && total > 0,
			sourceType: 'widget',
		};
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

	function generateWidgetInstance(sourceItem, existingItems) {
		const usedKeys = new Set(existingItems.map((entry) => entry.key));
		const baseSlug = String(sourceItem.legacyId || sourceItem.blockName || sourceItem.widgetId || 'widget').replace(/[^a-z0-9_-]/gi, '_');
		let candidateId = baseSlug + '_' + widgetCounter;
		while (usedKeys.has('widget:' + candidateId)) {
			widgetCounter++;
			candidateId = baseSlug + '_' + widgetCounter;
		}
		widgetCounter++;

		let initialContent = '';
		const targetBlockName = sourceItem.blockName || sourceItem.widgetId;
		if (window.wp && window.wp.blocks && typeof window.wp.blocks.createBlock === 'function' && typeof window.wp.blocks.serialize === 'function') {
			try {
				const blk = window.wp.blocks.createBlock(targetBlockName, sourceItem.initialAttributes || {});
				if (blk) {
					initialContent = window.wp.blocks.serialize([blk]);
				}
			} catch (e) {}
		}

		return Object.assign({}, sourceItem, {
			instanceId: candidateId,
			key: 'widget:' + candidateId,
			blockName: targetBlockName,
			legacyId: sourceItem.legacyId || '',
			label: sourceItem.title || targetBlockName,
			pinned: false,
			content: initialContent,
			instance: {},
		});
	}

	/**
	 * Rebuild an ordered slot array while preserving pinned items at their exact indices.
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
	 * Insert a new item (post, collection, or widget instance) at targetIndex while preserving pinned slots.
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
		const itemToInsert =
			sourceItem.type === 'widget'
				? generateWidgetInstance(sourceItem, items)
				: Object.assign({}, sourceItem, {
						pinned: false,
						globalVersion: initialGlobalVer,
						localOverride: emptyOverrideState(),
						saveGlobal: false,
						updatePrevious: false,
						clearGlobal: false,
					});

		if (itemToInsert.type !== 'widget' && items.some((entry) => entry.key === itemToInsert.key)) {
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
		ensureCoreWidgetBlocksRegistered();
		const rootEl = document.getElementById('collection-curator-root');
		const stateField = document.getElementById('collection-items-input');
		if (!rootEl || !stateField || rootEl.dataset.initialized === '1') {
			return;
		}
		rootEl.dataset.initialized = '1';

		const config = parseCuratorConfig(rootEl);
		const initialQuery = config.initialQuery || {};

		const state = {
			collectionId: config.collectionId || 0,
			ajaxUrl: config.ajaxUrl || window.ajaxurl || '',
			nonce: config.nonce || '',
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
			flushActiveWidgetSync: null,
			requestSeq: 0,
			widgetFormSeq: 100,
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

				fetchSourceItems(state.sourceType, '', 1, false);
			});
			tabButtons.set(tabDef.id, tabBtn);
			tabBar.appendChild(tabBtn);
		});
		leftHeader.appendChild(tabBar);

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
		rightTitleRow.appendChild(createEl('h3', 'collection-panel-title', 'Collection Items'));
		const selectedBadge = createEl('span', 'collection-count-badge', String(state.selectedItems.length));
		rightTitleRow.appendChild(selectedBadge);
		rightHeader.appendChild(rightTitleRow);
		rightHeader.appendChild(
			createEl('p', 'collection-panel-subtitle', 'Drag to reorder, pin slots, or edit post details.')
		);

		const targetList = createEl('div', 'collection-panel-body');
		rightPanel.appendChild(rightHeader);
		rightPanel.appendChild(targetList);

		rootEl.appendChild(leftPanel);
		rootEl.appendChild(rightPanel);

		function syncHiddenField(markDirty) {
			const payload = state.selectedItems.map((entry) => {
				if (entry.type === 'widget') {
					const serializedWidget = {
						type: 'widget',
						widget_id: entry.widgetId,
						instance_id: entry.instanceId,
						pinned: Boolean(entry.pinned),
					};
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
					return {
						type: 'collection',
						id: entry.id,
						pinned: Boolean(entry.pinned),
					};
				}

				const local = Object.assign(emptyOverrideState(), entry.localOverride || {});
				const serialized = {
					type: 'post',
					id: entry.id,
					pinned: Boolean(entry.pinned),
					global_version: typeof entry.globalVersion === 'number' ? entry.globalVersion : Number(entry.latestGlobalVersion || 0),
				};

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

			stateField.value = JSON.stringify(payload);

			if (markDirty) {
				stateField.dispatchEvent(new Event('input', { bubbles: true }));
				stateField.dispatchEvent(new Event('change', { bubbles: true }));
			}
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

			if (item.type === 'widget') {
				const glyph = createEl('span', 'collection-type-glyph is-widget');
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
			} else if (item.type === 'widget') {
				heading.appendChild(createEl('span', 'collection-type-pill is-widget', item.badge || 'Widget'));
			} else if (opts.overrideScope === 'local') {
				heading.appendChild(createEl('span', 'collection-type-pill is-override-local', 'Custom'));
			} else if (opts.overrideScope === 'global') {
				heading.appendChild(createEl('span', 'collection-type-pill is-override-global', 'Global'));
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

		function getWidgetPlacementCount(widgetId) {
			return state.selectedItems.filter((entry) => entry.type === 'widget' && entry.widgetId === widgetId).length;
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
				});
				mainRow.replaceChild(newInfo, info);
			}
		}

		const activeReactRoots = [];

		function cleanupWidgetEditors(containerEl) {
			while (activeReactRoots.length > 0) {
				const handle = activeReactRoots.pop();
				try {
					if (handle && typeof handle.unmount === 'function') {
						handle.unmount();
					} else if (handle && handle.container && window.wp && window.wp.element && typeof window.wp.element.unmountComponentAtNode === 'function') {
						window.wp.element.unmountComponentAtNode(handle.container);
					}
				} catch (e) {}
			}
		}

		function parseWidgetBlockState(item) {
			if (!window.wp || !window.wp.blocks) {
				return [];
			}
			const { parse, createBlock } = window.wp.blocks;
			if (item.content && typeof parse === 'function') {
				try {
					const parsed = parse(item.content);
					if (Array.isArray(parsed) && parsed.length > 0) {
						return parsed;
					}
				} catch (e) {}
			}
			const targetName = item.blockName || item.widgetId;
			let initAttrs = item.initialAttributes || {};
			if (targetName === 'core/legacy-widget' && (!initAttrs || !initAttrs.idBase) && item.legacyId) {
				initAttrs = {
					idBase: item.legacyId,
					instance: item.instance && Object.keys(item.instance).length > 0 ? { raw: item.instance } : {},
				};
			} else if (targetName && targetName.indexOf('/') === -1 && typeof createBlock === 'function') {
				try {
					const legacyBlk = createBlock('core/legacy-widget', {
						idBase: targetName,
						instance: item.instance && Object.keys(item.instance).length > 0 ? { raw: item.instance } : {},
					});
					return legacyBlk ? [legacyBlk] : [];
				} catch (e) {
					return [];
				}
			}
			if (targetName && typeof createBlock === 'function') {
				try {
					const blk = createBlock(targetName, initAttrs);
					return blk ? [blk] : [];
				} catch (e) {}
			}
			return [];
		}

		function getWidgetDisplayTitle(item) {
			const baseTitle = item.label || item.title || item.widgetId;
			if (item.instance && typeof item.instance.title === 'string' && item.instance.title.trim()) {
				return baseTitle + ' — ' + item.instance.title.trim();
			}
			return baseTitle;
		}

		function WidgetAutoSelector(props) {
			const { useEffect } = window.wp.element;
			const { useSelect, useDispatch } = window.wp.data;
			const firstClientId = props.clientId;
			const selectedId = useSelect((select) => {
				const store = select('core/block-editor');
				return store && typeof store.getSelectedBlockClientId === 'function' ? store.getSelectedBlockClientId() : null;
			}, []);
			const { selectBlock } = useDispatch('core/block-editor');

			useEffect(() => {
				if (firstClientId && !selectedId && typeof selectBlock === 'function') {
					selectBlock(firstClientId, null);
				}
			}, [firstClientId, selectedId]);

			return null;
		}

		function WidgetBlockEditorApp(props) {
			const { createElement: h, useState, useMemo } = window.wp.element;
			const { BlockEditorProvider, BlockTools, BlockList, BlockToolbar, BlockInspector } = window.wp.blockEditor;
			const { SlotFillProvider, Popover } = window.wp.components;
			const { useSelect } = window.wp.data;

			const [blocks, setBlocks] = useState(() => parseWidgetBlockState(props.item));

			const editorSettings = useSelect((select) => {
				let base = {};
				const coreEditor = select('core/editor');
				const blockEditor = select('core/block-editor');
				if (coreEditor && typeof coreEditor.getEditorSettings === 'function') {
					base = Object.assign({}, coreEditor.getEditorSettings());
				} else if (blockEditor && typeof blockEditor.getSettings === 'function') {
					base = Object.assign({}, blockEditor.getSettings());
				}

				let resolvedMediaUpload = base.mediaUpload;
				if (!resolvedMediaUpload && props.canUploadFiles) {
					if (window.wp.mediaUtils && typeof window.wp.mediaUtils.uploadMedia === 'function') {
						resolvedMediaUpload = window.wp.mediaUtils.uploadMedia;
					} else if (window.wp.editor && typeof window.wp.editor.mediaUpload === 'function') {
						resolvedMediaUpload = window.wp.editor.mediaUpload;
					}
				}

				return Object.assign({}, base, {
					allowedBlockTypes: true,
					templateLock: false,
					hasFixedToolbar: false,
					mediaUpload: resolvedMediaUpload,
					__experimentalCanUserUseUnfilteredHTML: Boolean(
						base.__experimentalCanUserUseUnfilteredHTML || props.canUnfilteredHtml
					),
				});
			}, [props.canUnfilteredHtml, props.canUploadFiles]);

			const handleBlocksUpdate = useMemo(
				() => (nextBlocks) => {
					setBlocks(nextBlocks);
					let serialized = '';
					if (window.wp && window.wp.blocks && typeof window.wp.blocks.serialize === 'function') {
						try {
							serialized = window.wp.blocks.serialize(nextBlocks);
						} catch (e) {}
					}
					props.onChangeBlocks(serialized);
				},
				[props.onChangeBlocks]
			);

			const firstClientId = blocks && blocks[0] ? blocks[0].clientId : null;

			return h(
				SlotFillProvider,
				null,
				h(
					BlockEditorProvider,
					{
						value: blocks,
						onInput: handleBlocksUpdate,
						onChange: handleBlocksUpdate,
						settings: editorSettings,
					},
					h(WidgetAutoSelector, { clientId: firstClientId }),
					h(
						BlockTools,
						null,
						h(
							'div',
							{ className: 'collection-widget-block-shell' },
							BlockToolbar
								? h('div', { className: 'collection-widget-block-toolbar' }, h(BlockToolbar, { hideDragHandle: true }))
								: null,
							h(
								'div',
								{ className: 'collection-widget-block-canvas editor-styles-wrapper' },
								h(BlockList)
							),
							BlockInspector
								? h(
										'div',
										{ className: 'collection-widget-block-inspector' },
										h(BlockInspector, { showNoBlockSelectedMessage: false })
								  )
								: null
						)
					),
					Popover && Popover.Slot ? h(Popover.Slot) : null
				)
			);
		}

		function buildWidgetConfigDrawer(item, index, card) {
			const drawer = createEl('div', 'collection-override-drawer collection-widget-config-drawer');
			const mountNode = createEl('div', 'collection-widget-block-host');
			drawer.appendChild(mountNode);

			const footer = createEl('div', 'collection-override-footer');
			const leftActions = createEl('div', 'collection-override-footer-left');

			const resetBtn = createEl('button', 'components-button is-tertiary is-destructive', 'Reset');
			resetBtn.type = 'button';
			resetBtn.hidden = !item.content && (!item.instance || Object.keys(item.instance).length === 0);
			resetBtn.addEventListener('click', () => {
				let defaultContent = '';
				const resetBlockName = item.blockName || (item.legacyId || (item.widgetId && item.widgetId.indexOf('/') === -1) ? 'core/legacy-widget' : item.widgetId);
				const resetAttrs = item.initialAttributes || (resetBlockName === 'core/legacy-widget' && (item.legacyId || item.widgetId) ? { idBase: item.legacyId || item.widgetId, instance: {} } : {});
				if (window.wp && window.wp.blocks && typeof window.wp.blocks.createBlock === 'function' && typeof window.wp.blocks.serialize === 'function') {
					try {
						const blk = window.wp.blocks.createBlock(resetBlockName, resetAttrs);
						if (blk) {
							defaultContent = window.wp.blocks.serialize([blk]);
						}
					} catch (e) {}
				}
				state.selectedItems = state.selectedItems.map((entry) =>
					entry.key === item.key ? Object.assign({}, entry, { blockName: resetBlockName, content: defaultContent, instance: {} }) : entry
				);
				syncHiddenField(true);
				renderTargetList();
			});
			leftActions.appendChild(resetBtn);

			const doneBtn = createEl('button', 'components-button is-secondary', 'Done');
			doneBtn.type = 'button';
			doneBtn.addEventListener('click', () => {
				state.editingKey = null;
				renderTargetList();
			});

			footer.appendChild(leftActions);
			footer.appendChild(doneBtn);
			drawer.appendChild(footer);

			if (!window.wp || !window.wp.element || !window.wp.blockEditor || !window.wp.blocks) {
				mountNode.appendChild(createEl('p', 'collection-widget-status', 'WordPress Block Editor packages are required to configure widgets.'));
				return drawer;
			}

			ensureCoreWidgetBlocksRegistered();

			const onChangeBlocks = (serializedContent) => {
				state.selectedItems = state.selectedItems.map((entry) =>
					entry.key === item.key ? Object.assign({}, entry, { content: serializedContent }) : entry
				);
				syncHiddenField(true);
				if (resetBtn.isConnected) {
					resetBtn.hidden = !serializedContent;
				}
			};

			const element = window.wp.element.createElement(WidgetBlockEditorApp, {
				item: item,
				canUnfilteredHtml: Boolean(config.canUnfilteredHtml),
				canUploadFiles: Boolean(config.canUploadFiles),
				onChangeBlocks: onChangeBlocks,
			});

			if (typeof window.wp.element.createRoot === 'function') {
				const root = window.wp.element.createRoot(mountNode);
				root.render(element);
				activeReactRoots.push({ unmount: () => root.unmount(), container: mountNode });
			} else if (typeof window.wp.element.render === 'function') {
				window.wp.element.render(element, mountNode);
				activeReactRoots.push({ container: mountNode });
			}

			return drawer;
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
					: state.sourceType === 'widget'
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
				const isWidget = item.type === 'widget';
				const isAdded = !isWidget && selectedKeys.has(item.key);
				const resolved = item.type === 'post' ? resolvePostDisplay(item) : { title: item.title, thumbnail: item.thumbnail, scope: 'original' };

				const card = createEl('div', 'collection-card' + (isAdded ? ' is-added' : ''));
				card.draggable = !isAdded;
				card.dataset.itemKey = item.key;

				const mainRow = createEl('div', 'collection-card-main');

				const grip = createEl('span', 'collection-grip');
				grip.innerHTML = ICONS.grip;
				mainRow.appendChild(grip);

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
				const addBtn = createEl('button', 'components-button is-secondary collection-add-btn');
				addBtn.type = 'button';

				if (isAdded) {
					addBtn.textContent = 'Added';
					addBtn.disabled = true;
				} else {
					const targetMatchId = item.legacyId || item.blockName || item.widgetId;
					const placedCount = isWidget
						? state.selectedItems.filter((entry) => entry.type === 'widget' && (entry.legacyId || entry.blockName || entry.widgetId) === targetMatchId).length
						: 0;
					const countSuffix = placedCount > 0 ? 'Add (' + placedCount + ')' : 'Add';
					addBtn.innerHTML = ICONS.plus + '<span>' + countSuffix + '</span>';
					addBtn.setAttribute('aria-label', 'Add ' + resolved.title);
					addBtn.addEventListener('click', () => {
						state.selectedItems = insertItemKeepingPinned(
							state.selectedItems,
							item,
							state.selectedItems.length
						);
						commitSelectionChange();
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
			cleanupWidgetEditors(targetList);
			selectedBadge.textContent = String(state.selectedItems.length);
			targetList.innerHTML = '';

			if (state.selectedItems.length === 0) {
				const emptyZone = createEl(
					'div',
					'collection-empty-state',
					'Drag posts, collections, or widgets here from the left, or click Add.'
				);
				targetList.appendChild(emptyZone);
				return;
			}

			state.selectedItems.forEach((item, index) => {
				const isEditing = (item.type === 'post' || item.type === 'widget') && state.editingKey === item.key;
				const resolved =
					item.type === 'post'
						? resolvePostDisplay(item)
						: {
								title: item.type === 'widget' ? getWidgetDisplayTitle(item) : item.title,
								thumbnail: item.thumbnail,
								scope: 'original',
						  };

				const classes = ['collection-card'];
				if (item.pinned) {
					classes.push('is-pinned');
				}
				if (isEditing) {
					classes.push('is-editing');
				}
				if (state.highlightedKey === item.key) {
					classes.push('is-highlighted');
				}

				const card = createEl('div', classes.join(' '));
				card.draggable = !item.pinned && !isEditing;
				card.dataset.itemKey = item.key;
				card.dataset.index = String(index);

				const mainRow = createEl('div', 'collection-card-main');

				mainRow.appendChild(createEl('span', 'collection-slot-num', String(index + 1)));

				const grip = createEl('span', 'collection-grip');
				grip.innerHTML = item.pinned ? ICONS.lock : ICONS.grip;
				grip.title = item.pinned ? 'Pinned at slot ' + (index + 1) : 'Drag to reorder';
				mainRow.appendChild(grip);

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

				if (item.type === 'post' || item.type === 'widget') {
					const editBtn = createEl(
						'button',
						'components-button has-icon collection-btn-edit' + (isEditing ? ' is-pressed' : '')
					);
					editBtn.type = 'button';
					editBtn.innerHTML = ICONS.edit;
					editBtn.title = isEditing
						? 'Close configuration panel'
						: item.type === 'widget'
							? 'Configure widget options'
							: 'Customize headline, image, or excerpt';
					editBtn.setAttribute('aria-expanded', isEditing ? 'true' : 'false');
					editBtn.setAttribute('aria-label', editBtn.title);
					editBtn.addEventListener('click', () => {
						state.editingKey = isEditing ? null : item.key;
						renderTargetList();
					});
					actions.appendChild(editBtn);
				}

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
						idx === index ? Object.assign({}, entry, { pinned: !entry.pinned }) : entry
					);
					commitSelectionChange();
				});
				actions.appendChild(pinBtn);

				const removeBtn = createEl('button', 'components-button has-icon is-destructive collection-btn-remove');
				removeBtn.type = 'button';
				removeBtn.innerHTML = ICONS.remove;
				removeBtn.title = 'Remove from collection';
				removeBtn.setAttribute('aria-label', 'Remove ' + resolved.title);
				removeBtn.addEventListener('click', () => {
					if (state.editingKey === item.key) {
						state.editingKey = null;
					}
					state.selectedItems = removeKeepingPinned(state.selectedItems, index);
					commitSelectionChange();
				});
				actions.appendChild(removeBtn);

				mainRow.appendChild(actions);
				card.appendChild(mainRow);

				if (isEditing) {
					if (item.type === 'widget') {
						card.appendChild(buildWidgetConfigDrawer(item, index, card));
					} else {
						card.appendChild(buildOverrideDrawer(item, index, card));
					}
				}

				if (!item.pinned && !isEditing) {
					card.addEventListener('dragstart', (event) => {
						state.dragContext = {
							source: 'selected',
							fromIndex: index,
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
			});
		}

		function applyDropAtTargetIndex(targetIndex) {
			const drag = state.dragContext;
			clearDropIndicators();
			state.dragContext = null;

			if (!drag) {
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
			renderTargetList();
			renderSourceList();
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
			applyDropAtTargetIndex(state.selectedItems.length);
		});

		function fetchSourceItems(sourceType, searchTerm, pageNum, append) {
			if (sourceType === 'widget' && window.wp && window.wp.blocks) {
				if (state.activeController) {
					state.activeController.abort();
					state.activeController = null;
				}
				state.loading = false;
				const widgetPayload = queryClientWidgetBlocks(searchTerm, pageNum, 12);
				state.availableItems = append ? state.availableItems.concat(widgetPayload.items) : widgetPayload.items;
				state.page = widgetPayload.page;
				state.maxPages = widgetPayload.maxPages;
				state.total = widgetPayload.total;
				state.hasMore = widgetPayload.hasMore;
				renderSourceList();
				return;
			}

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

		syncHiddenField(false);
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
