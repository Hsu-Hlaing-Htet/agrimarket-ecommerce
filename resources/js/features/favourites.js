import { restoreAuthentication } from './async-auth.js';

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-favourite-toggle]');
    if (!form || !window.fetch) return;

    event.preventDefault();
    const button = form.querySelector('button');
    if (button.disabled) return;

    const wasSaved = button.getAttribute('aria-pressed') === 'true';
    const error = form.querySelector('[role="alert"]');
    const status = form.querySelector('[role="status"]');
    error.hidden = true;
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    status.textContent = 'Updating Favorites…';

    try {
        const response = await fetch(wasSaved ? form.dataset.deleteUrl : form.dataset.storeUrl, {
            method: wasSaved ? 'DELETE' : 'POST',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        if (restoreAuthentication(response)) return;
        if (response.redirected) {
            window.location.assign(response.url);
            return;
        }
        if (!response.ok) throw new Error('Favorites could not be updated. Please try again.');
        const {saved} = await response.json();

        document.querySelectorAll('[data-favourite-toggle]').forEach((other) => {
            if (other.dataset.storeUrl !== form.dataset.storeUrl) return;
            const control = other.querySelector('button');
            control.setAttribute('aria-pressed', String(saved));
            control.setAttribute('aria-label', `${saved ? 'Remove from' : 'Add to'} Favorites: ${control.dataset.productName}`);
            control.title = saved ? 'Remove from Favorites' : 'Add to Favorites';
            other.action = saved ? other.dataset.deleteUrl : other.dataset.storeUrl;
            other.querySelector('input[name="_method"]')?.remove();
            if (saved) {
                const method = document.createElement('input');
                method.type = 'hidden';
                method.name = '_method';
                method.value = 'DELETE';
                other.append(method);
            }
            other.querySelector('[role="status"]').textContent = saved ? 'Saved to Favorites' : 'Removed from Favorites';
        });

        if (!saved && form.closest('[data-favourites-list]')) {
            const count = form.closest('[data-ajax-listing]')?.querySelector('[data-favourites-count]');
            if (count) {
                const next = Math.max(0, Number(count.dataset.count) - 1);
                count.dataset.count = String(next);
                count.textContent = `${next.toLocaleString()} saved ${next === 1 ? 'product' : 'products'}`;
                count.hidden = next === 0;
            }
            const list = form.closest('[data-favourites-list]');
            if (list.querySelectorAll('[data-product-card]').length === 1) {
                const url = new URL(window.location.href);
                const page = Number.parseInt(url.searchParams.get('page') || '1', 10);
                if (page > 1) {
                    url.searchParams.set('page', String(page - 1));
                    window.history.replaceState(window.history.state, '', url.href);
                }
            }
            form.dispatchEvent(new Event('listing:refresh', { bubbles: true }));
        }
        status.textContent = saved ? 'Saved to Favorites' : 'Removed from Favorites';
    } catch (reason) {
        error.textContent = reason.message || 'Favorites could not be updated. Please try again.';
        error.hidden = false;
        status.textContent = error.textContent;
    } finally {
        button.disabled = false;
        button.removeAttribute('aria-busy');
    }
});
