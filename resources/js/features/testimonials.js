document.querySelectorAll('[data-testimonials]').forEach(section => {
    const rows = [...section.querySelectorAll('[data-testimonial-row]')];
    const toggle = section.querySelector('[data-testimonials-toggle]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (!toggle || !rows.length) return;

    const prepareImage = image => {
        const showFallback = () => { image.hidden = true; };
        image.addEventListener('error', showFallback, { once: true });
        if (image.complete && image.naturalWidth === 0) showFallback();
    };
    section.querySelectorAll('[data-testimonial-image]').forEach(prepareImage);

    const updateRows = () => {
        let anyAnimated = false;
        rows.forEach(row => {
            const original = row.querySelector('[data-testimonial-original]');
            const track = row.querySelector('[data-testimonial-track]');
            // A short row stays static rather than repeating the same person to fill it.
            const animate = !reducedMotion.matches && original.children.length > 1
                && original.getBoundingClientRect().width >= row.clientWidth;
            const duplicate = track.querySelector('[data-testimonial-duplicate]');
            if (animate && !duplicate) {
                const copy = original.cloneNode(true);
                copy.removeAttribute('data-testimonial-original');
                copy.setAttribute('data-testimonial-duplicate', '');
                copy.setAttribute('aria-hidden', 'true');
                copy.inert = true;
                copy.querySelectorAll('[data-testimonial-image]').forEach(prepareImage);
                track.append(copy);
            } else if (!animate && duplicate) duplicate.remove();
            row.dataset.animated = String(animate);
            track.style.animationDuration = `${row.dataset.duration}s`;
            anyAnimated ||= animate;
        });
        toggle.hidden = !anyAnimated;
    };
    toggle.addEventListener('click', () => {
        const paused = section.dataset.paused !== 'true';
        section.dataset.paused = String(paused);
        toggle.setAttribute('aria-pressed', String(paused));
        toggle.textContent = paused ? 'Resume scrolling' : 'Pause scrolling';
    });
    reducedMotion.addEventListener('change', updateRows);
    if (typeof ResizeObserver !== 'undefined') {
        const observer = new ResizeObserver(updateRows);
        rows.forEach(row => observer.observe(row));
    } else window.addEventListener('resize', updateRows, { passive: true });
    section.dataset.testimonialsReady = 'true';
    updateRows();
});
