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
		collection: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect></svg>',
		widget: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M3 10h18M9 10v10"></path></svg>',
	};

	const SOURCE_TABS = [
		{ id: 'post', label: 'Posts', placeholder: 'Search latest posts...' },
		{ id: 'collection', label: 'Collections', placeholder: 'Search collections...' },
		{ id: 'widget', label: 'Widgets', placeholder: 'Search widgets...' },
	];

	let widgetCounter = 1;

	function generateWidgetInstance(sourceItem, existingItems) {
		const usedKeys = new Set(existingItems.map((entry) => entry.key));
		let candidateId = sourceItem.widgetId + '_' + widgetCounter;
		while (usedKeys.has('widget:' + candidateId)) {
			widgetCounter++;
			candidateId = sourceItem.widgetId + '_' + widgetCounter;
		}
		widgetCounter++;

		return Object.assign({}, sourceItem, {
			instanceId: candidateId,
			key: 'widget:' + candidateId,
			pinned: false,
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
		const itemToInsert =
			sourceItem.type === 'widget'
				? generateWidgetInstance(sourceItem, items)
				: Object.assign({}, sourceItem, { pinned: false });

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
		leftHeader.appendChild(createEl('p', 'collection-panel-subtitle', 'Search or drag posts, collections, or widgets into this collection.'));

		const tabBar = createEl('div', 'collection-source-tabs');
		tabBar.setAttribute('role', 'tablist');
		const tabButtons = new Map();

		SOURCE_TABS.forEach((tabDef) => {
			const tabBtn = createEl('button', 'collection-source-tab' + (tabDef.id === state.sourceType ? ' is-active' : ''), tabDef.label);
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

		const clearSearchBtn = createEl('button', 'collection-search-clear');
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
		const loadMoreBtn = createEl('button', 'collection-load-more-btn', 'Load more');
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
			createEl('p', 'collection-panel-subtitle', 'Drag items to reorder. Pin an item to keep its slot fixed.')
		);

		const targetList = createEl('div', 'collection-panel-body');
		rightPanel.appendChild(rightHeader);
		rightPanel.appendChild(targetList);

		rootEl.appendChild(leftPanel);
		rootEl.appendChild(rightPanel);

		function syncHiddenField(markDirty) {
			const payload = state.selectedItems.map((entry) => {
				if (entry.type === 'widget') {
					return {
						type: 'widget',
						widget_id: entry.widgetId,
						instance_id: entry.instanceId,
						pinned: Boolean(entry.pinned),
					};
				}

				return {
					type: entry.type || 'post',
					id: entry.id,
					pinned: Boolean(entry.pinned),
				};
			});

			stateField.value = JSON.stringify(payload);

			if (markDirty) {
				stateField.dispatchEvent(new Event('input', { bubbles: true }));
				stateField.dispatchEvent(new Event('change', { bubbles: true }));
			}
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

		function createItemVisualEl(item) {
			if (item.thumbnail) {
				const img = createEl('img', 'collection-thumb');
				img.src = item.thumbnail;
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

		function createItemInfoEl(item, showTypePill) {
			const info = createEl('div', 'collection-card-info');
			const heading = createEl('div', 'collection-card-heading');
			heading.appendChild(createEl('p', 'collection-card-title', item.title));

			if (showTypePill && item.badge && (item.type === 'collection' || item.type === 'widget')) {
				const pillClass = item.type === 'collection' ? 'is-collection' : 'is-widget';
				heading.appendChild(createEl('span', 'collection-type-pill ' + pillClass, item.badge));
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
				const card = createEl('div', 'collection-card' + (isAdded ? ' is-added' : ''));
				card.draggable = !isAdded;
				card.dataset.itemKey = item.key;

				const grip = createEl('span', 'collection-grip');
				grip.innerHTML = ICONS.grip;
				card.appendChild(grip);

				const visual = createItemVisualEl(item);
				if (visual) {
					card.appendChild(visual);
				}

				card.appendChild(createItemInfoEl(item, isWidget));

				const actions = createEl('div', 'collection-card-actions');
				const addBtn = createEl('button', 'collection-btn');
				addBtn.type = 'button';

				if (isAdded) {
					addBtn.textContent = 'Added';
					addBtn.disabled = true;
				} else {
					const countSuffix = isWidget && getWidgetPlacementCount(item.widgetId) > 0
						? 'Add (' + getWidgetPlacementCount(item.widgetId) + ')'
						: 'Add';
					addBtn.innerHTML = ICONS.plus + '<span>' + countSuffix + '</span>';
					addBtn.setAttribute('aria-label', 'Add ' + item.title);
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
				card.appendChild(actions);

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
				const classes = ['collection-card'];
				if (item.pinned) {
					classes.push('is-pinned');
				}
				if (state.highlightedKey === item.key) {
					classes.push('is-highlighted');
				}

				const card = createEl('div', classes.join(' '));
				card.draggable = !item.pinned;
				card.dataset.itemKey = item.key;
				card.dataset.index = String(index);

				card.appendChild(createEl('span', 'collection-slot-num', String(index + 1)));

				const grip = createEl('span', 'collection-grip');
				grip.innerHTML = item.pinned ? ICONS.lock : ICONS.grip;
				grip.title = item.pinned ? 'Pinned at slot ' + (index + 1) : 'Drag to reorder';
				card.appendChild(grip);

				const visual = createItemVisualEl(item);
				if (visual) {
					card.appendChild(visual);
				}

				card.appendChild(createItemInfoEl(item, true));

				const actions = createEl('div', 'collection-card-actions');

				const pinBtn = createEl(
					'button',
					'collection-btn collection-btn-icon collection-btn-pin' + (item.pinned ? ' is-active' : '')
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

				const removeBtn = createEl('button', 'collection-btn collection-btn-icon collection-btn-remove');
				removeBtn.type = 'button';
				removeBtn.innerHTML = ICONS.remove;
				removeBtn.title = 'Remove from collection';
				removeBtn.setAttribute('aria-label', 'Remove ' + item.title);
				removeBtn.addEventListener('click', () => {
					state.selectedItems = removeKeepingPinned(state.selectedItems, index);
					commitSelectionChange();
				});
				actions.appendChild(removeBtn);

				card.appendChild(actions);

				if (!item.pinned) {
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
