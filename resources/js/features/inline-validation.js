import { t } from './i18n.js';

let nextErrorId = 0;

const field = control => control.closest('.form-field') ?? control.parentElement;

export const placeServerErrors = (root = document) => {
    root.querySelectorAll('[data-form-errors]').forEach(summary => {
        const nearbyForm = summary.nextElementSibling?.matches('form')
            ? summary.nextElementSibling : summary.parentElement?.querySelector('form');
        const scope = summary.closest('form') ?? nearbyForm ?? summary.parentElement;
        if (!scope) return;
        const controls = [...scope.querySelectorAll('[name]')];

        summary.querySelectorAll('[data-error-field]').forEach(item => {
            const name = item.dataset.errorField;
            const bracketName = name?.replace(/\.([^.]*)/g, '[$1]');
            const arrayName = name?.replace(/\.\d+(?=\.|$)/g, '[]').replace(/\.([^.]*)/g, '[$1]');
            const control = controls.find(input => input.name === name
                || input.name === bracketName || input.name === arrayName);
            if (!(control instanceof HTMLElement)) return;

            const target = control.matches('[data-dropdown-value]')
                ? control.closest('[data-admin-dropdown-select]')?.querySelector('[data-dropdown-trigger]') ?? control
                : control.matches('[data-date-wheel-input]')
                    ? control.closest('[data-date-wheel]')?.querySelector('[data-date-wheel-trigger]') ?? control
                : control.matches('[data-nrc-value]')
                    ? control.closest('[data-nrc-selector]')?.querySelector('[data-nrc-number]') ?? control
                    : control;
            const container = target.closest('.form-field, .admin-nrc-field, .role-choice, fieldset') ?? target.parentElement;
            if (!container) return;

            const message = item.textContent.trim();
            if (name === 'password' && [...scope.querySelectorAll('.field-error:not([hidden])')]
                .some(error => error.textContent.trim() === message)) {
                item.remove();
                return;
            }
            const existing = [...container.querySelectorAll('.field-error:not([hidden])')]
                .find(error => error.textContent.trim() === message);
            if (!existing) {
                const error = document.createElement('span');
                error.className = 'field-error';
                error.dataset.serverFieldError = '';
                error.id = `${target.id || 'field'}-server-error-${++nextErrorId}`;
                error.setAttribute('role', 'alert');
                error.textContent = message;
                container.append(error);
                addDescription(target, error.id);
            } else {
                existing.dataset.serverFieldError = '';
                existing.id ||= `${target.id || 'field'}-server-error-${++nextErrorId}`;
                addDescription(target, existing.id);
            }
            target.setAttribute('aria-invalid', 'true');
            item.remove();
        });

        if (!summary.querySelector('li')) summary.remove();
    });
    root.querySelectorAll('.form-field .field-error:not([hidden])').forEach(error => {
        if (!error.hasAttribute('data-client-field-error')) error.dataset.serverFieldError = '';
        const container = error.closest('.form-field');
        const control = container?.querySelector('[aria-invalid="true"], [data-dropdown-trigger], input:not([type="hidden"]), textarea, select');
        if (!(control instanceof HTMLElement)) return;
        error.id ||= `${control.id || 'field'}-server-error-${++nextErrorId}`;
        control.setAttribute('aria-invalid', 'true');
        addDescription(control, error.id);
    });
};

const addDescription = (control, id) => {
    const ids = new Set((control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
    ids.add(id);
    control.setAttribute('aria-describedby', [...ids].join(' '));
};

const removeDescription = (control, id) => {
    const ids = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(value => value && value !== id);
    if (ids.length) control.setAttribute('aria-describedby', ids.join(' '));
    else control.removeAttribute('aria-describedby');
};

const invalidMessage = (control) => {
    const label = field(control)?.querySelector('label, legend')?.textContent?.replace(/\*/g, '').trim() || t('This field');
    if (control.type === 'file' && control.validity.customError) return control.validationMessage;
    if (control.validity.valueMissing) return t(':attribute is required.', { attribute: label });
    if (control.validity.typeMismatch && control.type === 'email') return t('Enter a valid email address.');
    if (control.validity.tooShort) return t(':attribute must be at least :count characters.', { attribute: label, count: control.minLength });
    if (control.validity.tooLong) return t(':attribute must be no more than :count characters.', { attribute: label, count: control.maxLength });
    if (control.validity.rangeUnderflow) return t(':attribute must be at least :value.', { attribute: label, value: control.min });
    if (control.validity.rangeOverflow) return t(':attribute must be no more than :value.', { attribute: label, value: control.max });
    if (control.validity.patternMismatch || control.validity.stepMismatch || control.validity.badInput || control.validity.typeMismatch) {
        return t('Enter a valid value for :attribute.', { attribute: label });
    }
    return t('Enter a valid value for :attribute.', { attribute: label });
};

export const clearInlineError = control => {
    const container = field(control);
    if (!container) return;
    container.querySelectorAll('[data-client-field-error], [data-server-field-error]').forEach(error => {
        removeDescription(control, error.id);
        error.remove();
    });
    const dropdownError = container.querySelector('[data-dropdown-error]');
    if (dropdownError) dropdownError.hidden = true;
    control.removeAttribute('aria-invalid');
    control.removeAttribute('data-server-invalid');
};

export const showInlineError = (control, message) => {
    const container = field(control);
    if (!container) return;
    const dropdownError = container.querySelector('[data-dropdown-error]');
    if (control.matches('[data-dropdown-trigger]') && dropdownError) {
        dropdownError.textContent = message;
        dropdownError.hidden = false;
        control.setAttribute('aria-invalid', 'true');
        addDescription(control, dropdownError.id);
        return;
    }

    container.querySelectorAll('[data-server-field-error]').forEach(serverError => {
        removeDescription(control, serverError.id);
        serverError.remove();
    });

    let error = container.querySelector('[data-client-field-error]');
    if (!error) {
        error = document.createElement('span');
        error.className = 'field-error';
        error.dataset.clientFieldError = '';
        error.id = `${control.id || 'field'}-client-error-${++nextErrorId}`;
        error.setAttribute('role', 'alert');
        const requirements = container.querySelector('[data-password-requirements]');
        if (requirements) container.insertBefore(error, requirements);
        else container.append(error);
    }
    error.textContent = message;
    control.setAttribute('aria-invalid', 'true');
    addDescription(control, error.id);
};

export const showFormValidationErrors = (form, errors) => {
    const unmatched = [];
    let firstInvalid = null;
    const controls = [...form.querySelectorAll('[name]')];
    for (const [name, messages] of Object.entries(errors ?? {})) {
        const bracketName = name.replace(/\.([^.]*)/g, '[$1]');
        const control = controls.find(input => input.name === name || input.name === bracketName);
        for (const message of Array.isArray(messages) ? messages : [messages]) {
            if (!control) { unmatched.push(message); continue; }
            const target = control.matches('[data-dropdown-value]')
                ? control.closest('[data-admin-dropdown-select]')?.querySelector('[data-dropdown-trigger]') ?? control
                : control.matches('[data-date-wheel-input]')
                    ? control.closest('[data-date-wheel]')?.querySelector('[data-date-wheel-trigger]') ?? control
                : control.matches('[data-nrc-value]')
                    ? control.closest('[data-nrc-selector]')?.querySelector('[data-nrc-number]') ?? control
                : control;
            showInlineError(target, message);
            firstInvalid ??= target;
        }
    }
    firstInvalid?.focus({ preventScroll: false });
    return unmatched;
};

export const safeFailureMessage = (response, result, fallback) => {
    if (response.status >= 500) return t(fallback);
    const fieldMessage = Object.values(result?.errors ?? {}).flat()[0];
    return typeof fieldMessage === 'string' ? fieldMessage
        : typeof result?.message === 'string' && response.status < 500 ? t(result.message)
            : t(fallback);
};

export const validateControl = (control, { changed = false } = {}) => {
    if (control.disabled || control.type === 'hidden') return true;
    if (!changed && field(control)?.querySelector('[data-server-field-error]') && control.getAttribute('aria-invalid') === 'true') return false;
    if (control.required && ['text', 'tel', 'email', 'password', 'textarea'].includes(control.type)
        && control.value.trim() === '') {
        const label = field(control)?.querySelector('label, legend')?.textContent?.replace(/\*/g, '').trim() || t('This field');
        showInlineError(control, t(':attribute is required.', { attribute: label }));
        return false;
    }
    if (control.checkValidity()) {
        clearInlineError(control);
        return true;
    }

    showInlineError(control, invalidMessage(control));
    return false;
};

let sharedValidationInitialized = false;

export const initializeInlineValidation = () => {
    placeServerErrors();
    if (sharedValidationInitialized) return;
    sharedValidationInitialized = true;

    const editable = (target) => target instanceof HTMLInputElement
        || target instanceof HTMLTextAreaElement
        || target instanceof HTMLSelectElement;
    const eligible = (control) => editable(control)
        && !control.disabled
        && !['hidden', 'radio', 'checkbox', 'submit', 'button'].includes(control.type)
        && Boolean(control.closest('form .form-field'))
        && !control.closest('[data-register-flow]')
        && !control.closest('[data-nrc-selector]')
        && !control.closest('[data-admin-dropdown-select]');

    document.addEventListener('focusout', (event) => {
        if (eligible(event.target)) validateControl(event.target);
    });

    document.addEventListener('input', (event) => {
        const control = event.target;
        if (eligible(control) && control.getAttribute('aria-invalid') === 'true') {
            validateControl(control, { changed: true });
        }
    });

    document.addEventListener('change', (event) => {
        const control = event.target;
        if (eligible(control) && control.getAttribute('aria-invalid') === 'true') {
            validateControl(control, { changed: true });
        }
        if (control instanceof HTMLInputElement && control.matches('[data-dropdown-value]') && control.value) {
            const trigger = control.closest('[data-admin-dropdown-select]')?.querySelector('[data-dropdown-trigger]');
            if (trigger?.getAttribute('aria-invalid') === 'true') clearInlineError(trigger);
        }
    });

    document.addEventListener('invalid', (event) => {
        const control = event.target;
        if (!eligible(control)) return;
        event.preventDefault();
        if (field(control)?.querySelector('[data-server-field-error]') && control.getAttribute('aria-invalid') === 'true') return;
        showInlineError(control, invalidMessage(control));
    }, true);
};

export const validateStep = container => {
    let firstInvalid = null;
    container.querySelectorAll('input:not([type="hidden"]), textarea, select').forEach(control => {
        if (control.matches('[data-farm-products] input') && control !== control.closest('[data-farm-products]').querySelector('input')) return;
        if (!validateControl(control)) firstInvalid ??= control;
    });
    container.querySelectorAll('[data-admin-dropdown-select]').forEach(dropdown => {
        const trigger = dropdown.querySelector('[data-dropdown-trigger]');
        const value = dropdown.querySelector('[data-dropdown-value]');
        if (!trigger || trigger.disabled) return;
        if (trigger.dataset.serverInvalid === 'true' && dropdown.closest('.form-field')?.querySelector('[data-server-field-error]')) {
            firstInvalid ??= trigger;
            return;
        }
        if (trigger.getAttribute('aria-required') !== 'true') return;
        if (!value?.value) {
            showInlineError(trigger, t('Choose :label.', { label: trigger.dataset.dropdownLabel?.toLowerCase() || t('an option') }));
            firstInvalid ??= trigger;
        } else {
            clearInlineError(trigger);
        }
    });
    firstInvalid?.focus({ preventScroll: false });
    return firstInvalid === null;
};
