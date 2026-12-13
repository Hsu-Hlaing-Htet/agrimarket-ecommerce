import './theme.js';
import './features/error-page.js';
import { initializeDialogs } from './features/dialogs.js';
import { initializeAdminDropdowns } from './admin/dropdown-select.js';
import { initializeNotificationMenus } from './features/notification-menus.js';
import { initializeSidebars } from './features/sidebar.js';
import { initializeToasts } from './features/toasts.js';
import { initializeYangonClock } from './features/yangon-clock.js';

initializeYangonClock();
initializeNotificationMenus();
initializeSidebars();
initializeDialogs();
initializeAdminDropdowns();
initializeToasts();

import { initializeFarmerRegistration } from './features/farmer-registration.js';
initializeFarmerRegistration();
