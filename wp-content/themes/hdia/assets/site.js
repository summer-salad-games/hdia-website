const toggle = document.querySelector('.nav-toggle');
const menu = document.getElementById('primary-nav');
const drawer = document.getElementById('mobile-menu');

if (toggle && menu && typeof drawer?.showModal === 'function') {
	const mobile = window.matchMedia('(max-width: 880px)');
	const header = menu.parentElement;
	const menuPosition = menu.nextElementSibling;
	const drawerContent = drawer.querySelector('.mobile-menu-content');

	const syncMenu = () => {
		toggle.hidden = !mobile.matches;
		if (mobile.matches) {
			drawerContent.append(menu);
		} else {
			drawer.close();
			header.insertBefore(menu, menuPosition);
		}
	};

	syncMenu();
	mobile.addEventListener('change', syncMenu);
	toggle.addEventListener('click', () => {
		if (mobile.matches && !drawer.open) {
			drawer.showModal();
			toggle.setAttribute('aria-expanded', 'true');
		}
	});
	drawer.addEventListener('close', () => {
		toggle.setAttribute('aria-expanded', String(drawer.open));
		if (!drawer.open && mobile.matches && document.activeElement === document.body) {
			toggle.focus({ preventScroll: true });
		}
	});
	drawer.addEventListener('click', (event) => {
		if (event.target === drawer || event.target.closest?.('a')) {
			drawer.close();
		}
	});
}
