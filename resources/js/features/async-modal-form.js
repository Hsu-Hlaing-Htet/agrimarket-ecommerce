import { t } from './i18n.js';
import { visitAdminPage } from '../admin/navigation.js';
import { restoreAuthentication } from './async-auth.js';
import { placeServerErrors } from './inline-validation.js';

document.addEventListener('submit', async event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('dialog [data-modal-form], [data-async-form]')) return;
    event.preventDefault();
    if (form.dataset.processing === 'true') return;

    const dialog = form.closest('dialog');
    const button = form.querySelector('[type="submit"]');
    form.dataset.processing = 'true';
    if (button) {
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
    }

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (restoreAuthentication(response)) return;
        if (response.redirected && !['/admin/', '/farmer/'].some(prefix => new URL(response.url).pathname.startsWith(prefix))) {
            location.assign(response.url);
            return;
        }
        if (!response.ok || !response.headers.get('content-type')?.includes('text/html')) {
            throw new Error(response.status === 419 ? t('Session expired. Please sign in again.') : t('Changes could not be saved.'));
        }

        const documentResponse = new DOMParser().parseFromString(await response.text(), 'text/html');
        const returnedDialog = dialog ? documentResponse.getElementById(dialog.id) : null;
        const validationError = returnedDialog?.querySelector('.form-errors, [aria-invalid="true"]')
            ?? documentResponse.querySelector('#admin-content .form-errors, #admin-content .field-error');
        if (validationError) {
            if (returnedDialog) {
                dialog.replaceChildren(...[...returnedDialog.childNodes].map(node => node.cloneNode(true)));
                placeServerErrors(dialog);
                dialog.querySelector('[aria-invalid="true"]')?.focus({ preventScroll: true });
            }
            if (!returnedDialog) window.AgriMarketToasts?.show({ variant: 'error', message: t('Please correct the highlighted fields.') });
            return;
        }

        await visitAdminPage(new URL(location.href), 'refresh');
        const toast = documentResponse.querySelector('[data-toast]');
        window.AgriMarketToasts?.show({
            variant: toast?.dataset.toastVariant || 'success',
            title: toast?.querySelector('.toast__title')?.textContent?.trim(),
            message: toast?.querySelector('.toast__message')?.textContent?.trim() || t('Changes saved.'),
        });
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
