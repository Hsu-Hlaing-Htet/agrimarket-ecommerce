document.querySelectorAll('[data-about-page]').forEach(page => {
    if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const observer = new IntersectionObserver(entries => entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        entry.target.classList.remove('is-about-pending');
        entry.target.classList.add('is-about-visible');
        observer.unobserve(entry.target);
    }), { threshold: .12 });
    page.querySelectorAll('[data-about-reveal]').forEach(section => { section.classList.add('is-about-pending'); observer.observe(section); });
    window.addEventListener('pagehide', () => observer.disconnect(), { once: true });
});
