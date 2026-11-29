(function () {
	'use strict';

	function initSinglePostControls() {
		var articleBody = document.querySelector('[data-sn-article-body]');
		var shareBar = document.querySelector('[data-sn-share-bar]');

		if (articleBody) {
			var sizeSteps = [14.56, 16.19, 18, 20.02, 22.26];
			var stepIndex = 2;

			var applyFontSize = function () {
				articleBody.style.setProperty('--sn-body-size', sizeSteps[stepIndex] + 'px');
			};

			document.querySelectorAll('[data-sn-font-inc]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					if (stepIndex < sizeSteps.length - 1) {
						stepIndex += 1;
						applyFontSize();
					}
				});
			});

			document.querySelectorAll('[data-sn-font-dec]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					if (stepIndex > 0) {
						stepIndex -= 1;
						applyFontSize();
					}
				});
			});
		}

		document.querySelectorAll('[data-sn-print]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				window.print();
			});
		});

		document.querySelectorAll('[data-sn-time-toggle]').forEach(function (toggle) {
			var isShowingUpdated = false;
			var flipTimestamp = function () {
				var timeEl = toggle.querySelector('[data-sn-time-el]');
				var textEl = toggle.querySelector('[data-sn-time-text]');
				if (!timeEl || !textEl) {
					return;
				}
				isShowingUpdated = !isShowingUpdated;
				var nextLabel = isShowingUpdated
					? toggle.getAttribute('data-upd-label')
					: toggle.getAttribute('data-pub-label');
				var nextIso = isShowingUpdated
					? toggle.getAttribute('data-upd-iso')
					: toggle.getAttribute('data-pub-iso');
				if (nextLabel) {
					textEl.textContent = nextLabel;
				}
				if (nextIso) {
					timeEl.setAttribute('datetime', nextIso);
				}
			};

			toggle.addEventListener('click', flipTimestamp);
			toggle.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					flipTimestamp();
				}
			});
		});

		document.querySelectorAll('[data-sn-bookmark]').forEach(function (btn) {
			var postId = btn.getAttribute('data-sn-bookmark') || '';
			var storageKey = 'theme_bookmark_' + postId;
			try {
				if (postId && window.localStorage && window.localStorage.getItem(storageKey)) {
					btn.classList.add('is-bookmarked');
					btn.setAttribute('aria-pressed', 'true');
				}
			} catch (e) {}

			btn.addEventListener('click', function () {
				var active = btn.classList.toggle('is-bookmarked');
				btn.setAttribute('aria-pressed', active ? 'true' : 'false');
				try {
					if (postId && window.localStorage) {
						if (active) {
							window.localStorage.setItem(storageKey, '1');
						} else {
							window.localStorage.removeItem(storageKey);
						}
					}
				} catch (e) {}
			});
		});

		if (shareBar) {
			var toggleBtn = shareBar.querySelector('[data-sn-share-toggle]');
			var popover = shareBar.querySelector('[data-sn-share-popover]');
			var copyBtn = shareBar.querySelector('[data-sn-copy-link]');

			var closePopover = function () {
				if (popover) {
					popover.hidden = true;
				}
				if (toggleBtn) {
					toggleBtn.setAttribute('aria-expanded', 'false');
				}
			};

			if (toggleBtn && popover) {
				toggleBtn.addEventListener('click', function (e) {
					e.stopPropagation();
					var nextOpen = popover.hidden;
					popover.hidden = !nextOpen;
					toggleBtn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
				});

				document.addEventListener('click', function (e) {
					if (!popover.hidden && !shareBar.contains(e.target)) {
						closePopover();
					}
				});

				document.addEventListener('keydown', function (e) {
					if (e.key === 'Escape' && !popover.hidden) {
						closePopover();
						toggleBtn.focus();
					}
				});
			}

			if (copyBtn) {
				var labelEl = copyBtn.querySelector('[data-sn-copy-label]');
				var defaultText = labelEl ? labelEl.textContent : '';
				copyBtn.addEventListener('click', function () {
					var targetUrl = copyBtn.getAttribute('data-sn-copy-link') || window.location.href;
					var showCopied = function () {
						if (labelEl) {
							labelEl.textContent = 'লিংক কপি হয়েছে!';
							window.setTimeout(function () {
								labelEl.textContent = defaultText;
							}, 2000);
						}
					};

					var legacyCopy = function () {
						var area = document.createElement('textarea');
						area.value = targetUrl;
						area.setAttribute('readonly', '');
						area.style.position = 'fixed';
						area.style.left = '-9999px';
						document.body.appendChild(area);
						area.select();
						try {
							if (document.execCommand('copy')) {
								showCopied();
							}
						} catch (e) {}
						document.body.removeChild(area);
					};

					if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
						navigator.clipboard.writeText(targetUrl).then(showCopied).catch(legacyCopy);
					} else {
						legacyCopy();
					}
				});
			}
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initSinglePostControls);
	} else {
		initSinglePostControls();
	}
})();
