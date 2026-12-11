const initializeSidebar = (shell, sidebarSelector, openClass, collapsedClass) => {
    const sidebar = shell.querySelector(sidebarSelector);
    if (!sidebar) return;

    const toggles = [...document.querySelectorAll(`[data-sidebar-toggle][aria-controls="${sidebar.id}"]`)];
    const overlay = shell.querySelector('[data-sidebar-overlay]');
    const mobileSidebar = window.matchMedia('(max-width: 900px)');

    const syncToggleState = () => {
        const expanded = mobileSidebar.matches
            ? shell.classList.contains(openClass)
            : !shell.classList.contains(collapsedClass);

        toggles.forEach((toggle) => {
            toggle.setAttribute('aria-expanded', String(expanded));

            const label = toggle.hasAttribute('data-sidebar-toggle-desktop')
                ? (expanded ? 'Collapse sidebar' : 'Expand sidebar')
                : (expanded ? 'Close navigation' : 'Open navigation');

            toggle.setAttribute('aria-label', label);
            toggle.setAttribute('title', label);
        });

        const showNavigationTooltips = !mobileSidebar.matches && shell.classList.contains(collapsedClass);

        shell.querySelectorAll('[data-sidebar-tooltip]').forEach((item) => {
            if (showNavigationTooltips) {
                item.setAttribute('title', item.dataset.sidebarTooltip);
            } else {
                item.removeAttribute('title');
            }
        });
    };

    const closeMobileSidebar = () => {
        shell.classList.remove(openClass);
        syncToggleState();
    };

    toggles.forEach((toggle) => {
        toggle.addEventListener('click', () => {
            shell.classList.toggle(mobileSidebar.matches ? openClass : collapsedClass);
            syncToggleState();
        });
    });

    overlay?.addEventListener('click', closeMobileSidebar);

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !shell.classList.contains(openClass)) return;

        closeMobileSidebar();
        toggles.find((toggle) => getComputedStyle(toggle).display !== 'none')?.focus();
    });

    mobileSidebar.addEventListener('change', () => {
        closeMobileSidebar();
        syncToggleState();
    });

    syncToggleState();
};

export const initializeSidebars = () => {
    const adminShell = document.querySelector('[data-admin-shell]');
    const portalShell = document.querySelector('[data-portal-shell]');

    if (adminShell) initializeSidebar(adminShell, '.admin-sidebar', 'admin-shell--sidebar-open', 'admin-shell--sidebar-collapsed');
    if (portalShell) initializeSidebar(portalShell, '.portal-sidebar', 'portal-shell--sidebar-open', 'portal-shell--sidebar-collapsed');
};
