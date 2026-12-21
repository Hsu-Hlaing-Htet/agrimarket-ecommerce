import { t } from './i18n.js';

const animationDurationMs = (element) => {
    const durations = window.getComputedStyle(element).animationDuration
        .split(',')
        .map((duration) => {
            const value = Number.parseFloat(duration);
            if (!Number.isFinite(value)) return 0;
            return duration.trim().endsWith('ms') ? value : value * 1000;
        });

    return Math.max(0, ...durations);
};

const focusDialog = (dialog) => {
    const target = dialog.querySelector('[aria-invalid="true"]')
        ?? dialog.querySelector('[data-dialog-initial-focus]')
        ?? dialog.querySelector('[autofocus]')
        ?? dialog.querySelector('[data-dialog-close]')
        ?? dialog.querySelector('button, input, select, textarea, a[href]');

    if (target instanceof HTMLElement) target.focus({ preventScroll: true });
};

const orderDialogActions = (dialog) => {
    const groups = [...dialog.querySelectorAll('.form-actions, .farmer-actions, .admin-user-modal-actions, .admin-category-modal-actions')];
    const contentForm = dialog.querySelector('.ui-modal__content > form');
    if (contentForm) groups.push(contentForm);

    groups.forEach(group => {
        const actions = [...group.children].filter(child => child.matches('button, a'));
        const cancel = actions.find(action => action.hasAttribute('data-dialog-close'));
        if (cancel && actions[0] !== cancel) group.insertBefore(cancel, actions[0]);
    });
};

const openDialog = (dialog) => {
    if (dialog.open) return;

    orderDialogActions(dialog);
    dialog.showModal();
    window.requestAnimationFrame(() => {
        if (dialog.open) focusDialog(dialog);
    });
};

const closeDialog = (dialog) => {
    if (!dialog.open || dialog.dataset.dialogState === 'closing') return;

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        dialog.close();
        return;
    }

    dialog.dataset.dialogState = 'closing';

    let timer;
    const cleanup = () => {
        window.clearTimeout(timer);
        dialog.removeEventListener('animationend', finishOnAnimationEnd);
        dialog.removeAttribute('data-dialog-state');
    };
    const finish = () => {
        if (dialog.open) dialog.close();
    };
    const finishOnAnimationEnd = (event) => {
        if (event.target === dialog && event.animationName === 'ui-modal-close') finish();
    };

    dialog.addEventListener('animationend', finishOnAnimationEnd);
    dialog.addEventListener('close', cleanup, { once: true });
    timer = window.setTimeout(finish, animationDurationMs(dialog) + 100);
};

export const initializeDialogs = () => {
    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;

        const openButton = event.target.closest('[data-dialog-open]');
        if (openButton instanceof HTMLElement) {
            const dialog = document.getElementById(openButton.dataset.dialogOpen);
            if (dialog instanceof HTMLDialogElement) {
                event.preventDefault();
                openDialog(dialog);
                return;
            }
        }

        const closeButton = event.target.closest('[data-dialog-close]');
        if (closeButton instanceof HTMLElement) {
            const dialog = closeButton.closest('dialog');
            if (dialog instanceof HTMLDialogElement) {
                event.preventDefault();
                closeDialog(dialog);
                return;
            }
        }

        const backdropDialog = event.target.closest('dialog[data-close-on-backdrop]');
        if (backdropDialog instanceof HTMLDialogElement && event.target === backdropDialog) {
            closeDialog(backdropDialog);
        }
    });

    document.addEventListener('cancel', (event) => {
        const dialog = event.target;
        if (!(dialog instanceof HTMLDialogElement) || !dialog.hasAttribute('data-close-on-backdrop')) return;

        event.preventDefault();
        closeDialog(dialog);
    }, true);

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-modal-form]')) return;

        const submitButton = form.querySelector('[data-modal-submit]');
        if (!(submitButton instanceof HTMLButtonElement) || submitButton.disabled) return;

        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');

        const label = submitButton.querySelector('[data-modal-submit-label]');
        if (label) label.textContent = t(submitButton.dataset.modalLoadingText || 'Saving...');
    });

    document.querySelectorAll('dialog[data-dialog-open-on-load]').forEach(openDialog);
};
