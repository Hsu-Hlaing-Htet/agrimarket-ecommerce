const initialized = new WeakSet();
export const initializeFarmerRegistration = () => {
    document.querySelectorAll('[data-farmer-fields]').forEach((root) => {
        if (initialized.has(root)) return;
        initialized.add(root);
        const form = root.closest('form');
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
        form.querySelectorAll('[data-farm-kyc] input[type=file]').forEach((input) => input.addEventListener('change', () => {
            const file = input.files[0];
            const allowed = input.name === 'nrc_document'
                ? ['application/pdf']
                : ['image/jpeg', 'image/png', 'image/webp'];
            input.setCustomValidity(file?.size > 5 * 1024 * 1024
                ? 'Maximum file size is 5 MB.'
                : file?.type && !allowed.includes(file.type)
                    ? 'Choose a supported file type.'
                    : '');
        }));
    });
};
