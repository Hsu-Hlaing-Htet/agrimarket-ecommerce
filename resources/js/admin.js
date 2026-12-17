import './features/farmer-sales-reports.js';
import './features/farmer-dashboard.js';
import './admin/dashboard.js';
import './features/farmer-products.js';
import './features/farmer-inventory.js';
import './admin/feedback-visibility.js';
import { initializeAdminDataTables } from './admin/data-table.js';
import { initializeAdminDropdowns } from './admin/dropdown-select.js';
import { initializeChronoSelects } from './admin/chrono-select.js';
import { initializeNrcSelectors } from './admin/nrc-selector.js';
import { initializeAdminNavigation } from './admin/navigation.js';
import { updateAssignmentCountdown } from './features/assignment-countdown.js';
import { refreshAdminDataTable } from './admin/data-table-ajax.js';

initializeAdminDropdowns();
initializeAdminDataTables();
initializeChronoSelects();
initializeNrcSelectors();
initializeAdminNavigation();
updateAssignmentCountdown();
window.setInterval(updateAssignmentCountdown, 1000);
let refreshingDeliveries = false;
window.setInterval(async () => {
    const table = document.querySelector('[data-admin-deliveries]');
    if (!table || document.hidden || refreshingDeliveries || table.contains(document.activeElement)
        || table.querySelector('[aria-expanded="true"]')) return;
    refreshingDeliveries = true;
    try { await refreshAdminDataTable(table); }
    finally { refreshingDeliveries = false; }
}, 15000);

document.addEventListener('click', (event) => {
    if (event.defaultPrevented || !(event.target instanceof Element)
        || event.target.closest('a, button, input, form, dialog, [data-no-row-dialog]')) return;

    event.target.closest('[data-user-detail-row]')?.querySelector('[data-user-detail-link]')?.click();
    const orderRow = event.target.closest('[data-admin-order-href]');
    if (orderRow) window.location.assign(orderRow.dataset.adminOrderHref);
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' && event.key !== ' ') return;
    const row = event.target instanceof Element ? event.target.closest('[data-admin-order-href]') : null;
    if (!row || event.target.closest('a,button,input,select,textarea')) return;
    event.preventDefault();
    window.location.assign(row.dataset.adminOrderHref);
});

import './admin/farmers.js';
import './admin/kyc-document-preview.js';
