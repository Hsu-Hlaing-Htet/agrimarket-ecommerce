import { restoreAuthentication } from './async-auth.js';
import { t } from './i18n.js';

let cartPending = false;

const showCartError = (message) => {
    const error = document.querySelector('[data-cart-error]');
    if (!error) return;
    error.textContent = message;
    error.hidden = false;
};

const submitCartForm = async (form) => {
    if (cartPending) return;
    cartPending = true;
    const root = document.querySelector('[data-cart-root]');
    root?.setAttribute('aria-busy', 'true');
    form.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
        });
        if (restoreAuthentication(response)) return;
        if (response.redirected && new URL(response.url).pathname !== new URL(location.href).pathname) {
            location.assign(response.url);
            return;
        }
        if (!response.ok) throw new Error(t('Cart could not be updated. Please try again.'));
        const documentResult = new DOMParser().parseFromString(await response.text(), 'text/html');
        const validation = documentResult.querySelector('[data-cart-root] .form-errors');
        if (validation) throw new Error(validation.querySelector('li')?.textContent?.trim() || t('Cart could not be updated.'));
        const refreshed = documentResult.querySelector('[data-cart-root]');
        if (!refreshed || !root) throw new Error(t('Cart could not be refreshed. Please reload the page.'));
        root.replaceWith(refreshed);
        const cartLink = document.querySelector('.site-nav__cart');
        const updatedCartLink = documentResult.querySelector('.site-nav__cart');
        if (cartLink && updatedCartLink) cartLink.replaceWith(updatedCartLink);
    } catch (error) {
        const quantity = form.querySelector('[name="quantity_kg"]');
        if (quantity && form.dataset.previousQuantity) quantity.value = form.dataset.previousQuantity;
        showCartError(error.message);
        root?.removeAttribute('aria-busy');
        form.removeAttribute('aria-busy');
    } finally {
        cartPending = false;
    }
};

document.addEventListener('click', (event) => {
    const button = event.target.closest?.('[data-cart-step]');
    if (!button || button.disabled || cartPending) return;
    const form = button.closest('[data-cart-quantity-form]');
    const input = form?.querySelector('[name="quantity_kg"]');
    if (!input) return;
    const [whole, fraction = ''] = input.value.split('.');
    const current = Number(whole) * 100 + Number(fraction.padEnd(2, '0'));
    const next = current + Number(button.dataset.cartStep);
    if (!Number.isSafeInteger(next) || next < 25 || next > 999999999975) return;
    form.dataset.previousQuantity = input.value;
    input.value = `${Math.floor(next / 100)}.${String(next % 100).padStart(2, '0')}`;
    form.requestSubmit();
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!form.matches?.('[data-cart-quantity-form], [data-cart-remove-form]')) return;
    event.preventDefault();
    submitCartForm(form);
});
