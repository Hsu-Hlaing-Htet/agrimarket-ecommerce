document.querySelectorAll('[data-product-carousel]').forEach(section => {
    const track = section.querySelector('[data-carousel-track]');
    if (!track) return;
    const previous = section.querySelector('[data-carousel-previous]');
    const next = section.querySelector('[data-carousel-next]');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const distance = () => (track.firstElementChild?.getBoundingClientRect().width || track.clientWidth) + parseFloat(getComputedStyle(track).columnGap || 0);
    const move = left => track.scrollBy({ left, behavior: reduced.matches ? 'instant' : 'smooth' });
    const sync = () => {
        previous.disabled = track.scrollLeft <= 2;
        next.disabled = track.scrollLeft >= track.scrollWidth - track.clientWidth - 2;
    };
    previous.addEventListener('click', () => move(-distance()));
    next.addEventListener('click', () => move(distance()));
    track.addEventListener('scroll', sync, { passive: true });
    track.addEventListener('keydown', event => {
        if (event.target !== track) return;
        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        if (event.key === 'Home' || event.key === 'End') track.scrollTo({ left: event.key === 'Home' ? 0 : track.scrollWidth, behavior: reduced.matches ? 'instant' : 'smooth' });
        else move(distance() * (event.key === 'ArrowLeft' ? -1 : 1));
    });
    let drag = null;
    let suppressClick = false;
    let suppressionTimer;
    track.addEventListener('pointerdown', event => {
        if (event.pointerType !== 'mouse' || event.button !== 0 || event.target.closest('input, select, textarea')) return;
        drag = { id: event.pointerId, start: event.clientX, scroll: track.scrollLeft, moved: false };
    });
    track.addEventListener('pointermove', event => {
        if (!drag || event.pointerId !== drag.id) return;
        const delta = event.clientX - drag.start;
        if (!drag.moved && Math.abs(delta) < 6) return;
        if (!drag.moved) {
            drag.moved = true;
            track.setPointerCapture(event.pointerId);
            track.classList.add('is-dragging');
        }
        event.preventDefault();
        track.scrollLeft = drag.scroll - delta;
    });
    const finish = event => {
        if (!drag || event.pointerId !== drag.id) return;
        if (drag.moved) {
            suppressClick = true;
            clearTimeout(suppressionTimer);
            suppressionTimer = setTimeout(() => { suppressClick = false; }, 350);
        }
        if (track.hasPointerCapture(drag.id)) track.releasePointerCapture(drag.id);
        track.classList.remove('is-dragging');
        drag = null;
        sync();
    };
    track.addEventListener('pointerup', finish);
    track.addEventListener('pointercancel', finish);
    track.addEventListener('pointerleave', event => { if (drag && !drag.moved) finish(event); });
    track.addEventListener('lostpointercapture', finish);
    track.addEventListener('click', event => {
        if (!suppressClick) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        suppressClick = false;
    }, true);
    track.addEventListener('dragstart', event => event.preventDefault());
    section.querySelectorAll('[data-carousel-second-image]').forEach(image => {
        const hide = () => image.remove();
        image.addEventListener('error', hide, { once: true });
        if (image.complete && !image.naturalWidth) hide();
    });
    if ('ResizeObserver' in window) new ResizeObserver(sync).observe(track);
    else window.addEventListener('resize', sync, { passive: true });
    sync();
});
