import { t } from './i18n.js';

const hundredths = (value) => {
    if (!/^(?:0|[1-9][0-9]{0,9})(?:\.(?:00|25|50|75))?$/.test(value)) return null;
    const [whole, fraction = ''] = value.split('.');
    return Number(whole) * 100 + Number(fraction.padEnd(2, '0'));
};
const formatStock = (value) => String(Math.floor(value / 100))
    + (value % 100 ? `.${String(value % 100).padStart(2, '0')}` : '');

const updatePreview = (form) => {
    const preview = form.querySelector('[data-inventory-preview]');
    const current = hundredths(form.dataset.currentStock);
    const amount = hundredths(form.querySelector('[name="quantity_kg"]').value.trim());
    const direction = form.querySelector('[name="direction"]:checked').value;
    const next = current !== null && amount !== null && amount > 0
        ? current + (direction === 'OUT' ? -amount : amount)
        : null;
    if (next === null) {
        preview.textContent = t('New stock: —');
    } else if (next < 0 || next > 999999999975) {
        preview.textContent = t('New stock: outside the allowed range');
    } else {
        preview.textContent = `New stock: ${formatStock(next)} kg`;
    }
};

document.addEventListener('click', (event) => {
    const button = event.target.closest?.('[data-inventory-edit]');
    if (!button) return;
    const form = document.querySelector('[data-inventory-form]');
    if (!form) return;
    if (form.querySelector('[name="inventory_product"]').value !== button.dataset.productId) {
        const errors = form.closest('dialog').querySelector('.form-errors');
        if (errors) errors.hidden = true;
    }
    form.action = button.dataset.action;
    form.dataset.currentStock = button.dataset.currentStock;
    form.querySelector('[name="inventory_product"]').value = button.dataset.productId;
    form.querySelector('[data-inventory-product-name]').textContent = button.dataset.productName;
    form.querySelector('[data-inventory-category]').textContent = button.dataset.productCategory;
    const thumbnail = form.querySelector('[data-inventory-thumbnail]');
    thumbnail.hidden = !button.dataset.productThumbnail;
    thumbnail.src = button.dataset.productThumbnail || '';
    form.querySelector('[data-inventory-image-fallback]').hidden = Boolean(button.dataset.productThumbnail);
    const current = hundredths(button.dataset.currentStock);
    form.querySelector('[data-inventory-current-stock]').textContent = `${formatStock(current)} kg`;
    const inStock = current > 0;
    const status = form.querySelector('[data-inventory-status]');
    status.classList.toggle('admin-status-badge--active', inStock);
    status.classList.toggle('admin-status-badge--inactive', !inStock);
    form.querySelector('[data-inventory-status-label]').textContent = t(inStock ? 'In Stock' : 'Out of Stock');
    form.querySelector('[name="direction"][value="IN"]').checked = true;
    form.querySelector('[name="quantity_kg"]').value = '';
    updatePreview(form);
}, true);

document.addEventListener('click', (event) => {
    const step = event.target.closest?.('[data-inventory-step]');
    if (!step) return;
    const form = step.closest('[data-inventory-form]');
    const input = form.querySelector('[name="quantity_kg"]');
    const current = hundredths(input.value.trim());
    const next = Math.max(25, Math.min(999999999975, (current ?? 0) + Number(step.dataset.inventoryStep) * 100));
    input.value = formatStock(next);
    input.dispatchEvent(new Event('input', { bubbles: true }));
    input.focus();
});

document.addEventListener('input', (event) => {
    const form = event.target.closest?.('[data-inventory-form]');
    if (form) updatePreview(form);
});
document.addEventListener('change', (event) => {
    const form = event.target.closest?.('[data-inventory-form]');
    if (form) updatePreview(form);
});

document.querySelectorAll('[data-inventory-form]').forEach(updatePreview);
