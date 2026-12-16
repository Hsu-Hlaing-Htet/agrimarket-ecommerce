const hero = document.querySelector('[data-harvest-hero]');

if (hero) {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
    let frame = null;
    let x = 0;
    let y = 0;
    const paint = () => {
        hero.style.setProperty('--harvest-x', `${x}px`);
        hero.style.setProperty('--harvest-y', `${y}px`);
        frame = null;
    };
    const reset = () => {
        if (frame !== null) cancelAnimationFrame(frame);
        frame = null;
        x = y = 0;
        paint();
    };
    hero.addEventListener('pointermove', event => {
        if (reduced.matches || !finePointer.matches || event.pointerType !== 'mouse') return;
        const bounds = hero.getBoundingClientRect();
        x = Math.max(-1, Math.min(1, (event.clientX - bounds.left) / bounds.width * 2 - 1)) * 8;
        y = Math.max(-1, Math.min(1, (event.clientY - bounds.top) / bounds.height * 2 - 1)) * 6;
        if (frame === null) frame = requestAnimationFrame(paint);
    }, { passive: true });
    hero.addEventListener('pointerleave', reset);
    reduced.addEventListener('change', reset);
    finePointer.addEventListener('change', reset);
    window.addEventListener('pagehide', reset);
}
