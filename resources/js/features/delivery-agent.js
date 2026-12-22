import { updateAssignmentCountdown } from './assignment-countdown.js';
import { restoreAuthentication } from './async-auth.js';
import { t } from './i18n.js';
import { safeFailureMessage } from './inline-validation.js';

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element) || event.defaultPrevented || event.target.closest('a,button,input,form,[data-no-row-dialog],[data-column-resizer]')) return;
    const row = event.target.closest('.delivery-table-row[data-admin-order-href]');
    if (row) window.location.assign(row.dataset.adminOrderHref);
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' && event.key !== ' ') return;
    const row = event.target instanceof Element ? event.target.closest('.delivery-table-row[data-admin-order-href]') : null;
    if (!row || event.target.closest('a,button,input,select,textarea,[data-column-resizer]')) return;
    event.preventDefault();
    window.location.assign(row.dataset.adminOrderHref);
});

const syncAvailability = (doc) => {
    const currentDot = document.querySelector('.agent-presence-avatar__dot');
    const updatedDot = doc.querySelector('.agent-presence-avatar__dot');
    if (currentDot && updatedDot) currentDot.className = updatedDot.className;
    const currentToggle = document.querySelector('[data-agent-availability-toggle]');
    const updatedToggle = doc.querySelector('[data-agent-availability-toggle]');
    if (currentToggle && updatedToggle && currentToggle.dataset.processing !== 'true') {
        currentToggle.disabled = updatedToggle.disabled;
        currentToggle.setAttribute('aria-checked', updatedToggle.getAttribute('aria-checked'));
        currentToggle.title = updatedToggle.title;
        const currentInput = currentToggle.closest('form')?.querySelector('[name="is_online"]');
        const updatedInput = updatedToggle.closest('form')?.querySelector('[name="is_online"]');
        if (currentInput && updatedInput) currentInput.value = updatedInput.value;
        const currentStatus = document.querySelector('.agent-availability-section__status');
        const updatedStatus = doc.querySelector('.agent-availability-section__status');
        if (currentStatus && updatedStatus) currentStatus.innerHTML = updatedStatus.innerHTML;
    }
    const currentSummary = document.querySelector('.site-nav__profile');
    const updatedSummary = doc.querySelector('.site-nav__profile');
    if (currentSummary && updatedSummary) currentSummary.setAttribute('aria-label', updatedSummary.getAttribute('aria-label'));
};

document.querySelector('[data-agent-availability-form]')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const toggle = form.querySelector('[data-agent-availability-toggle]');
    const error = form.querySelector('[data-agent-availability-error]');
    if (!toggle || toggle.disabled) return;
    const previous = toggle.getAttribute('aria-checked');
    toggle.dataset.processing = 'true';
    toggle.disabled = true;
    error.hidden = true;
    try {
        const response = await fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { Accept: 'application/json' } });
        if (restoreAuthentication(response)) return;
        if (!response.ok) {
            const result = await response.json().catch(() => ({}));
            throw new Error(safeFailureMessage(response, result, 'Availability could not be updated.'));
        }
        const result = await response.json();
        toggle.setAttribute('aria-checked', result.is_online ? 'true' : 'false');
        form.querySelector('[name="is_online"]').value = result.is_online ? '0' : '1';
        const label = form.querySelector('[data-agent-availability-label]');
        if (label) label.textContent = t(result.is_online ? 'Online' : 'Offline');
        const dot = form.querySelector('.agent-availability-section__status .agent-presence-avatar__dot');
        if (dot) dot.className = `agent-presence-avatar__dot ${result.is_online ? 'is-online' : 'is-offline'}`;
        const avatarDot = document.querySelector('.agent-presence-avatar > .agent-presence-avatar__dot');
        if (avatarDot) avatarDot.className = dot?.className || avatarDot.className;
        const ordersUrl = document.querySelector('.delivery-agent-shell .portal-header__brand')?.href;
        if (ordersUrl) {
            const page = await fetch(ordersUrl, { credentials: 'same-origin', cache: 'no-store' }).catch(() => null);
            if (page?.ok) {
                const doc = new DOMParser().parseFromString(await page.text(), 'text/html');
                delete toggle.dataset.processing;
                syncAvailability(doc);
                const workspace = document.querySelector('[data-agent-workspace]');
                const next = doc.querySelector('[data-agent-workspace]');
                if (workspace && next) {
                    workspace.replaceChildren(...Array.from(next.childNodes));
                    workspace.dataset.workspaceKey = next.dataset.workspaceKey;
                }
            }
        }
    } catch (failure) {
        toggle.setAttribute('aria-checked', previous);
        error.textContent = failure.message;
        error.hidden = false;
    } finally {
        delete toggle.dataset.processing;
        toggle.disabled = form.querySelector('[data-agent-availability-label]')?.textContent === t('Busy');
    }
});

const workspace = document.querySelector('[data-agent-workspace]');
if (workspace) {
    updateAssignmentCountdown(workspace);
    window.setInterval(() => updateAssignmentCountdown(workspace), 1000);

    let actionPending = false;
    workspace.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-agent-action-form]')) return;
        event.preventDefault();
        if (actionPending || !form.checkValidity()) return;
        actionPending = true;
        workspace.setAttribute('aria-busy', 'true');
        const submit = form.querySelector('[type="submit"]');
        if (submit) submit.disabled = true;
        form.querySelector('[data-agent-action-error]')?.remove();
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: new FormData(form), credentials: 'same-origin',
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (restoreAuthentication(response)) return;
            const ordersUrl = document.querySelector('.delivery-agent-shell .portal-header__brand')?.href;
            if (response.redirected && ordersUrl && new URL(response.url).pathname !== new URL(ordersUrl).pathname) {
                location.assign(response.url);
                return;
            }
            if (!response.ok || !response.headers.get('content-type')?.includes('text/html')) {
                throw new Error(t('Delivery action could not be completed. Please try again.'));
            }
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = doc.querySelector('[data-agent-workspace]');
            if (!next) throw new Error(t('Delivery status could not be confirmed. Please refresh the page.'));
            const validation = next.querySelector('.delivery-errors, .field-error');
            if (validation) throw new Error(validation.querySelector('li')?.textContent?.trim() || validation.textContent.trim());
            workspace.replaceChildren(...Array.from(next.childNodes));
            workspace.dataset.workspaceKey = next.dataset.workspaceKey;
            syncAvailability(doc);
            updateAssignmentCountdown(workspace);
            const message = doc.querySelector('[data-toast][data-toast-variant="success"] .toast__message')?.textContent?.trim();
            if (message) window.AgriMarketToasts?.show({ variant: 'success', message });
        } catch (failure) {
            const message = document.createElement('p');
            message.className = 'field-error';
            message.dataset.agentActionError = '';
            message.setAttribute('role', 'alert');
            message.textContent = t(failure.message || 'Delivery action could not be completed.');
            form.prepend(message);
        } finally {
            actionPending = false;
            workspace.removeAttribute('aria-busy');
            if (submit?.isConnected) submit.disabled = false;
        }
    });

    let refreshing = false;
    window.setInterval(async () => {
        if (refreshing || actionPending || document.hidden || workspace.querySelector('dialog[open]')) return;
        refreshing = true;
        try {
            const response = await fetch(window.location.href, { headers: { Accept: 'text/html' }, credentials: 'same-origin', cache: 'no-store' });
            if (!response.ok || response.redirected) return;
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = doc.querySelector('[data-agent-workspace]');
            if (!actionPending && next && next.dataset.workspaceKey !== workspace.dataset.workspaceKey) {
                workspace.replaceChildren(...Array.from(next.childNodes));
                workspace.dataset.workspaceKey = next.dataset.workspaceKey;
                syncAvailability(doc);
                updateAssignmentCountdown(workspace);
            }
        } catch { /* Keep the last valid workspace while offline. */ }
        finally { refreshing = false; }
    }, 10000);
}

const availabilityBadges = document.querySelectorAll('[data-agent-availability]');
if (availabilityBadges.length) {
    let syncing = false;
    window.setInterval(async () => {
        if (syncing || document.hidden) return;
        syncing = true;
        try {
            const response = await fetch(window.location.href, { headers: { Accept: 'text/html' }, credentials: 'same-origin', cache: 'no-store' });
            if (!response.ok || response.redirected) return;
            const next = new DOMParser().parseFromString(await response.text(), 'text/html');
            availabilityBadges.forEach((badge) => {
                const updated = [...next.querySelectorAll('[data-agent-availability]')]
                    .find((candidate) => candidate.dataset.agentAvailability === badge.dataset.agentAvailability);
                if (updated && updated.innerHTML !== badge.innerHTML) badge.innerHTML = updated.innerHTML;
            });
        } catch { /* Keep the last confirmed status until the connection returns. */ }
        finally { syncing = false; }
    }, 10000);
}

if (document.body.classList.contains('delivery-agent-shell') && !workspace) {
    let syncing = false;
    window.setInterval(async () => {
        if (syncing || document.hidden) return;
        syncing = true;
        try {
            const ordersUrl = document.querySelector('.delivery-agent-shell .portal-header__brand')?.href;
            if (!ordersUrl) return;
            const response = await fetch(ordersUrl, { headers: { Accept: 'text/html' }, credentials: 'same-origin', cache: 'no-store' });
            if (!response.ok || response.redirected) return;
            const next = new DOMParser().parseFromString(await response.text(), 'text/html');
            syncAvailability(next);
        } catch { /* Keep the last confirmed status until the connection returns. */ }
        finally { syncing = false; }
    }, 10000);
}
