document.querySelectorAll('[data-community]').forEach(section => {
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    if (reduced.matches || !('IntersectionObserver' in window)) return;
    let frame;
    const numbers = [...section.querySelectorAll('[data-community-count]')];
    const finish = () => {
        cancelAnimationFrame(frame);
        numbers.forEach(node => { node.textContent = Number(node.dataset.communityCount).toLocaleString('en-US'); });
        section.classList.add('is-revealed');
    };
    const observer = new IntersectionObserver(entries => {
        if (!entries.some(entry => entry.isIntersecting)) return;
        observer.disconnect();
        section.classList.add('is-revealed');
        const start = performance.now();
        const tick = now => {
            const progress = Math.min((now - start) / 1800, 1);
            numbers.forEach(node => { node.textContent = Math.round(Number(node.dataset.communityCount) * (1 - (1 - progress) ** 3)).toLocaleString('en-US'); });
            if (progress < 1) frame = requestAnimationFrame(tick);
        };
        frame = requestAnimationFrame(tick);
    }, { threshold: .12 });
    section.classList.add('is-enhanced');
    observer.observe(section);
    reduced.addEventListener('change', event => { if (event.matches) { observer.disconnect(); finish(); } });
    window.addEventListener('pagehide', () => { observer.disconnect(); finish(); }, { once: true });
});
