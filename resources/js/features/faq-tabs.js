// Native details remain usable if JavaScript is unavailable.
document.querySelectorAll('[data-faq-section]').forEach(section => {
    const tabs = [...section.querySelectorAll('[data-faq-tab]')];
    const panels = [...section.querySelectorAll('[data-faq-panel]')];
    const items = [...section.querySelectorAll('[data-faq-item]')];
    if (!tabs.length || !panels.length) return;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const animations = new WeakMap();
    const setExpanded = (item, open, animate = true) => {
        const height = item.getBoundingClientRect().height;
        animations.get(item)?.cancel();
        const summary = item.querySelector('[data-faq-question]');
        const answer = item.querySelector('.faq-tabs__answer');
        summary.setAttribute('aria-expanded', String(open));
        answer.inert = !open;
        if ((!item.open && !open) || !animate || reducedMotion.matches || typeof item.animate !== 'function') {
            item.open = open; return;
        }
        item.open = true;
        const target = open ? item.getBoundingClientRect().height : summary.getBoundingClientRect().height + 2;
        const animation = item.animate([{ height: `${height}px` }, { height: `${target}px` }], { duration: 230, easing: 'ease-in-out' });
        animations.set(item, animation);
        animation.onfinish = () => { item.open = open; animations.delete(item); };
    };
    const selectTab = (tab, focus = false) => {
        items.forEach(item => setExpanded(item, false, false));
        tabs.forEach(button => { const active = button === tab; button.setAttribute('aria-selected', String(active)); button.tabIndex = active ? 0 : -1; });
        panels.forEach(panel => { panel.hidden = panel.dataset.faqPanel !== tab.dataset.faqTab; });
        if (focus) tab.focus();
    };
    items.forEach(item => {
        item.removeAttribute('name');
        const summary = item.querySelector('[data-faq-question]');
        summary.setAttribute('aria-expanded', String(item.open));
        item.querySelector('.faq-tabs__answer').inert = !item.open;
        summary.addEventListener('click', event => {
            event.preventDefault();
            const open = summary.getAttribute('aria-expanded') !== 'true';
            if (open) items.forEach(other => { if (other !== item) setExpanded(other, false); });
            setExpanded(item, open);
        });
    });
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => selectTab(tab));
        tab.addEventListener('keydown', event => {
            let next;
            if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
            if (event.key === 'ArrowLeft') next = (index - 1 + tabs.length) % tabs.length;
            if (event.key === 'Home') next = 0;
            if (event.key === 'End') next = tabs.length - 1;
            if (next !== undefined) { event.preventDefault(); selectTab(tabs[next], true); }
        });
    });
    panels.forEach(panel => {
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', tabs.find(tab => tab.dataset.faqTab === panel.dataset.faqPanel).id);
        panel.tabIndex = 0;
    });
    section.dataset.faqEnhanced = 'true';
    section.querySelector('[data-faq-tabs]').hidden = false;
    selectTab(tabs[0]);
    reducedMotion.addEventListener('change', () => {
        items.forEach(item => setExpanded(item, item.querySelector('[data-faq-question]').getAttribute('aria-expanded') === 'true', false));
    });
});
