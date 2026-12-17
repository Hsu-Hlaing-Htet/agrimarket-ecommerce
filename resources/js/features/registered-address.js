import { setAdminDropdownOptions } from '../admin/dropdown-select.js';

document.querySelectorAll('[data-registered-address]').forEach((root) => {
    const region = root.querySelector('[data-location-region]');
    const township = root.querySelector('[data-location-township]');
    const regionInput = region?.querySelector('[data-dropdown-value]');
    const townshipInput = township?.querySelector('[data-dropdown-value]');
    if (!regionInput || !townshipInput) return;

    let locations;
    try { locations = JSON.parse(root.querySelector('[data-registered-locations]').textContent); }
    catch { return; }

    regionInput.addEventListener('change', () => {
        const names = Object.values(locations[regionInput.value]?.townships ?? {});
        setAdminDropdownOptions(township, names.map((name) => ({ value: name, label: name })));
        townshipInput.dispatchEvent(new Event('change', { bubbles: true }));
    });
});
