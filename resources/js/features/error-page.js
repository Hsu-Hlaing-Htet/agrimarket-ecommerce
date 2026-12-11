const errorPage = document.querySelector('[data-error-page]');

if (errorPage) {
    const glow = errorPage.querySelector('.error-page__glow');
    const backLink = errorPage.querySelector('[data-error-back]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    if (glow) {
        errorPage.addEventListener('pointermove', (event) => {
            if (reducedMotion.matches) return;

            const bounds = errorPage.getBoundingClientRect();
            glow.style.setProperty('--error-spotlight-x', `${event.clientX - bounds.left}px`);
            glow.style.setProperty('--error-spotlight-y', `${event.clientY - bounds.top}px`);
        }, { passive: true });
    }

    backLink?.addEventListener('click', (event) => {
        if (!document.referrer || window.history.length <= 1) return;

        const previousPage = new URL(document.referrer, window.location.href);

        if (previousPage.origin !== window.location.origin || previousPage.pathname === window.location.pathname) return;

        event.preventDefault();
        window.history.back();
    });
}
