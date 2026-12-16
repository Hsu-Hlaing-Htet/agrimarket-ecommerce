document.querySelectorAll('[data-role-guide]').forEach(guide => {
    const tabs = [...guide.querySelectorAll('[role="tab"]')];
    const select = (index, focus = false) => {
        tabs.forEach((tab, position) => {
            const active = position === index;
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
            guide.querySelector(`#${tab.getAttribute('aria-controls')}`).hidden = !active;
        });
        if (focus) tabs[index].focus();
    };
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => select(index));
        tab.addEventListener('keydown', event => {
            const next = event.key === 'ArrowRight' ? (index + 1) % tabs.length : event.key === 'ArrowLeft' ? (index - 1 + tabs.length) % tabs.length : event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : null;
            if (next === null) return;
            event.preventDefault(); select(next, true);
        });
    });
});
