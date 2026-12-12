const isStorageAccessError = (error) => error instanceof DOMException
    && ['SecurityError', 'QuotaExceededError'].includes(error.name);

const initializeAdminNavGroups = (sidebar, shell, mobileSidebar, collapsedClass) => {
    const groups = [...sidebar.querySelectorAll('[data-admin-nav-group]')];
    const syncPanelVisibilityCallbacks = [];

    groups.forEach((group) => {
        const toggle = group.querySelector('[data-admin-nav-group-toggle]');
        const panel = group.querySelector('[data-admin-nav-group-panel]');
        const groupKey = group.dataset.adminNavGroupKey;

        if (!(toggle instanceof HTMLButtonElement) || !(panel instanceof HTMLElement) || !groupKey) {
            throw new Error('Admin navigation groups require a toggle, panel, and storage key.');
        }

        const storageKey = `agrimarket-admin-sidebar-group-${groupKey}`;
        let savedState = null;

        try {
            const value = window.localStorage.getItem(storageKey);

            if (value !== null && value !== 'expanded' && value !== 'collapsed') {
                console.warn(`Ignoring invalid Admin navigation preference for "${groupKey}".`);
            }

            savedState = value === 'expanded' || value === 'collapsed' ? value : null;
        } catch (error) {
            if (!isStorageAccessError(error)) throw error;
            console.warn('Admin navigation preferences could not be read from browser storage.', error);
        }

        const hasActiveItem = group.dataset.active === 'true'
            || group.querySelector('.admin-nav-item--active') !== null;

        group.dataset.expanded = String(hasActiveItem || savedState === 'expanded');

        const syncPanelVisibility = () => {
            const isExpanded = group.dataset.expanded === 'true';
            const isIconOnly = !mobileSidebar.matches && shell.classList.contains(collapsedClass);
            const isVisible = isExpanded || isIconOnly;

            toggle.setAttribute('aria-expanded', String(isExpanded));
            panel.inert = !isVisible;
            panel.setAttribute('aria-hidden', String(!isVisible));
        };

        toggle.addEventListener('click', () => {
            const isExpanded = group.dataset.expanded !== 'true';
            group.dataset.expanded = String(isExpanded);
            syncPanelVisibility();

            try {
                window.localStorage.setItem(storageKey, isExpanded ? 'expanded' : 'collapsed');
            } catch (error) {
                if (!isStorageAccessError(error)) throw error;
                console.warn('Admin navigation preferences could not be saved to browser storage.', error);
            }
        });

        syncPanelVisibilityCallbacks.push(syncPanelVisibility);
        syncPanelVisibility();
    });

    return () => syncPanelVisibilityCallbacks.forEach((syncPanelVisibility) => syncPanelVisibility());
};

const initializeSidebar = (shell, sidebarSelector, openClass, collapsedClass) => {
    const sidebar = shell.querySelector(sidebarSelector);
    if (!sidebar) return;

    const toggles = [...document.querySelectorAll(`[data-sidebar-toggle][aria-controls="${sidebar.id}"]`)];
    const overlay = shell.querySelector('[data-sidebar-overlay]');
    const mobileSidebar = window.matchMedia('(max-width: 900px)');
    const syncAdminNavGroups = sidebar.matches('[data-admin-sidebar]')
        ? initializeAdminNavGroups(sidebar, shell, mobileSidebar, collapsedClass)
        : () => {};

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

        syncAdminNavGroups();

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
    if (sidebar.matches('[data-admin-sidebar]')) {
        document.addEventListener('admin:navigate', closeMobileSidebar);
    }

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
