export const initializeAdminDropdowns = () => {
    document.querySelectorAll('[data-admin-dropdown-select]').forEach((menu) => {
        const trigger = menu.querySelector('[data-dropdown-trigger]');
        const panel = menu.querySelector('[data-dropdown-panel]');
        const selectedLabel = menu.querySelector('[data-dropdown-selected]');
        const valueInput = menu.querySelector('[data-dropdown-value]');
        const options = [...menu.querySelectorAll('[data-dropdown-option]')];

        if (!(trigger instanceof HTMLButtonElement) || !(panel instanceof HTMLElement) || trigger.disabled || !options.length) return;

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let closeTimeout = null;
        const isOpen = () => trigger.getAttribute('aria-expanded') === 'true';
        const selectedIndex = () => Math.max(
            options.findIndex((option) => option.getAttribute('aria-selected') === 'true'),
            0,
        );

        const updatePlacement = () => {
            const triggerRect = trigger.getBoundingClientRect();
            const availableBelow = window.innerHeight - triggerRect.bottom;
            const availableAbove = triggerRect.top;
            const panelHeight = Math.min(panel.scrollHeight, 280);
            panel.dataset.placement = availableBelow < panelHeight + 8 && availableAbove > availableBelow
                ? 'top'
                : 'bottom';
        };

        const focusOption = (index) => {
            options[(index + options.length) % options.length].focus();
        };

        const hidePanel = () => {
            panel.hidden = true;
            panel.inert = false;
            panel.dataset.state = 'closed';
            panel.removeAttribute('aria-hidden');
            closeTimeout = null;
        };

        const close = (restoreFocus = false) => {
            if (!isOpen()) return;

            trigger.setAttribute('aria-expanded', 'false');
            panel.dataset.state = 'closing';
            panel.inert = true;
            panel.setAttribute('aria-hidden', 'true');

            if (closeTimeout !== null) window.clearTimeout(closeTimeout);

            if (prefersReducedMotion.matches) {
                hidePanel();
            } else {
                closeTimeout = window.setTimeout(hidePanel, 150);
            }

            if (restoreFocus) trigger.focus();
        };

        const open = () => {
            if (isOpen()) return;

            if (closeTimeout !== null) {
                window.clearTimeout(closeTimeout);
                closeTimeout = null;
            }

            panel.hidden = false;
            panel.inert = false;
            panel.removeAttribute('aria-hidden');
            trigger.setAttribute('aria-expanded', 'true');
            updatePlacement();

            window.requestAnimationFrame(() => {
                if (isOpen()) panel.dataset.state = 'open';
            });

            focusOption(selectedIndex());
        };

        const selectOption = (option) => {
            const value = option.dataset.value ?? '';
            const label = option.querySelector('span')?.textContent?.trim() ?? '';

            options.forEach((item) => {
                item.setAttribute('aria-selected', String(item === option));
            });

            if (valueInput instanceof HTMLInputElement) valueInput.value = value;
            if (selectedLabel) selectedLabel.textContent = label;

            trigger.setAttribute('aria-label', `${trigger.dataset.dropdownLabel}: ${label}`);
            close(true);
        };

        trigger.addEventListener('click', () => {
            if (isOpen()) {
                close();
            } else {
                open();
            }
        });

        trigger.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;

            event.preventDefault();
            if (!isOpen()) open();
            focusOption(selectedIndex());
        });

        options.forEach((option, index) => {
            option.addEventListener('click', () => selectOption(option));
            option.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    focusOption(index + 1);
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    focusOption(index - 1);
                } else if (event.key === 'Home') {
                    event.preventDefault();
                    focusOption(0);
                } else if (event.key === 'End') {
                    event.preventDefault();
                    focusOption(options.length - 1);
                } else if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    selectOption(option);
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    close(true);
                }
            });
        });

        document.addEventListener('pointerdown', (event) => {
            if (isOpen() && !menu.contains(event.target)) close();
        });

        document.addEventListener('focusin', (event) => {
            if (isOpen() && !menu.contains(event.target)) close();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && isOpen()) {
                event.preventDefault();
                close(true);
            }
        });

        window.addEventListener('resize', () => {
            if (isOpen()) updatePlacement();
        });
    });
};
