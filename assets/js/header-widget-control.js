(function (api) {
	'use strict';

	if (!api || !api.controlConstructor) {
		return;
	}

	function formatStatusText(count) {
		if (count <= 0) {
			return 'No widgets placed in Header Right yet.';
		}
		return count === 1
			? '1 widget placed in Header Right.'
			: count + ' widgets placed in Header Right.';
	}

	function initHeaderWidgetAreaShortcut(control) {
		const container = control.container && control.container[0];
		if (!container) {
			return;
		}

		const rootEl = container.querySelector('.header-widget-customizer-root');
		const statusEl = container.querySelector('.header-widget-area-status');
		const openBtn = container.querySelector('.header-widget-open-btn');
		if (!rootEl || !openBtn) {
			return;
		}

		const targetSectionId = rootEl.getAttribute('data-target-section') || 'sidebar-widgets-header-right';

		openBtn.addEventListener('click', () => {
			const targetSection = api.section && api.section(targetSectionId);
			if (targetSection && typeof targetSection.focus === 'function') {
				targetSection.focus();
				return;
			}
			const widgetsPanel = api.panel && api.panel('widgets');
			if (widgetsPanel && typeof widgetsPanel.focus === 'function') {
				widgetsPanel.focus();
			}
		});

		if (statusEl && typeof api === 'function') {
			api('sidebars_widgets[header-right]', (setting) => {
				const syncCount = (val) => {
					const count = Array.isArray(val) ? val.length : 0;
					statusEl.textContent = formatStatusText(count);
				};
				syncCount(setting.get());
				setting.bind(syncCount);
			});
		}
	}

	api.controlConstructor.theme_header_widget_area_link = api.Control.extend({
		ready: function () {
			initHeaderWidgetAreaShortcut(this);
		},
	});
})(window.wp && window.wp.customize);
