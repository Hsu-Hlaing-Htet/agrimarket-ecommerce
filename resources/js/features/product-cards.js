import { restoreAuthentication } from './async-auth.js';
import { t } from './i18n.js';
import { safeFailureMessage } from './inline-validation.js';

const pendingProducts = new Set();
let additions = Promise.resolve();

const setButtonState = (button, state) => {
    button.dataset.state = state;
    button.querySelectorAll('[data-cart-button-idle], [data-cart-button-adding], [data-cart-button-added]')
        .forEach(label => { label.hidden = !label.hasAttribute(`data-cart-button-${state}`); });
    button.disabled = state !== 'idle';
};

const updateCartCounter = count => {
    const link = document.querySelector('.site-nav__cart');
    if (!link || !Number.isInteger(count) || count < 0) return;
    link.setAttribute('aria-label', t('Cart, :count items', { count }));
    let badge = link.querySelector('.site-nav__cart-count');
    if (!badge && count > 0) { badge = document.createElement('span'); badge.className = 'site-nav__cart-count'; link.append(badge); }
    if (badge) { badge.textContent = String(count); badge.hidden = count === 0; }
};

const addProduct = async form => {
    const button = form.querySelector('[data-product-cart-button]');
    const status = form.querySelector('[data-product-cart-status]');
    const error = form.querySelector('[data-product-cart-error]');
    try {
        const response = await fetch(form.action, {
            method: 'POST', credentials: 'same-origin', body: new FormData(form),
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (restoreAuthentication(response)) return;
        const result = await response.json().catch(() => null);
        if (!response.ok || response.redirected) {
            const message = response.status === 419 ? t('Your session expired. Refresh the page and sign in again.')
                : safeFailureMessage(response, result, 'The product could not be added. Please try again.');
            throw new Error(message);
        }
        if (!result || !Number.isInteger(result.cart_count)) throw new Error(t('The cart response could not be confirmed. Check your cart before trying again.'));
        updateCartCounter(result.cart_count);
        setButtonState(button, 'added');
        status.textContent = t(result.message);
        window.setTimeout(() => { if (button.isConnected) setButtonState(button, 'idle'); }, 1800);
    } catch (failure) {
        setButtonState(button, 'idle');
        status.textContent = '';
        error.textContent = failure.message;
        error.hidden = false;
    } finally {
        form.removeAttribute('aria-busy');
        delete form.dataset.processing;
        pendingProducts.delete(form.action);
    }
};

document.addEventListener('submit', event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-product-cart-form]')) return;
    event.preventDefault();
    if (pendingProducts.has(form.action) || form.dataset.processing) return;
    const button = form.querySelector('[data-product-cart-button]');
    if (!button || button.disabled) return;
    pendingProducts.add(form.action);
    form.dataset.processing = 'true'; form.setAttribute('aria-busy', 'true');
    form.querySelector('[data-product-cart-error]').hidden = true;
    form.querySelector('[data-product-cart-status]').textContent = t('Adding product to cart.');
    setButtonState(button, 'adding');
    // Serialize additions so independently added products cannot regress the cart badge count.
    additions = additions.catch(() => {}).then(() => addProduct(form));
});

const finishImage = (image, failed = false) => {
    const frame = image.closest('[data-product-image-frame]');
    if (!frame) return;
    frame.removeAttribute('data-image-loading');
    frame.removeAttribute('aria-busy');
    if (failed) {
        image.hidden = true;
        const fallback = frame.querySelector('[data-product-image-fallback]');
        if (fallback) fallback.hidden = false;
    }
};
document.querySelectorAll('[data-product-image]').forEach(image => {
    if (image.complete) finishImage(image, image.naturalWidth === 0);
    else { const frame = image.closest('[data-product-image-frame]'); frame?.setAttribute('data-image-loading', 'true'); frame?.setAttribute('aria-busy', 'true'); }
});
document.addEventListener('load', event => { if (event.target instanceof HTMLImageElement && event.target.matches('[data-product-image]')) finishImage(event.target); }, true);
document.addEventListener('error', event => { if (event.target instanceof HTMLImageElement && event.target.matches('[data-product-image]')) finishImage(event.target, true); }, true);
