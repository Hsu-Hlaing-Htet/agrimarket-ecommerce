document.querySelectorAll('[data-harvest-categories]').forEach(section => {
    section.querySelectorAll('img[data-category-image]').forEach(image => {
        const fallback = () => image.remove();
        image.addEventListener('error', fallback, { once: true });
        if (image.complete && image.naturalWidth === 0) fallback();
    });
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (reduced.matches || !('IntersectionObserver' in window)) return;
    const observer = new IntersectionObserver(entries => {
        if (!entries.some(entry => entry.isIntersecting)) return;
        section.classList.add('harvest-categories--revealed');
        observer.disconnect();
    }, { threshold: 0.08 });
    section.classList.add('harvest-categories--pending');
    observer.observe(section);
    window.addEventListener('pagehide', () => observer.disconnect(), { once: true });
});
