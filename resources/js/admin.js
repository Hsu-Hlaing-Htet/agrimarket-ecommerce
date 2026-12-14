import './features/farmer-products.js';
import './features/farmer-inventory.js';
import { initializeAdminDataTables } from './admin/data-table.js';
import { initializeAdminDropdowns } from './admin/dropdown-select.js';
import { initializeChronoSelects } from './admin/chrono-select.js';
import { initializeNrcSelectors } from './admin/nrc-selector.js';
import { initializeAdminNavigation } from './admin/navigation.js';

initializeAdminDropdowns();
initializeAdminDataTables();
initializeChronoSelects();
initializeNrcSelectors();
initializeAdminNavigation();

document.addEventListener('click', (event) => {
    if (event.defaultPrevented || !(event.target instanceof Element)
        || event.target.closest('a, button, input, form, [data-no-row-dialog]')) return;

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
