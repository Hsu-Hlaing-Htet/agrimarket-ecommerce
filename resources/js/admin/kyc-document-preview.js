const dialog = document.getElementById('farmer-kyc-preview');

if (dialog instanceof HTMLDialogElement) {
    const pdf = dialog.querySelector('[data-kyc-full-pdf]');
    const image = dialog.querySelector('[data-kyc-full-image]');
    const original = dialog.querySelector('[data-kyc-open-original]');
    const zoomValue = dialog.querySelector('[data-kyc-zoom-value]');
    let zoom = 100;
    let page = 1;
    let url = '';
    let type = '';

    const updateZoom = () => {
        zoomValue.textContent = `${zoom}%`;
        if (type === 'pdf') pdf.src = `${url}#page=${page}&zoom=${zoom}`;
        if (type === 'image') image.style.width = `${zoom}%`;
    };

    document.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element ? event.target.closest('[data-kyc-preview-url]') : null;
        if (trigger instanceof HTMLElement) {
            url = trigger.dataset.kycPreviewUrl;
            type = trigger.dataset.kycPreviewType;
            page = Number(trigger.dataset.kycPreviewPage || 1);
            zoom = 100;
            dialog.querySelector('#farmer-kyc-preview-title').textContent = trigger.dataset.kycPreviewTitle;
            pdf.hidden = type !== 'pdf';
            image.hidden = type !== 'image';
            if (type === 'image') image.src = url;
            original.href = url;
            updateZoom();
            return;
        }

        const control = event.target instanceof Element ? event.target.closest('[data-kyc-zoom]') : null;
        if (control && dialog.contains(control)) {
            zoom = Math.max(50, Math.min(250, zoom + (control.dataset.kycZoom === 'in' ? 25 : -25)));
            updateZoom();
        }
    }, true);

    dialog.addEventListener('close', () => {
        pdf.removeAttribute('src');
        image.removeAttribute('src');
        image.style.removeProperty('width');
        url = '';
    });
}
