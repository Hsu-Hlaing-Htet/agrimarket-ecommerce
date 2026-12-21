import { t } from './i18n.js';
import { restoreAuthentication } from './async-auth.js';
import { initializeAdminDropdowns } from '../admin/dropdown-select.js';

// Keep ordinary links and GET forms as the no-JavaScript fallback.
const requests = new WeakMap();

const samePage = (url, root) => url.origin === location.origin
    && url.pathname === new URL(root.dataset.ajaxListing, location.href).pathname;

const load = async (root, url, history = 'push', force = false) => {
    const pending = requests.get(root);
    if (!force && pending?.url === url.href) return;
    pending?.controller.abort();

    const controller = new AbortController();
    requests.set(root, { url: url.href, controller });
    root.setAttribute('aria-busy', 'true');
    root.querySelector('[data-ajax-error]')?.remove();

    try {
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            signal: controller.signal,
        });
        if (restoreAuthentication(response)) return;
        if (response.redirected && !samePage(new URL(response.url), root)) {
            location.assign(response.url);
            return;
        }
        if (!response.ok || !response.headers.get('content-type')?.includes('text/html')) {
            throw new Error(t('Results could not be loaded. Please try again.'));
        }

        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const incoming = page.querySelector('[data-ajax-listing]');
        const currentParts = [...root.querySelectorAll('[data-ajax-part]')];
        if (!incoming || !currentParts.every(part => incoming.querySelector(`[data-ajax-part="${part.dataset.ajaxPart}"]`))) {
            throw new Error(t('Results could not be loaded. Please try again.'));
        }
        if (requests.get(root)?.controller !== controller) return;

        const focused = document.activeElement;
        const focusedPart = focused?.closest?.('[data-ajax-part]');
        const focusedId = focusedPart && root.contains(focusedPart) ? focused.id : null;
        currentParts.forEach(part => {
            part.replaceWith(incoming.querySelector(`[data-ajax-part="${part.dataset.ajaxPart}"]`).cloneNode(true));
        });
        initializeAdminDropdowns();
        const mobileFilter = root.querySelector('[data-shop-open]');
        const nextMobileFilter = incoming.querySelector('[data-shop-open]');
        if (mobileFilter && nextMobileFilter) {
            mobileFilter.querySelector('span')?.remove();
            const indicator = nextMobileFilter.querySelector('span');
            if (indicator) mobileFilter.append(indicator.cloneNode(true));
        }
        if (focusedId) root.querySelector(`#${CSS.escape(focusedId)}`)?.focus({ preventScroll: true });
        if (history === 'push' && url.href !== location.href) historyPush(url);
    } catch (error) {
        if (error.name === 'AbortError') return;
        const message = document.createElement('p');
        message.dataset.ajaxError = '';
        message.className = 'field-error';
        message.setAttribute('role', 'alert');
        message.textContent = error.message;
        root.querySelector('[data-ajax-part="results"]')?.prepend(message);
    } finally {
        if (requests.get(root)?.controller === controller) {
            requests.delete(root);
            root.removeAttribute('aria-busy');
        }
    }
};

const historyPush = url => window.history.pushState(window.history.state, '', url.href);

document.addEventListener('submit', event => {
    const form = event.target;
    const root = form instanceof HTMLFormElement ? form.closest('[data-ajax-listing]') : null;
    if (!root || form.method.toLowerCase() !== 'get') return;
    const url = new URL(form.action, location.href);
    if (!samePage(url, root)) return;
    event.preventDefault();
    url.search = new URLSearchParams(new FormData(form)).toString();
    load(root, url);
});

document.addEventListener('click', event => {
    if (!(event.target instanceof Element) || event.defaultPrevented || event.button !== 0
        || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('[data-ajax-listing] [data-ajax-link], [data-ajax-listing] [data-ajax-pagination] a[href]');
    if (!(link instanceof HTMLAnchorElement) || link.target || link.hasAttribute('download')) return;
    const root = link.closest('[data-ajax-listing]');
    const url = new URL(link.href, location.href);
    if (!samePage(url, root)) return;
    event.preventDefault();
    load(root, url);
});

window.addEventListener('popstate', () => {
    document.querySelectorAll('[data-ajax-listing]').forEach(root => {
        const url = new URL(location.href);
        if (samePage(url, root)) load(root, url, 'none');
    });
});

document.addEventListener('listing:refresh', event => {
    const root = event.target.closest?.('[data-ajax-listing]');
    if (root && samePage(new URL(location.href), root)) load(root, new URL(location.href), 'none', true);
});
