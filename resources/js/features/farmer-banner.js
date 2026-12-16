document.querySelectorAll('[data-farmer-banner]').forEach(banner => {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (reduced.matches || !('IntersectionObserver' in window)) return;
    const reveal = () => {
        banner.classList.add('farmer-callout--revealed');
        observer.disconnect();
    };
    const observer = new IntersectionObserver(entries => {
        if (entries.some(entry => entry.isIntersecting)) reveal();
    }, { threshold: 0.12 });
    banner.classList.add('farmer-callout--pending');
    observer.observe(banner);
    reduced.addEventListener('change', event => { if (event.matches) reveal(); });
    window.addEventListener('pagehide', () => observer.disconnect(), { once: true });
    window.addEventListener('pageshow', event => { if (event.persisted) reveal(); });
});
