import { t } from './i18n.js';
import { clearInlineError, showFormValidationErrors, validateControl, validateStep } from './inline-validation.js';

document.querySelectorAll('[data-register-flow]').forEach((form) => {
    const stages = ['personal', 'farm', 'kyc', 'review'];
    const sections = Object.fromEntries(stages.map(name => [name, form.querySelector(`[data-register-step="${name}"]`)]));
    const roles = [...form.querySelectorAll('input[name="role"]')];
    const roleStage = form.querySelector('[data-register-roles]');
    const continueButton = form.querySelector('[data-register-continue]');
    const navigation = form.querySelector('.register-flow__nav');
    const backButton = form.querySelector('[data-register-back]');
    const nextButton = form.querySelector('[data-register-next]');
    const submitButton = form.querySelector('[type="submit"]');
    const submitError = form.querySelector('[data-register-submit-error]');
    const title = document.querySelector('[data-register-title]');
    const description = document.querySelector('[data-register-description]');
    const password = form.querySelector('#password');
    const confirmation = form.querySelector('#password_confirmation');
    const phone = form.querySelector('#phone');
    const requirements = form.querySelector('[data-password-requirements]');
    const kyc = form.querySelector('[data-farm-kyc]');
    const customerNrc = form.querySelector('[data-customer-nrc]');

    // The farmer partial remains shared with profile editing.
    sections.kyc.append(kyc);

    const role = () => roles.find(input => input.checked)?.value;
    let stage = role() ? Math.max(0, stages.indexOf(form.dataset.errorStep)) : -1;
    let submitting = false;

    const errorStage = (name) => name === 'role' ? -1
        : name === 'farm' || name.startsWith('farm.') ? 1
            : ['nrc_number', 'nrc_document', 'farm_photo'].includes(name) ? 2 : 0;

    const updatePasswordRequirements = () => {
        const value = password.value;
        const checks = {
            length: value.length >= 12,
            letter: /\p{L}/u.test(value),
            number: /\p{N}/u.test(value),
        };
        requirements.querySelectorAll('[data-password-rule]').forEach(item => {
            item.dataset.met = String(checks[item.dataset.passwordRule]);
        });
        return checks;
    };

    const preparePersonalValidation = () => {
        const checks = updatePasswordRequirements();
        password.setCustomValidity(!password.value ? ''
            : !checks.length ? t('Use at least 12 characters.')
                : !checks.letter ? t('Include at least one letter.')
                    : !checks.number ? t('Include at least one number.') : '');
        confirmation.setCustomValidity(confirmation.value && confirmation.value !== password.value
            ? t('Passwords do not match.') : '');
        phone.setCustomValidity(phone.value && !/^\+?[0-9][0-9\s().-]{6,30}$/.test(phone.value)
            ? t('Enter a valid phone number.') : '');
    };

    const updateReview = () => {
        const values = [
            ['Full name', [form.querySelector('#first_name').value, form.querySelector('#last_name').value].filter(Boolean).join(' ')],
            ['Email', form.querySelector('#email').value],
            ['Phone number', phone.value],
            ['State / Region', form.querySelector('#state_region [data-dropdown-selected]')?.textContent?.trim()],
            ['Township', form.querySelector('#township [data-dropdown-selected]')?.textContent?.trim()],
            ['Registration address', form.querySelector('#address').value],
            ['Farm name', form.querySelector('#farm-name').value],
            ['Main products', [...form.querySelectorAll('[data-farm-products] input:checked')].map(input => input.value).join(', ')],
            ['NRC document', form.querySelector('#kyc-document').files[0]?.name],
            ['Farm photo', form.querySelector('#farm-photo').files[0]?.name],
        ];
        const summary = form.querySelector('[data-register-review]');
        summary.replaceChildren(...values.filter(([, value]) => value).map(([label, value]) => {
            const row = document.createElement('div');
            const term = document.createElement('dt');
            const detail = document.createElement('dd');
            term.textContent = t(label);
            detail.textContent = value;
            row.append(term, detail);
            return row;
        }));
    };

    const render = () => {
        const selected = role();
        const farmer = selected === 'FARMER';
        const choice = stage === -1;
        form.dataset.stage = choice ? 'choice' : stages[stage];
        roleStage.hidden = !choice;
        continueButton.hidden = !choice;
        continueButton.disabled = !selected;
        navigation.hidden = choice;
        title.textContent = t(choice ? 'Register as' : 'Create your account');
        description.textContent = t(choice ? 'Join AgriMarket as a customer or farmer.' : 'Fields marked required are needed to continue.');

        for (const [name, section] of Object.entries(sections)) {
            const visible = !choice && stages[stage] === name && (farmer || name === 'personal');
            section.hidden = !visible;
            section.querySelectorAll('input, textarea, select, button').forEach(control => {
                control.disabled = !visible;
            });
        }

        customerNrc.hidden = choice || farmer || stage !== 0;
        customerNrc.querySelectorAll('input, button').forEach(control => {
            control.disabled = customerNrc.hidden;
        });

        backButton.hidden = choice;
        nextButton.hidden = !farmer || choice || stage === stages.length - 1;
        submitButton.hidden = choice || (farmer && stage !== stages.length - 1);
        submitButton.disabled = submitButton.hidden;
        submitButton.textContent = t(farmer ? 'Submit Registration' : 'Register');
        if (farmer && stage === stages.length - 1) updateReview();
    };

    const validateCurrentStep = () => {
        if (stage === 0) preparePersonalValidation();
        return validateStep(sections[stages[stage]]);
    };

    continueButton.addEventListener('click', () => {
        if (!role()) return;
        stage = 0;
        render();
    });
    nextButton.addEventListener('click', () => {
        if (!validateCurrentStep()) return;
        stage += 1;
        render();
    });
    backButton.addEventListener('click', () => {
        stage -= 1;
        render();
    });
    roles.forEach(input => input.addEventListener('change', () => {
        stage = -1;
        roleStage.querySelector('[data-server-field-error]')?.remove();
        render();
    }));

    form.addEventListener('input', event => {
        const control = event.target;
        if (!(control instanceof HTMLInputElement || control instanceof HTMLTextAreaElement)) return;
        if (control.closest('[data-nrc-selector]')) return;
        const hadError = control.getAttribute('aria-invalid') === 'true';
        if (control === password || control === confirmation || control === phone) preparePersonalValidation();
        if (control.matches('[data-dropdown-value]')) return;
        if (hadError) validateControl(control, { changed: true });
    });
    form.addEventListener('change', event => {
        const control = event.target;
        if (!(control instanceof HTMLInputElement || control instanceof HTMLSelectElement)) return;
        if (control.closest('[data-nrc-selector]')) return;
        if (control.matches('[data-dropdown-value]')) {
            const trigger = control.closest('[data-admin-dropdown-select]')?.querySelector('[data-dropdown-trigger]');
            if (trigger) clearInlineError(trigger);
        } else {
            const target = control.matches('[data-farm-products] input')
                ? control.closest('[data-farm-products]').querySelector('input')
                : control;
            const hadError = target.getAttribute('aria-invalid') === 'true';
            if (hadError) validateControl(target, { changed: true });
        }
    });

    form.addEventListener('focusout', event => {
        const control = event.target;
        if (!(control instanceof HTMLInputElement || control instanceof HTMLTextAreaElement)) return;
        if (control.closest('[data-nrc-selector]')) return;
        if (control.disabled || ['hidden', 'radio', 'checkbox', 'button', 'submit'].includes(control.type)) return;
        if (!control.closest('[data-register-step]')) return;
        if (stage === 0) preparePersonalValidation();
        validateControl(control);
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submitting) return;
        if (stage === -1) {
            return;
        }
        if (role() === 'CUSTOMER') {
            if (!validateCurrentStep()) {
                return;
            }
        } else {
            if (stage < stages.length - 1) {
                if (!validateCurrentStep()) return;
                stage += 1;
                render();
                return;
            }
            for (let index = 0; index < stages.length - 1; index += 1) {
                stage = index;
                render();
                if (!validateCurrentStep()) return;
            }
            stage = stages.length - 1;
            render();
        }
        if (role() === 'FARMER') {
            // Previous steps were checked before reaching Review. Re-enable their
            // controls for submission; Laravel remains the final validator.
            form.querySelectorAll('[data-register-step] input, [data-register-step] textarea, [data-register-step] select')
                .forEach(control => { control.disabled = Boolean(control.closest('[data-customer-nrc]')); });
        }
        const payload = new FormData(form);
        submitting = true;
        submitButton.disabled = true;
        backButton.disabled = true;
        nextButton.disabled = true;
        submitError.hidden = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: payload,
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (response.status === 422) {
                const result = await response.json();
                const errors = result.errors ?? {};
                if (!Object.keys(errors).length) throw new Error('Missing validation details');
                stage = Math.min(...Object.keys(errors).map(errorStage), stage);
                render();
                const unmatched = showFormValidationErrors(form, errors);
                if (unmatched.length) {
                    submitError.textContent = unmatched[0];
                    submitError.hidden = false;
                }
                return;
            }
            if (response.ok && response.redirected && new URL(response.url).origin === window.location.origin) {
                window.location.assign(response.url);
                return;
            }
            throw new Error('Registration request failed');
        } catch {
            submitError.textContent = t('Unable to connect. Please try again.');
            submitError.hidden = false;
        } finally {
            submitting = false;
            backButton.disabled = false;
            nextButton.disabled = false;
            render();
        }
    });

    updatePasswordRequirements();
    render();
});
