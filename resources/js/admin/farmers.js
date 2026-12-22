import { visitAdminPage } from './navigation.js';
import { restoreAuthentication } from '../features/async-auth.js';
import { t } from '../features/i18n.js';
import { showFormValidationErrors } from '../features/inline-validation.js';
const notify = (variant, message) => window.AgriMarketToasts?.show({ variant, message });
let pendingCountRequest = false;

const syncPendingCount = (value) => {
    if (value === null || value === undefined || value === '') return;
    const count = Number(value);
    if (!Number.isInteger(count) || count < 0) return;
    document.querySelectorAll('[data-farmer-pending-count]').forEach((badge) => {
        badge.textContent = String(count);
        badge.setAttribute('aria-label', t(':count pending applications', { count }));
        badge.hidden = count === 0;
    });
};

const refreshPendingCount = async () => {
    const tabs = document.querySelector('[data-farmer-pending-url]');
    if (!tabs || document.hidden || pendingCountRequest) return;
    pendingCountRequest = true;
    try {
        const response = await fetch(tabs.dataset.farmerPendingUrl, {
            credentials: 'same-origin', headers: { Accept: 'application/json' }, cache: 'no-store',
        });
        if (response.ok && response.headers.get('content-type')?.includes('application/json')) {
            syncPendingCount((await response.json()).pending_count);
        }
    } finally {
        pendingCountRequest = false;
    }
};

window.setInterval(() => { refreshPendingCount().catch(() => {}); }, 15_000);
document.addEventListener('visibilitychange', () => { if (!document.hidden) refreshPendingCount().catch(() => {}); });

document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey || !(event.target instanceof Element)) return;
    if (event.target.closest('a, button, input, select, textarea, form')) return;
    event.target.closest('[data-farmer-row]')?.querySelector('[data-farmer-link]')?.click();
});
document.addEventListener('keydown', (event) => {
    if (['Enter', ' '].includes(event.key) && event.target instanceof Element && event.target.matches('[data-farmer-row]')) {
        event.preventDefault();
        event.target.querySelector('[data-farmer-link]')?.click();
    }
});
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (form.matches('[data-farmer-filter]')) {
        event.preventDefault();
        const url = new URL(form.action);
        url.search = new URLSearchParams(new FormData(form)).toString();
        await visitAdminPage(url, 'push-preserve');
        return;
    }
    if (!form.matches('[data-farmer-action]')) return;
    event.preventDefault();
    if (form.dataset.busy === 'true') return;
    form.dataset.busy = 'true';
    const buttons = [...form.querySelectorAll('button')];
    buttons.forEach(button => { button.disabled = true; });
    form.setAttribute('aria-busy', 'true');
    const submit = form.querySelector('[type=submit]');
    const submitLabel = submit.textContent;
    submit.textContent = t('Saving…');
    const errorBox = form.querySelector('[data-farmer-error]');
    errorBox.hidden = true;
    try {
        const response = await fetch(form.getAttribute('action'), { method:'POST', body:new FormData(form), credentials:'same-origin', headers:{ Accept:'application/json', 'X-Requested-With':'XMLHttpRequest' } });
        if (restoreAuthentication(response)) return;
        const data = await response.json();
        if (!response.ok) {
            if (response.status >= 500) throw new Error(t('The action could not be completed.'));
            const unmatched = showFormValidationErrors(form, data.errors);
            const failure = new Error(unmatched[0] || t('The action could not be completed.'));
            failure.fieldErrors = Object.keys(data.errors ?? {}).length > 0 && unmatched.length === 0;
            throw failure;
        }
        syncPendingCount(data.pending_count);
        form.closest('dialog')?.close();
        await visitAdminPage(new URL(window.location.href), 'refresh');
        notify('success', data.message);
    } catch (error) {
        if (error.fieldErrors) return;
        const message = error.message || t('Unable to connect. Please try again.');
        errorBox.textContent = message;
        errorBox.hidden = false;
        notify('error', message);
    } finally {
        submit.textContent = submitLabel;
        form.dataset.busy = 'false';
        form.removeAttribute('aria-busy');
        buttons.forEach(button => { button.disabled = false; });
    }
});
