import { initializeAdminDataTableAjax } from './admin/data-table-ajax.js';
import { initializeAdminDataTables } from './admin/data-table.js';
import { initializeAdminDropdowns } from './admin/dropdown-select.js';
import { initializeChronoSelects } from './admin/chrono-select.js';
import { initializeNrcSelectors } from './admin/nrc-selector.js';
import { initializeAdminNavigation } from './admin/navigation.js';

initializeAdminDropdowns();
initializeAdminDataTables();
initializeAdminDataTableAjax();
initializeChronoSelects();
initializeNrcSelectors();
initializeAdminNavigation();

document.addEventListener('click', (event) => {
    if (event.defaultPrevented || !(event.target instanceof Element)
        || event.target.closest('a, button, input, form, [data-no-row-dialog]')) return;

    event.target.closest('[data-user-detail-row]')?.querySelector('[data-user-detail-link]')?.click();
});

import './admin/farmers.js';
