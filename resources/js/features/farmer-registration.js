import { setAdminDropdownOptions } from '../admin/dropdown-select.js';
const initialized = new WeakSet();
export const initializeFarmerRegistration = () => {
    document.querySelectorAll('[data-farmer-fields]').forEach((root) => {
        if (initialized.has(root)) return;
        initialized.add(root);
        const form = root.closest('form');
        const locations = JSON.parse(root.querySelector('[data-farm-locations]').textContent);
        const region = root.querySelector('[data-farm-region] [data-dropdown-value]');
        const township = root.querySelector('[data-farm-township]');
        region.addEventListener('change', () => {
            setAdminDropdownOptions(township, Object.entries(locations[region.value]?.townships ?? {}).map(([value, label]) => ({value, label})), '');
        });
        const roles = [...form.querySelectorAll('[name="role"]')];
        const syncRole = () => {
            const farmer = !roles.length || roles.some((role) => role.checked && role.value === 'FARMER');
            root.hidden = !farmer;
            root.disabled = !farmer;
            root.querySelectorAll('[data-dropdown-trigger]').forEach((trigger) => { trigger.disabled = !farmer; });
        };
        roles.forEach((role) => role.addEventListener('change', syncRole));
        syncRole();
        const products = [...root.querySelectorAll('[data-farm-products] input')];
        const syncProducts = () => products[0].setCustomValidity(products.some((input) => input.checked) ? '' : 'Select at least one agricultural product.');
        products.forEach((input) => input.addEventListener('change', syncProducts));
        syncProducts();
        root.querySelectorAll('input[type=file]').forEach((input) => input.addEventListener('change', () => {
            input.setCustomValidity(input.files[0]?.size > 5 * 1024 * 1024 ? 'Maximum file size is 5 MB.' : '');
        }));
    });
};
