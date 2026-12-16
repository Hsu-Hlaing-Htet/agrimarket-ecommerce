import { initializeChronoSelects, validateChronoSelects } from '../admin/chrono-select.js';
import { initializeAdminDashboard } from '../admin/dashboard.js';
import { initializeAdminDataTables } from '../admin/data-table.js';
import { initializeAdminDropdowns } from '../admin/dropdown-select.js';
let pending = null;
const load = async (url, push = true) => {
    const root = document.querySelector('[data-sales-report]');
    if (!root) return;
    pending?.abort();
    const controller = new AbortController(); pending = controller;
    root.setAttribute('aria-busy', 'true');
    const error = root.querySelector('[data-sales-error]'); error.hidden = true;
    try {
        const response = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: controller.signal, credentials: 'same-origin' });
        if (!response.ok) {
            const result = await response.json().catch(() => ({}));
            throw new Error(Object.values(result.errors || {}).flat()[0] || result.message || 'The report could not be updated.');
        }
        const next = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector('[data-sales-report]');
        if (!next || !root.isConnected) throw new Error('The report could not be updated.');
        // Keep the current chart and sparklines when their actual inputs have not changed.
        next.querySelectorAll('[data-dashboard-line], [data-sparkline]').forEach((element, index) => {
            const old = root.querySelectorAll('[data-dashboard-line], [data-sparkline]')[index];
            if (old && JSON.stringify(old.dataset) === JSON.stringify(element.dataset)) element.replaceWith(old.cloneNode(true));
        });
        const scroll = window.scrollY;
        root.querySelectorAll('[data-chrono-select]').forEach(calendar => calendar.dispatchEvent(new Event('chrono:close')));
        root.replaceWith(next);
        if (push && url.href !== window.location.href) window.history.pushState(null, '', url.href);
        next.querySelectorAll('[data-dashboard-line], [data-sparkline]').forEach(element => {
            if (element.querySelector('svg, path')) element.dataset.salesRendered = 'true';
        });
        // Initialize only newly changed chart inputs using the existing shared renderer.
        const fresh = document.createElement('div');
        const markers = [];
        next.querySelectorAll('[data-dashboard-line], [data-sparkline]').forEach(element => {
            if (element.dataset.salesRendered) { delete element.dataset.salesRendered; return; }
            const marker = document.createComment('chart'); element.replaceWith(marker); fresh.append(element); markers.push([marker,element]);
        });
        initializeAdminDashboard(fresh);
        markers.forEach(([marker, element]) => marker.replaceWith(element));
        initializeAdminDropdowns(); initializeChronoSelects(); initializeAdminDataTables(next);
        window.scrollTo(0, scroll);
    } catch (failure) {
        if (failure.name !== 'AbortError' && root.isConnected) { error.textContent = failure.message; error.hidden = false; }
    } finally { if (pending === controller) { pending = null; document.querySelector('[data-sales-report]')?.removeAttribute('aria-busy'); } }
};
const formUrl = (form) => {
    const url = new URL(window.location.href);
    for (const [key,value] of new FormData(form)) url.searchParams.set(key,value);
    const kind = form.dataset.salesForm;
    if (kind) url.searchParams.delete(form.dataset.salesPage || (kind === 'product' ? 'products_page' : 'transactions_page'));
    else { [...url.searchParams.keys()].filter(key => key.endsWith('_page') && !key.endsWith('_per_page')).forEach(key => url.searchParams.delete(key)); }
    url.searchParams.delete('export'); return url;
};
document.addEventListener('submit', event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.closest('[data-sales-report]')) return;
    event.preventDefault(); event.stopImmediatePropagation();
    if (!validateChronoSelects(form)) {
        const error = form.closest('[data-sales-report]').querySelector('[data-sales-error]');
        error.textContent = 'Select valid start and end dates. The end date must be on or after the start date and not in the future.'; error.hidden = false; return;
    }
    load(formUrl(form));
}, true);
document.addEventListener('click', event => {
    if (!(event.target instanceof Element) || !event.target.closest('[data-sales-report]') || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('[data-sales-link], [data-table-pagination] a');
    const reset = event.target.closest('[data-sales-reset]');
    const refresh = event.target.closest('[data-sales-refresh]');
    if (!link && !reset && !refresh) return;
    event.preventDefault(); event.stopImmediatePropagation();
    const url = new URL(link?.href || window.location.href);
    if (reset) {
        const kind = reset.dataset.salesReset;
        [kind+'_search',kind+'_sort',kind+'_direction',kind+'_per_page',kind==='product'?'category':'method',kind==='product'?'products_page':'transactions_page'].forEach(key => url.searchParams.delete(key));
    }
    load(url, !refresh);
}, true);
document.addEventListener('change', event => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || !input.closest('[data-sales-report]') || !input.matches('[data-table-page-size] [data-dropdown-value]')) return;
    event.stopImmediatePropagation();
    const section = input.closest('[data-sales-section]');
    const kind = section.dataset.salesSection;
    const url = new URL(window.location.href); url.searchParams.set(kind+'_per_page',input.value); url.searchParams.delete(section.dataset.salesPage || (kind==='product'?'products_page':'transactions_page')); load(url);
}, true);
window.addEventListener('popstate', () => { if (document.querySelector('[data-sales-report]')) load(new URL(window.location.href),false); });
document.addEventListener('admin:navigate', () => pending?.abort());
