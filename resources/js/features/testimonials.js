document.querySelectorAll('[data-testimonials]').forEach(section => {
    const rows = [...section.querySelectorAll('[data-testimonial-row]')];
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const sizes = new WeakMap();
    if (!rows.length) return;

    const prepareImage = image => {
        const showFallback = () => { image.hidden = true; };
        image.addEventListener('error', showFallback, { once: true });
        if (image.complete && image.naturalWidth === 0) showFallback();
    };
    section.querySelectorAll('[data-testimonial-image]').forEach(prepareImage);

    const visualCopy = source => {
        const copy = source.cloneNode(true);
        copy.setAttribute('aria-hidden', 'true');
        copy.inert = true;
        copy.removeAttribute('id');
        copy.querySelectorAll('[id]').forEach(node => node.removeAttribute('id'));
        copy.querySelectorAll('a, button, input, select, textarea, [tabindex]').forEach(node => node.setAttribute('tabindex', '-1'));
        copy.querySelectorAll('[data-testimonial-image]').forEach(prepareImage);
        return copy;
    };

    const updateRows = () => {
        rows.forEach(row => {
            const original = row.querySelector('[data-testimonial-original]');
            const track = row.querySelector('[data-testimonial-track]');
            const card = original?.firstElementChild;
            if (!track || !card || !row.clientWidth) return;
            const key = `${row.clientWidth}:${card.getBoundingClientRect().width}:${getComputedStyle(original).gap}:${reducedMotion.matches}`;
            if (sizes.get(row) === key) return;
            sizes.set(row, key);
            row.dataset.animated = 'false';
            track.querySelectorAll('[data-testimonial-duplicate]').forEach(copy => copy.remove());
            original.querySelectorAll('[data-testimonial-fill]').forEach(copy => copy.remove());
            row.scrollLeft = 0;
            if (reducedMotion.matches) return;

            // A complete repeating unit must cover the viewport before making its identical twin.
            const cards = [...original.children];
            const unitWidth = original.getBoundingClientRect().width;
            if (!unitWidth) return;
            const repeats = Math.max(1, Math.ceil(row.clientWidth / unitWidth));
            for (let repeat = 1; repeat < repeats; repeat++) {
                cards.forEach(source => {
                    const copy = visualCopy(source);
                    copy.setAttribute('data-testimonial-fill', '');
                    original.append(copy);
                });
            }
            const duplicate = visualCopy(original);
            duplicate.removeAttribute('data-testimonial-original');
            duplicate.setAttribute('data-testimonial-duplicate', '');
            track.append(duplicate);
            row.dataset.animated = 'true';
        });
    };
    reducedMotion.addEventListener('change', updateRows);
    if (typeof ResizeObserver !== 'undefined') {
        const observer = new ResizeObserver(updateRows);
        rows.forEach(row => observer.observe(row));
    }
    window.addEventListener('resize', updateRows, { passive: true });
    section.dataset.testimonialsReady = 'true';
    updateRows();
    document.fonts?.ready.then(updateRows);
});
