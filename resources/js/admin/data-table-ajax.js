import { t } from '../features/i18n.js';
import { initializeAdminDataTables } from './data-table.js';
import { initializeAdminDropdowns, setAdminDropdownValue } from './dropdown-select.js';
import { initializeChronoSelects } from './chrono-select.js';
import { initializeNrcSelectors } from './nrc-selector.js';
import { restoreAuthentication } from '../features/async-auth.js';

const activeRequests = new WeakMap();
const initializedContainers = new WeakSet();
let historyListenerInitialized = false;

document.addEventListener('click', (event) => {
    const link = event.target instanceof Element ? event.target.closest('[data-table-export]') : null;
    if (!(link instanceof HTMLAnchorElement)) return;
    const form = link.closest('[data-data-table]')?.querySelector('[data-table-filter-form]');
    if (!(form instanceof HTMLFormElement)) return;
    const url = new URL(link.href);
    new FormData(form).forEach((value, key) => {
        if (typeof value === 'string') url.searchParams.set(key, value);
    });
    url.searchParams.delete('page');
    link.href = url.href;
}, true);

const isSameRoute = (url, form) => {
    const action = new URL(form.action, window.location.href);

    return url.origin === action.origin && url.pathname === action.pathname;
};

const buildFormUrl = (form) => {
    const url = new URL(form.action, window.location.href);
    const formData = new FormData(form);
    const formKeys = new Set(formData.keys());
    const currentUrl = new URL(window.location.href);

    if (isSameRoute(url, form)) {
        currentUrl.searchParams.forEach((value, key) => {
            if (!formKeys.has(key) && key !== 'page' && !url.searchParams.has(key)) {
                url.searchParams.append(key, value);
            }
        });
    }

    formKeys.forEach((key) => url.searchParams.delete(key));
    formData.forEach((value, key) => {
        if (typeof value === 'string') url.searchParams.append(key, value);
    });
    url.searchParams.delete('page');

    return url;
};

const buildClearUrl = (link) => new URL(link.href, window.location.href);

const buildPaginationUrl = (link) => {
    const url = new URL(link.href, window.location.href);
    const currentUrl = new URL(window.location.href);

    currentUrl.searchParams.forEach((value, key) => {
        if (key !== 'page' && !url.searchParams.has(key)) {
            url.searchParams.append(key, value);
        }
    });

    return url;
};

const synchronizeFilterForm = (form, url) => {
    form.querySelectorAll('[name]').forEach((field) => {
        const value = url.searchParams.get(field.name) ?? field.dataset.defaultValue ?? '';

        if (field.hasAttribute('data-dropdown-value')) {
            field.value = value;

            const menu = field.closest('[data-admin-dropdown-select]');
            if (!menu) return;

            const options = [...menu.querySelectorAll('[data-dropdown-option]')];
            const selectedOption = options.find((option) => option.dataset.value === value)
                ?? options.find((option) => option.dataset.value === '');

            options.forEach((option) => {
                option.setAttribute('aria-selected', String(option === selectedOption));
            });

            const label = selectedOption?.querySelector('[data-dropdown-option-label]')?.textContent?.trim()
                ?? selectedOption?.querySelector('span')?.textContent?.trim()
                ?? '';
            const selectedLabel = menu.querySelector('[data-dropdown-selected]');
            const trigger = menu.querySelector('[data-dropdown-trigger]');

            if (selectedLabel) selectedLabel.textContent = label;
            if (trigger instanceof HTMLButtonElement) {
                trigger.setAttribute('aria-label', `${trigger.dataset.dropdownLabel}: ${label}`);
            }
        } else if (field instanceof HTMLInputElement && (field.type === 'hidden' || field.matches('[data-table-search]'))) {
            field.value = value;
        }
    });

    const clearLink = form.querySelector('[data-table-clear-filters]');
    if (clearLink instanceof HTMLAnchorElement) {
        clearLink.hidden = false;
    }
};

const synchronizePageSize = (container, url) => {
    const menu = container.querySelector('[data-table-page-size]');
    if (!menu) return;

    setAdminDropdownValue(menu, url.searchParams.get('per_page') ?? '15');
};

const findResponseTable = (document, currentForm, responseUrl) => {
    const currentAction = new URL(currentForm.action, responseUrl);

    return [...document.querySelectorAll('[data-data-table]')].find((container) => {
        const form = container.querySelector('[data-table-filter-form]');
        if (!(form instanceof HTMLFormElement)) return false;

        const action = new URL(form.getAttribute('action') || responseUrl, responseUrl);
        return action.origin === currentAction.origin && action.pathname === currentAction.pathname;
    });
};

const showError = (container) => {
    let message = container.querySelector('[data-table-async-error]');
    const results = container.querySelector('[data-table-scroll]');

    if (!message && results) {
        message = document.createElement('p');
        message.className = 'admin-data-table__async-error';
        message.setAttribute('role', 'alert');
        message.dataset.tableAsyncError = '';
        message.textContent = t('The table could not be updated. Please try again.');
        results.prepend(message);
    }
};

const clearError = (container) => {
    container.querySelector('[data-table-async-error]')?.remove();
};

const setLoading = (container, isLoading) => {
    container.classList.toggle('is-loading', isLoading);
    container.setAttribute('aria-busy', String(isLoading));
};

const updateTable = async (container, form, url, historyMode = 'push', force = false) => {
    if (!force && activeRequests.get(container)?.requestedUrl === url.href) return false;
    activeRequests.get(container)?.abort();

    const controller = new AbortController();
    controller.requestedUrl = url.href;
    activeRequests.set(container, controller);
    clearError(container);
    setLoading(container, true);

    try {
        const response = await fetch(url.href, {
            credentials: 'same-origin',
            headers: {
                Accept: 'text/html',
                'X-Requested-With': 'XMLHttpRequest',
            },
            signal: controller.signal,
        });
        if (restoreAuthentication(response)) return false;

        const responseUrl = new URL(response.url || url.href);
        if (response.redirected && !isSameRoute(responseUrl, form)) {
            window.location.assign(responseUrl.href);
            return false;
        }

        if (!response.ok) throw new Error(`Table request failed with status ${response.status}.`);
        if (!response.headers.get('content-type')?.includes('text/html')) {
            throw new Error('The table request returned an unsupported response.');
        }

        const responseDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
        const responseContainer = findResponseTable(responseDocument, form, responseUrl);
        const currentScroll = container.querySelector('[data-table-scroll]');
        const responseScroll = responseContainer?.querySelector('[data-table-scroll]');
        const currentFooter = container.querySelector('[data-data-table-footer]');
        const responseFooter = responseContainer?.querySelector('[data-data-table-footer]');

        if (!currentScroll || !responseScroll || !currentFooter || !responseFooter) {
            throw new Error('The table response was incomplete.');
        }

        currentScroll.replaceChildren(...[...responseScroll.childNodes].map((node) => node.cloneNode(true)));
        currentFooter.replaceWith(responseFooter.cloneNode(true));
        synchronizeFilterForm(form, url);
        synchronizePageSize(container, url);
        initializeAdminDropdowns();
        initializeChronoSelects();
        initializeNrcSelectors();

        if (historyMode === 'push' && url.href !== window.location.href) {
            window.history.pushState(window.history.state, '', url.href);
        } else if (historyMode === 'replace' && url.href !== window.location.href) {
            window.history.replaceState(window.history.state, '', url.href);
        }

        initializeAdminDataTables(container);
        return true;
    } catch (error) {
        if (error?.name !== 'AbortError') {
            console.error('Unable to update the data table.', error);
            showError(container);
        }
        return false;
    } finally {
        if (activeRequests.get(container) === controller) {
            activeRequests.delete(container);
            setLoading(container, false);
        }
    }
};

export const refreshAdminDataTable = (container) => {
    const form = container?.querySelector('[data-table-filter-form]');
    if (!(form instanceof HTMLFormElement)) return Promise.resolve(false);
    return updateTable(container, form, new URL(window.location.href), 'none', true);
};

const initializeContainer = (container) => {
    if (container.hasAttribute('data-table-custom-ajax') || initializedContainers.has(container)) return;
    initializedContainers.add(container);

    const form = container.querySelector('[data-table-filter-form]');
    if (!(form instanceof HTMLFormElement)) return;

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        updateTable(container, form, buildFormUrl(form));
    });

    container.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;

        const clearLink = event.target.closest('[data-table-clear-filters]');
        const paginationLink = event.target.closest('[data-table-pagination] a[href]');
        const link = clearLink ?? paginationLink;

        if (!(link instanceof HTMLAnchorElement)
            || event.defaultPrevented
            || event.button !== 0
            || event.metaKey
            || event.ctrlKey
            || event.shiftKey
            || event.altKey
            || link.target
            || link.hasAttribute('download')) {
            return;
        }

        const url = clearLink
            ? buildClearUrl(clearLink)
            : buildPaginationUrl(link);

        if (!isSameRoute(url, form)) return;

        event.preventDefault();
        updateTable(container, form, url);
    });

    container.addEventListener('change', (event) => {
        if (!(event.target instanceof HTMLInputElement)
            || !event.target.matches('[data-table-page-size] [data-dropdown-value]')) return;

        const url = buildFormUrl(form);
        url.searchParams.set('per_page', event.target.value);
        url.searchParams.delete('page');
        updateTable(container, form, url);
    });
};

export const initializeAdminDataTableAjax = () => {
    document.querySelectorAll('[data-data-table]').forEach(initializeContainer);

    if (historyListenerInitialized) return;
    historyListenerInitialized = true;

    document.addEventListener('admin:navigate', () => {
        document.querySelectorAll('[data-data-table]').forEach((container) => activeRequests.get(container)?.abort());
    });

    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);

        document.querySelectorAll('[data-data-table]').forEach((container) => {
            if (container.hasAttribute('data-table-custom-ajax')) return;
            const form = container.querySelector('[data-table-filter-form]');
            if (!(form instanceof HTMLFormElement) || !isSameRoute(url, form)) return;

            synchronizeFilterForm(form, url);
            synchronizePageSize(container, url);
            updateTable(container, form, url, 'none');
        });
    });
};
