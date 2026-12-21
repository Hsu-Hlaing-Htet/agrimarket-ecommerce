import { restoreAuthentication } from '../features/async-auth.js';
import { refreshAdminDataTable } from './data-table-ajax.js';
import { t } from '../features/i18n.js';

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-feedback-visibility-form]')) return;
    event.preventDefault();
    if (form.dataset.processing === 'true') return;

    const button = form.querySelector('button[type="submit"]');
    const scope = form.closest('tr') ?? document.querySelector('#admin-content');
    form.dataset.processing = 'true';
    if (button) {
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
    }

    try {
        const actionUrl = form.getAttribute('action');
        if (!actionUrl) throw new Error(t('The feedback update URL is unavailable. Refresh the page.'));
        const response = await fetch(actionUrl, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (restoreAuthentication(response)) return;
        if (response.redirected) {
            window.location.assign(response.url);
            return;
        }
        const data = response.headers.get('content-type')?.includes('application/json')
            ? await response.json() : {};
        if (!response.ok) {
            const fieldError = Object.values(data.errors ?? {}).flat()[0];
            throw new Error(fieldError || data.message || `Feedback could not be updated (${response.status}).`);
        }

        const badge = scope?.querySelector('[data-feedback-visibility-badge]');
        const actions = scope?.querySelector('[data-feedback-visibility-actions]');
        if (!badge || !actions || typeof data.badge !== 'string' || typeof data.actions !== 'string') {
            throw new Error(t('The feedback response could not be confirmed. Refresh the page.'));
        }
        badge.innerHTML = data.badge;
        actions.innerHTML = data.actions;
        window.AgriMarketToasts?.show({ variant: 'success', message: data.message });

        const table = scope.closest('[data-data-table]');
        const filter = table?.querySelector('[name="status"]')?.value;
        const sort = table?.querySelector('[name="sort"]')?.value;
        if (table && (filter === 'visible' || filter === 'hidden' || sort === 'status')) {
            if (!await refreshAdminDataTable(table)) {
                window.AgriMarketToasts?.show({ variant: 'error', message: t('Feedback saved, but the table could not refresh.') });
            }
        }
    } catch (error) {
        window.AgriMarketToasts?.show({ variant: 'error', message: error.message });
    } finally {
        delete form.dataset.processing;
        if (button) {
            button.disabled = false;
            button.removeAttribute('aria-busy');
        }
    }
});
