document.querySelectorAll('[data-harvest-journey]').forEach(section => {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (reduced.matches || !('IntersectionObserver' in window)) return;
    const reveal = () => {
        section.classList.add('harvest-journey--revealed');
        observer.disconnect();
    };
    const observer = new IntersectionObserver(entries => {
        if (entries.some(entry => entry.isIntersecting)) reveal();
    }, { threshold: 0.15 });
    section.classList.add('harvest-journey--pending');
    observer.observe(section);
    reduced.addEventListener('change', event => { if (event.matches) reveal(); });
    window.addEventListener('pagehide', () => observer.disconnect(), { once: true });
    window.addEventListener('pageshow', event => { if (event.persisted) reveal(); });
});
