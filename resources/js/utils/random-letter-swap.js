const initialized = new WeakSet();

// Keep the full label in normal flow; positioned visual copies never determine its size or accessible name.
export const initializeRandomLetterSwap = elements => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const hoverPointer = window.matchMedia('(any-hover: hover) and (any-pointer: fine)');
    const resetters = [];

    for (const element of elements) {
        if (initialized.has(element) || element.childElementCount || !element.textContent.trim()) continue;
        initialized.add(element);
        const label = document.createElement('span');
        const original = document.createElement('span');
        const visual = document.createElement('span');
        label.className = 'letter-swap';
        original.className = 'letter-swap__original';
        original.textContent = element.textContent;
        visual.className = 'letter-swap__visual';
        visual.setAttribute('aria-hidden', 'true');
        label.append(original, visual);
        element.replaceChildren(label);
        let running = false;
        let timer = null;

        const reset = () => {
            window.clearTimeout(timer);
            timer = null;
            running = false;
            label.classList.remove('is-swapping');
            visual.replaceChildren();
        };
        resetters.push(reset);

        element.addEventListener('pointerenter', event => {
            if (running || event.pointerType !== 'mouse' || reducedMotion.matches || !hoverPointer.matches) return;
            const characters = Array.from(original.textContent);
            const order = characters.map((_, index) => index).filter(index => !/\s/u.test(characters[index]));
            for (let index = order.length - 1; index > 0; index--) {
                const other = Math.floor(Math.random() * (index + 1));
                [order[index], order[other]] = [order[other], order[index]];
            }
            const ranks = new Map(order.map((index, rank) => [index, rank]));
            const origin = original.getBoundingClientRect();
            const range = document.createRange();
            const fragment = document.createDocumentFragment();
            let offset = 0;
            let finished = 0;

            for (const [index, character] of characters.entries()) {
                range.setStart(original.firstChild, offset);
                range.setEnd(original.firstChild, offset + character.length);
                offset += character.length;
                if (/\s/u.test(character)) continue;
                const bounds = range.getBoundingClientRect();
                const slot = document.createElement('span');
                const track = document.createElement('span');
                slot.className = 'letter-swap__slot';
                slot.style.left = `${bounds.left - origin.left}px`;
                slot.style.width = `${bounds.width}px`;
                track.className = 'letter-swap__track';
                track.style.setProperty('--letter-delay', `${ranks.get(index) * 80 / Math.max(1, order.length - 1)}ms`);
                for (let copy = 0; copy < 2; copy++) {
                    const glyph = document.createElement('span');
                    glyph.textContent = character;
                    track.append(glyph);
                }
                track.addEventListener('animationend', () => {
                    if (++finished === order.length) reset();
                }, { once: true });
                slot.append(track);
                fragment.append(slot);
            }
            if (!order.length) return;
            visual.replaceChildren(fragment);
            running = true;
            label.classList.add('is-swapping');
            // Fallback also restores text if a browser interrupts an animation event.
            timer = window.setTimeout(reset, 400);
        });
        element.addEventListener('click', reset);
    }

    const resetAll = () => resetters.forEach(reset => reset());
    reducedMotion.addEventListener('change', resetAll);
    hoverPointer.addEventListener('change', resetAll);
    window.addEventListener('resize', resetAll, { passive: true });
    window.addEventListener('pagehide', resetAll);
    document.addEventListener('visibilitychange', () => { if (document.hidden) resetAll(); });
};
