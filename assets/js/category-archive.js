(function () {
	'use strict';

	function handleCategoryLoadMore(button) {
		var config = window.themeCategoryArchiveConfig || {};
		var ajaxUrl = config.ajaxUrl;
		var nonce = config.nonce || '';
		var feedList = document.querySelector('[data-cat-feed-list]');
		var loadWrap = document.querySelector('[data-cat-load-wrap]');
		var labelEl = button.querySelector('[data-cat-load-label]');

		if (!ajaxUrl || !feedList) {
			return;
		}

		var defaultLabel = config.defaultLabel || (labelEl ? labelEl.textContent : 'আরও');
		var loadingLabel = config.loadingLabel || 'লোড হচ্ছে...';
		var termId = button.getAttribute('data-term-id') || '0';
		var taxonomy = button.getAttribute('data-taxonomy') || 'category';
		var offset = parseInt(button.getAttribute('data-offset') || '0', 10);

		if (Number.isNaN(offset) || offset < 0) {
			offset = 0;
		}

		var existingError = loadWrap ? loadWrap.parentNode.querySelector('.cat-load-error') : null;
		if (existingError) {
			existingError.remove();
		}

		button.disabled = true;
		button.setAttribute('aria-busy', 'true');
		if (labelEl) {
			labelEl.textContent = loadingLabel;
		}

		var body = new URLSearchParams();
		body.set('action', 'load_more_category_posts');
		body.set('nonce', nonce);
		body.set('term_id', termId);
		body.set('taxonomy', taxonomy);
		body.set('offset', String(offset));

		fetch(ajaxUrl, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
			},
			body: body.toString(),
			credentials: 'same-origin'
		})
			.then(function (response) {
				if (!response.ok) {
					throw new Error('Request failed');
				}
				return response.json();
			})
			.then(function (payload) {
				if (!payload || !payload.success || !payload.data) {
					throw new Error('Invalid payload');
				}

				if (payload.data.html) {
					feedList.insertAdjacentHTML('beforeend', payload.data.html);
				}

				if (typeof payload.data.nextOffset === 'number') {
					button.setAttribute('data-offset', String(payload.data.nextOffset));
				}

				if (!payload.data.hasMore && loadWrap) {
					loadWrap.hidden = true;
				}
			})
			.catch(function () {
				if (loadWrap && loadWrap.parentNode) {
					var errorEl = document.createElement('p');
					errorEl.className = 'cat-load-error';
					errorEl.textContent = config.errorLabel || 'সংবাদ লোড করা যায়নি। আবার চেষ্টা করুন।';
					loadWrap.insertAdjacentElement('afterend', errorEl);
				}
			})
			.finally(function () {
				button.disabled = false;
				button.removeAttribute('aria-busy');
				if (labelEl) {
					labelEl.textContent = defaultLabel;
				}
			});
	}

	document.addEventListener('click', function (event) {
		var button = event.target.closest('[data-cat-load-more]');
		if (!button || button.disabled) {
			return;
		}
		event.preventDefault();
		handleCategoryLoadMore(button);
	});
})();
