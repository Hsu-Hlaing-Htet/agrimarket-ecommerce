const focusableItems = (menu) => [...menu.querySelectorAll('.site-profile-menu__panel a, .site-profile-menu__panel button')];

const closeMenu = (menu, restoreFocus = false) => {
    menu.open = false;
    if (restoreFocus) menu.querySelector('summary')?.focus();
};

document.addEventListener('click', (event) => {
    const menu = document.querySelector('[data-site-profile-menu]');
    if (!menu?.open || !(event.target instanceof Element)) return;
    if (!menu.contains(event.target)) {
        closeMenu(menu);
    } else if (event.target.closest('.site-profile-menu__panel a, .site-profile-menu__panel button:not([data-agent-availability-toggle])')) {
        closeMenu(menu);
    }
});

document.addEventListener('keydown', (event) => {
    const menu = document.querySelector('[data-site-profile-menu]');
    if (!menu || !menu.open) return;
    if (event.key === 'Escape') {
        event.preventDefault();
        closeMenu(menu, true);
        return;
    }
    if (!menu.contains(document.activeElement)) return;
    if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return;

    const items = focusableItems(menu);
    if (!items.length) return;
    event.preventDefault();
    const index = items.indexOf(document.activeElement);
    const next = event.key === 'Home' ? 0
        : event.key === 'End' ? items.length - 1
            : event.key === 'ArrowDown' ? (index + 1) % items.length
                : (index - 1 + items.length) % items.length;
    items[next].focus();
});

document.addEventListener('keydown', (event) => {
    const summary = event.target.closest?.('[data-site-profile-menu] summary');
    if (!summary || !['ArrowDown', 'ArrowUp'].includes(event.key)) return;
    const menu = summary.closest('[data-site-profile-menu]');
    if (menu.open) return;
    event.preventDefault();
    menu.open = true;
    const items = focusableItems(menu);
    items[event.key === 'ArrowDown' ? 0 : items.length - 1]?.focus();
});
