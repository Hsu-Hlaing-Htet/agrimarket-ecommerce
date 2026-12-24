import { t } from './i18n.js';
export const setPasswordVisible = (control, visible) => {
    const input = control.querySelector('input');
    const button = control.querySelector('[data-password-toggle]');
    if (!input || !button) return;

    input.type = visible ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(visible));
    button.setAttribute('aria-label', t(visible ? 'Hide password' : 'Show password'));
    control.querySelector('[data-password-icon-show]').hidden = visible;
    control.querySelector('[data-password-icon-hide]').hidden = !visible;
};

const initializedControls = new WeakSet();
const initializePasswordToggles = () => {
    document.querySelectorAll('[data-password-control]').forEach(control => {
        if (initializedControls.has(control)) return;
        const button = control.querySelector('[data-password-toggle]');
        if (!button) return;
        initializedControls.add(control);
        button.hidden = false;
        button.addEventListener('click', () => {
            setPasswordVisible(control, control.querySelector('input').type === 'password');
        });
    });
};

initializePasswordToggles();
document.addEventListener('admin:navigate', () => queueMicrotask(initializePasswordToggles));

window.addEventListener('pagehide', () => {
    document.querySelectorAll('[data-password-control]').forEach(control => setPasswordVisible(control, false));
});
