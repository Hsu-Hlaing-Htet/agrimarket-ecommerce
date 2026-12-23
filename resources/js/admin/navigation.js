import { t } from '../features/i18n.js';
import { initializeAdminDashboard } from './dashboard.js';
import { initializeFarmerRegistration } from '../features/farmer-registration.js';
let navigationHandler = null;
export const visitAdminPage = (url, mode = 'push') => navigationHandler?.(url, mode);
import { initializeAdminDataTableAjax } from './data-table-ajax.js';
import { initializeAdminDataTables } from './data-table.js';
import { initializeAdminDropdowns } from './dropdown-select.js';
import { initializeChronoSelects } from './chrono-select.js';
import { initializeDateWheelPickers } from '../features/date-wheel-picker.js';
import { initializeRegisteredAddresses } from '../features/registered-address.js';
import { initializeNrcSelectors } from './nrc-selector.js';
import { placeServerErrors } from '../features/inline-validation.js';

const pageKey = (url) => {
    const target = new URL(url, window.location.href);
    if (target.pathname.startsWith('/admin/farmers')) return target.pathname + target.search;
    return target.pathname;
};

export const initializeAdminNavigation = () => {
    const shell = document.querySelector('[data-admin-shell]');
    const sidebar = shell?.querySelector('[data-admin-sidebar]');
    let main = shell?.querySelector('#admin-content');
    if (!sidebar || !main) return;

    let renderedPage = pageKey(window.location.href);
    let activeRequest = null;

    const synchronizeSidebar = (nextSidebar) => {
        const nextLinks = [...nextSidebar.querySelectorAll('a.admin-nav-item')];
        sidebar.querySelectorAll('a.admin-nav-item').forEach((link) => {
            const next = nextLinks.find((candidate) => candidate.href === link.href);
            const active = next?.classList.contains('admin-nav-item--active') ?? false;
            link.classList.toggle('admin-nav-item--active', active);
            if (active) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });

        sidebar.querySelectorAll('[data-admin-nav-group]').forEach((group) => {
            const active = group.querySelector('.admin-nav-item--active') !== null;
            group.dataset.active = String(active);
            if (!active) return;

            group.dataset.expanded = 'true';
            group.querySelector('[data-admin-nav-group-toggle]')?.setAttribute('aria-expanded', 'true');
            const panel = group.querySelector('[data-admin-nav-group-panel]');
            if (panel) {
                panel.inert = false;
                panel.setAttribute('aria-hidden', 'false');
            }
        });
    };

    const navigate = async (url, historyMode = 'push') => {
        activeRequest?.abort();
        const controller = new AbortController();
        activeRequest = controller;
        main.setAttribute('aria-busy', 'true');
        main.querySelector('[data-admin-navigation-error]')?.remove();

        try {
            const response = await fetch(url.href, {
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal,
            });
            if (!response.ok || !response.headers.get('content-type')?.includes('text/html')) {
                throw new Error(`Navigation failed with status ${response.status}.`);
            }

            const responseUrl = new URL(response.url || url.href);
            const responseDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextMain = responseDocument.querySelector('[data-admin-shell] #admin-content');
            const nextSidebar = responseDocument.querySelector('[data-admin-sidebar]');
            if (!nextMain || !nextSidebar || responseUrl.origin !== window.location.origin) {
                window.location.assign(responseUrl.href);
                return;
            }

            document.dispatchEvent(new Event('admin:navigate'));
            main.replaceWith(nextMain);
            main = nextMain;
            placeServerErrors(main);
            document.title = responseDocument.title;
            synchronizeSidebar(nextSidebar);
            renderedPage = pageKey(responseUrl);

            if (['push', 'push-preserve'].includes(historyMode) && responseUrl.href !== window.location.href) {
                window.history.pushState(window.history.state, '', responseUrl.href);
            }

            initializeAdminDropdowns();
            initializeRegisteredAddresses();
            initializeAdminDataTables(main);
            initializeAdminDashboard(main);
            initializeAdminDataTableAjax();
            initializeChronoSelects();
            initializeDateWheelPickers();
            initializeNrcSelectors();
            initializeFarmerRegistration();
            if (!['refresh', 'push-preserve'].includes(historyMode)) window.scrollTo(0, 0);
            if (historyMode === 'push') main.focus({ preventScroll: true });
        } catch (error) {
            if (error?.name !== 'AbortError') {
                console.error('Unable to navigate within the Admin portal.', error);
                const message = document.createElement('p');
                message.dataset.adminNavigationError = '';
                message.className = 'admin-data-table__async-error';
                message.setAttribute('role', 'alert');
                message.textContent = t('The page could not be updated. Please try again.');
                main.prepend(message);
            }
        } finally {
            if (activeRequest === controller) { activeRequest = null; main.removeAttribute('aria-busy'); }
        }
    };

    navigationHandler = navigate;
    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element) || !event.target.closest('[data-admin-sidebar], [data-farmer-link], [data-farmer-table] [data-table-pagination]')) return;
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey
            || event.shiftKey || event.altKey) return;
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!(link instanceof HTMLAnchorElement) || link.target || link.hasAttribute('download')) return;
        const url = new URL(link.href);
        if (url.origin !== window.location.origin) return;

        event.preventDefault();
        if (url.href === window.location.href) return;
        navigate(url);
    });

    window.addEventListener('popstate', () => {
        if (pageKey(window.location.href) !== renderedPage) {
            navigate(new URL(window.location.href), 'none');
        }
    });
};
