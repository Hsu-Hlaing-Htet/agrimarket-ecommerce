import './theme.js';
import './features/error-page.js';
import './features/customer-profile-menu.js';
import './features/customer-profile.js';
import './features/customer-cart.js';
import './features/customer-checkout.js';
import './features/delivery-agent.js';
import { initializeDialogs } from './features/dialogs.js';
import { initializeAdminDropdowns } from './admin/dropdown-select.js';
import { initializeAdminDataTables } from './admin/data-table.js';
import { initializeAdminDataTableAjax } from './admin/data-table-ajax.js';
import { initializeNotificationMenus } from './features/notification-menus.js';
import { initializeSidebars } from './features/sidebar.js';
import { initializeToasts } from './features/toasts.js';
import { initializeYangonClock } from './features/yangon-clock.js';

initializeYangonClock();
initializeNotificationMenus();
initializeSidebars();
initializeDialogs();
initializeAdminDropdowns();
initializeAdminDataTables();
initializeAdminDataTableAjax();
initializeToasts();

import { initializeFarmerRegistration } from './features/farmer-registration.js';
initializeFarmerRegistration();
