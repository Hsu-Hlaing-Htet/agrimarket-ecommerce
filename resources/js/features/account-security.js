import { clearInlineError } from './inline-validation.js';
import { setPasswordVisible } from './password-toggle.js';

const resetSecurityForm = (form, root) => {
    form.reset();
    form.querySelectorAll('input:not([type="hidden"])').forEach((input) => {
        if (input.name === 'email') input.value = root.dataset.currentEmail ?? '';
        if (input.type === 'password' || input.type === 'text') input.value = '';
        clearInlineError(input);
    });
    form.querySelectorAll('[data-password-control]').forEach((control) => setPasswordVisible(control, false));
};

const showForm = (root, active) => {
    for (const type of ['email', 'password']) {
        const form = root.querySelector(`[data-security-form="${type}"]`);
        const view = root.querySelector(`[data-security-view="${type}"]`);
        const button = root.querySelector(`[data-security-edit="${type}"]`);
        const editing = type === active;
        if (form) {
            if (!editing && !form.hidden) resetSecurityForm(form, root);
            form.hidden = !editing;
        }
        if (view) view.hidden = editing;
        if (button) {
            button.hidden = editing;
            button.setAttribute('aria-expanded', String(editing));
        }
    }
};

document.addEventListener('click', (event) => {
    const button = event.target.closest?.('[data-security-edit], [data-security-cancel]');
    const root = button?.closest('[data-account-security]');
    if (!root) return;

    if (button.matches('[data-security-edit]')) {
        const type = button.dataset.securityEdit;
        showForm(root, type);
        root.querySelector(`[data-security-form="${type}"] input:not([type="hidden"])`)?.focus();
        return;
    }

    const form = button.closest('[data-security-form]');
    showForm(root, null);
    root.querySelector(`[data-security-edit="${form?.dataset.securityForm}"]`)?.focus();
});
