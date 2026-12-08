(() => {
	const key = 'hdia-appearance';
	const root = document.documentElement;
	const themeColor = document.getElementById('appearance-theme-color');
	const colors = { light: '#fcfcf8', dark: '#151d20' };

	const apply = (value) => {
		const selection = value === 'light' || value === 'dark' ? value : 'auto';
		if (selection === 'auto') {
			delete root.dataset.appearance;
		} else {
			root.dataset.appearance = selection;
		}
		themeColor?.setAttribute('content', colors[selection] ?? '');
		return selection;
	};

	let saved;
	try {
		saved = window.localStorage.getItem(key);
	} catch {
		// The system preference still works when storage is disabled.
	}
	let preference = apply(saved);
	const system = window.matchMedia('(prefers-color-scheme: dark)');

	document.addEventListener('DOMContentLoaded', () => {
		const control = document.getElementById('appearance-control');
		if (!control) {
			return;
		}
		const isDark = () => preference === 'auto' ? system.matches : preference === 'dark';
		const updateControl = () => control.setAttribute('aria-checked', String(isDark()));
		updateControl();
		control.hidden = false;
		system.addEventListener('change', updateControl);
		control.addEventListener('click', () => {
			preference = apply(isDark() ? 'light' : 'dark');
			updateControl();
			try {
				window.localStorage.setItem(key, preference);
			} catch {
				// The choice still applies on the current page.
			}
		});
	});
})();
