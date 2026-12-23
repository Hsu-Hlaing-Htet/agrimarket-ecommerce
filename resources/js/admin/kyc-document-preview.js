const boundDialogs = new WeakSet();
const state = { zoom: 100, page: 1, url: '', type: '' };

const updateZoom = (dialog) => {
    dialog.querySelector('[data-kyc-zoom-value]').textContent = `${state.zoom}%`;
    if (state.type === 'pdf') dialog.querySelector('[data-kyc-full-pdf]').src = `${state.url}#page=${state.page}&zoom=${state.zoom}`;
    if (state.type === 'image') dialog.querySelector('[data-kyc-full-image]').style.width = `${state.zoom}%`;
};

document.addEventListener('click', (event) => {
    const dialog = document.getElementById('farmer-kyc-preview');
    if (!(dialog instanceof HTMLDialogElement) || !(event.target instanceof Element)) return;

    if (!boundDialogs.has(dialog)) {
        boundDialogs.add(dialog);
        dialog.addEventListener('close', () => {
            dialog.querySelector('[data-kyc-full-pdf]').removeAttribute('src');
            const image = dialog.querySelector('[data-kyc-full-image]');
            image.removeAttribute('src');
            image.style.removeProperty('width');
            state.url = '';
        });
    }

    const trigger = event.target.closest('[data-kyc-preview-url]');
    if (trigger instanceof HTMLElement) {
        state.url = trigger.dataset.kycPreviewUrl;
        state.type = trigger.dataset.kycPreviewType;
        state.page = Number(trigger.dataset.kycPreviewPage || 1);
        state.zoom = 100;
        dialog.querySelector('#farmer-kyc-preview-title').textContent = trigger.dataset.kycPreviewTitle;
        const pdf = dialog.querySelector('[data-kyc-full-pdf]');
        const image = dialog.querySelector('[data-kyc-full-image]');
        pdf.hidden = state.type !== 'pdf';
        image.hidden = state.type !== 'image';
        if (state.type === 'image') image.src = state.url;
        dialog.querySelector('[data-kyc-open-original]').href = state.url;
        updateZoom(dialog);
        return;
    }

    const control = event.target.closest('[data-kyc-zoom]');
    if (control && dialog.contains(control)) {
        state.zoom = Math.max(50, Math.min(250, state.zoom + (control.dataset.kycZoom === 'in' ? 25 : -25)));
        updateZoom(dialog);
    }
}, true);
