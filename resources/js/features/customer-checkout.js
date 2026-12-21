import { t } from './i18n.js';

const checkoutForm = document.querySelector('[data-checkout-form]');
if (checkoutForm) {
    const panels = [...checkoutForm.querySelectorAll('[data-checkout-panel]')];
    const stepItems = [...document.querySelectorAll('[data-checkout-step]')];
    const summaryActions = [...checkoutForm.querySelectorAll('[data-checkout-summary-actions]')];
    let currentStep = 'review';

    const setStep = (step) => {
        currentStep = step;
        panels.forEach((panel) => { panel.hidden = panel.dataset.checkoutPanel !== step; });
        summaryActions.forEach((actions) => { actions.hidden = actions.dataset.checkoutSummaryActions !== step; });
        stepItems.forEach((item) => {
            const names = ['review', 'payment', 'confirmation'];
            const currentIndex = names.indexOf(step);
            const itemIndex = names.indexOf(item.dataset.checkoutStep);
            item.classList.toggle('is-current', itemIndex === currentIndex);
            item.classList.toggle('is-complete', itemIndex < currentIndex);
            if (itemIndex === currentIndex) item.setAttribute('aria-current', 'step');
            else item.removeAttribute('aria-current');
        });
    };

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-checkout-continue]')) {
            setStep('payment');
            document.querySelector('[data-checkout-panel="payment"] h2')?.focus?.();
        }
        if (event.target.closest('[data-checkout-back]')) setStep('review');
    });

    checkoutForm.addEventListener('submit', (event) => {
        if (currentStep !== 'payment') {
            event.preventDefault();
            setStep('payment');
            return;
        }
        if (checkoutForm.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }
        if (!checkoutForm.querySelector('[name="payment_method"]:checked')) {
            event.preventDefault();
            checkoutForm.querySelector('[name="payment_method"]')?.focus();
            return;
        }
        checkoutForm.dataset.submitting = 'true';
        checkoutForm.setAttribute('aria-busy', 'true');
        checkoutForm.querySelectorAll('[type="submit"]').forEach((button) => {
            button.disabled = true;
            button.textContent = t('Placing order…');
        });
    });
}

document.querySelectorAll('.order-progress__steps').forEach((steps) => {
    requestAnimationFrame(() => steps.classList.add('is-animated'));
});

document.addEventListener('click', (event) => {
    const row = event.target.closest?.('[data-order-href]');
    if (row && !event.target.closest('a,button,input,select')) window.location.assign(row.dataset.orderHref);
});
document.addEventListener('keydown', (event) => {
    const row = event.target.closest?.('[data-order-href]');
    if (row && (event.key === 'Enter' || event.key === ' ')) {
        event.preventDefault();
        window.location.assign(row.dataset.orderHref);
    }
});

document.addEventListener('click', (event) => {
    const row = event.target.closest?.('[data-farmer-order-href]');
    if (row && !event.target.closest('a,button,input,select,form')) window.location.assign(row.dataset.farmerOrderHref);
});
document.addEventListener('keydown', (event) => {
    const row = event.target.closest?.('[data-farmer-order-href]');
    if (row && (event.key === 'Enter' || event.key === ' ')) {
        event.preventDefault();
        window.location.assign(row.dataset.farmerOrderHref);
    }
});
