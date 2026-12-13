import { visitAdminPage } from './navigation.js';
const notify = (variant, message) => window.AgriMarketToasts?.show({ variant, message });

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
        await visitAdminPage(url);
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
    submit.textContent = 'Saving…';
    const errorBox = form.querySelector('[data-farmer-error]');
    errorBox.hidden = true;
    try {
        const response = await fetch(form.getAttribute('action'), { method:'POST', body:new FormData(form), headers:{ Accept:'application/json' } });
        const data = await response.json();
        if (!response.ok) throw new Error(Object.values(data.errors ?? {}).flat().join(' ') || data.message || 'The action could not be completed.');
        form.closest('dialog')?.close();
        await visitAdminPage(new URL(window.location.href), 'none');
        notify('success', data.message);
    } catch (error) {
        const message = error.message || 'Unable to connect. Please try again.';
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
