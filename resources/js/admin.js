import { initializeAdminDataTableAjax } from './admin/data-table-ajax.js';
import { initializeAdminDataTables } from './admin/data-table.js';
import { initializeAdminDropdowns } from './admin/dropdown-select.js';
import { initializeChronoSelects } from './admin/chrono-select.js';
import { initializeNrcSelectors } from './admin/nrc-selector.js';

initializeAdminDropdowns();
initializeAdminDataTables();
initializeAdminDataTableAjax();
initializeChronoSelects();
initializeNrcSelectors();
