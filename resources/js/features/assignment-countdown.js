export const updateAssignmentCountdown = (root = document) => {
    root.querySelectorAll('[data-offer-expires]').forEach((timer) => {
        const remaining = Math.max(0, Math.ceil((Date.parse(timer.dataset.offerExpires) - Date.now()) / 1000));
        const label = timer.querySelector('[data-offer-countdown]');
        if (label) label.textContent = `${String(Math.floor(remaining / 60)).padStart(2, '0')}:${String(remaining % 60).padStart(2, '0')}`;
        const progress = timer.querySelector('progress');
        if (progress) progress.value = remaining;
    });
};
