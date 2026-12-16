import { initializeAdminDashboard } from '../admin/dashboard.js';
let refreshing = false;
window.setInterval(async () => {
    const current = document.querySelector('[data-farmer-dashboard]');
    if (!current || document.hidden || refreshing || current.contains(document.activeElement)) return;
    refreshing = true;
    const url = window.location.href;
    try {
        const response = await fetch(url, { headers: { Accept: 'text/html' }, credentials: 'same-origin', cache: 'no-store' });
        if (!response.ok || response.redirected || window.location.href !== url || !current.isConnected) return;
        const next = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector('[data-farmer-dashboard]');
        if (!next) return;
        // Render off-screen and update only changed cards, preserving focus and layout.
        initializeAdminDashboard(next);
        const cards = current.querySelectorAll('.admin-dashboard-kpi, .admin-dashboard-panel');
        next.querySelectorAll('.admin-dashboard-kpi, .admin-dashboard-panel').forEach((card, index) => {
            if (cards[index] && !cards[index].isEqualNode(card)) cards[index].replaceWith(card);
        });
    } catch { /* Retain confirmed data until polling reconnects. */ }
    finally { refreshing = false; }
}, 15000);
