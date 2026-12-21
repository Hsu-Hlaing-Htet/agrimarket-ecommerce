import { t } from './i18n.js';
document.querySelectorAll('[data-feedback-rating]').forEach((group) => {
    const stars = [...group.querySelectorAll('[data-rating-value]')];
    const label = group.querySelector('[data-rating-label]');
    const names = ['Select a rating', 'Very poor', 'Poor', 'Okay', 'Good', 'Excellent'].map(name => t(name));

    const selected = () => Number(group.querySelector('input:checked')?.value || 0);
    const render = (value) => {
        stars.forEach((star) => star.classList.toggle('is-selected', Number(star.dataset.ratingValue) <= value));
        label.textContent = names[value] || names[0];
    };

    stars.forEach((star) => {
        const value = Number(star.dataset.ratingValue);
        star.addEventListener('pointerenter', () => render(value));
        star.addEventListener('focusin', () => render(value));
    });
    group.addEventListener('pointerleave', () => render(selected()));
    group.addEventListener('focusout', (event) => {
        if (!group.contains(event.relatedTarget)) render(selected());
    });
    group.addEventListener('change', () => render(selected()));
});
