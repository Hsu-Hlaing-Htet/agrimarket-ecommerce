const panelPortals = new WeakMap();
const validatedForms = new WeakSet();

export const mountAdminDropdownPanel = (anchor, panel) => {
    const dialog = anchor.closest('dialog');

    const host = dialog ?? (anchor.closest('[data-chrono-select], [data-chrono-calendar]') ? document.body : null);
    if (!host || panelPortals.has(panel)) return;

    const placeholder = document.createComment('dropdown-panel');
    panel.before(placeholder);
    host.append(panel);
    panel.classList.add('admin-dropdown-select__panel--floating');
    dialog?.classList.add('ui-modal--dropdown-open');
    panelPortals.set(panel, { dialog, placeholder });
};

export const restoreAdminDropdownPanel = (panel) => {
    const portal = panelPortals.get(panel);

    if (!portal) return;

    portal.placeholder.replaceWith(panel);
    panel.classList.remove('admin-dropdown-select__panel--floating');
    panel.style.removeProperty('left');
    panel.style.removeProperty('top');
    panel.style.removeProperty('width');
    panel.style.removeProperty('min-width');
    panel.style.removeProperty('max-height');
    panelPortals.delete(panel);

    if (portal.dialog && !portal.dialog.querySelector('.admin-dropdown-select__panel--floating')) {
        portal.dialog.classList.remove('ui-modal--dropdown-open');
    }
};

export const positionAdminDropdownPanel = (anchor, panel, maxHeight = 280) => {
    const anchorRect = anchor.getBoundingClientRect();
    const desiredHeight = Math.min(panel.scrollHeight + 2, maxHeight);
    const availableBelow = window.innerHeight - anchorRect.bottom;
    const availableAbove = anchorRect.top;
    const placement = availableBelow < desiredHeight + 18 && availableAbove > availableBelow
        ? 'top'
        : 'bottom';

    panel.dataset.placement = placement;

    if (!panel.classList.contains('admin-dropdown-select__panel--floating')) return;

    const panelHeight = Math.min(desiredHeight, Math.max(0, (placement === 'top' ? availableAbove : availableBelow) - 18));
    panel.style.maxHeight = `${panelHeight}px`;
    const maxWidth = Number.parseFloat(window.getComputedStyle(panel).maxWidth);
    const viewportWidth = Math.max(window.innerWidth - 24, 0);
    const widthLimit = Number.isFinite(maxWidth) ? Math.min(maxWidth, viewportWidth) : viewportWidth;
    const panelWidth = Math.min(Math.max(anchorRect.width, panel.scrollWidth), widthLimit);
    const left = Math.max(12, Math.min(anchorRect.left, window.innerWidth - panelWidth - 12));
    const preferredTop = placement === 'top'
        ? anchorRect.top - panelHeight - 6
        : anchorRect.bottom + 6;
    const top = Math.max(12, Math.min(preferredTop, window.innerHeight - panelHeight - 12));

    // A transformed native dialog becomes the containing block for fixed
    // descendants while its center-morph animation is running. Convert the
    // viewport coordinates into that containing block so portaled panels stay
    // attached to their trigger throughout the animation and modal scrolling.
    const dialog = anchor.closest('dialog');
    if (dialog instanceof HTMLDialogElement) {
        const dialogRect = dialog.getBoundingClientRect();
        const scaleX = dialog.offsetWidth ? dialogRect.width / dialog.offsetWidth : 1;
        const scaleY = dialog.offsetHeight ? dialogRect.height / dialog.offsetHeight : 1;
        const transformed = window.getComputedStyle(dialog).transform !== 'none';

        if (transformed) {
            panel.style.width = `${panelWidth / (scaleX || 1)}px`;
            panel.style.minWidth = `${Math.min(anchorRect.width, panelWidth) / (scaleX || 1)}px`;
            panel.style.left = `${(left - dialogRect.left) / (scaleX || 1) - dialog.clientLeft}px`;
            panel.style.top = `${(top - dialogRect.top) / (scaleY || 1) - dialog.clientTop}px`;
            return;
        }
    }

    panel.style.width = `${panelWidth}px`;
    panel.style.minWidth = `${Math.min(anchorRect.width, panelWidth)}px`;
    panel.style.left = `${left}px`;
    panel.style.top = `${top}px`;
};

const initializeRequiredDropdownValidation = (form) => {
    if (validatedForms.has(form)) return;

    validatedForms.add(form);
    form.addEventListener('submit', (event) => {
        const invalidMenus = [...form.querySelectorAll('[data-admin-dropdown-select]')].flatMap((menu) => {
            const trigger = menu.querySelector('[data-dropdown-trigger]');
            const valueInput = menu.querySelector('[data-dropdown-value]');
            const error = menu.querySelector('[data-dropdown-error]');

            return trigger instanceof HTMLButtonElement
                && trigger.getAttribute('aria-required') === 'true'
                && !trigger.disabled
                && valueInput instanceof HTMLInputElement
                && valueInput.value === ''
                ? [{ trigger, error }]
                : [];
        });

        if (!invalidMenus.length) return;

        event.preventDefault();
        invalidMenus.forEach(({ trigger, error }) => {
            trigger.setAttribute('aria-invalid', 'true');
            if (error instanceof HTMLElement) error.hidden = false;
        });
        invalidMenus[0].trigger.focus();
    });
};

export const setAdminDropdownOptions = (menu, items, selectedValue = '') => {
    const panel = menu.querySelector('[data-dropdown-panel]');
    const template = menu.querySelector('[data-dropdown-option-template]');

    if (!(panel instanceof HTMLElement) || !(template instanceof HTMLTemplateElement)) return;

    const fragment = document.createDocumentFragment();
    let selectedLabel = menu.querySelector('[data-dropdown-label]')?.dataset.dropdownPlaceholder ?? 'Select an option';
    let foundSelection = false;

    items.forEach((item) => {
        const option = template.content.firstElementChild?.cloneNode(true);

        if (!(option instanceof HTMLElement)) return;

        const selected = !foundSelection && item.value === selectedValue;
        const label = option.querySelector('span');

        option.dataset.value = item.value;
        option.setAttribute('aria-selected', String(selected));
        if (label) label.textContent = item.label;
        fragment.append(option);

        if (selected) {
            selectedLabel = item.label;
            foundSelection = true;
        }
    });

    panel.replaceChildren(fragment);

    const valueInput = menu.querySelector('[data-dropdown-value]');
    const display = menu.querySelector('[data-dropdown-selected]');
    const trigger = menu.querySelector('[data-dropdown-trigger]');

    if (valueInput instanceof HTMLInputElement) valueInput.value = foundSelection ? selectedValue : '';
    if (display) display.textContent = selectedLabel;

    if (trigger instanceof HTMLButtonElement) {
        trigger.disabled = menu.dataset.dropdownDisableEmpty === 'true' && items.length === 0;
        trigger.setAttribute('aria-label', `${trigger.dataset.dropdownLabel}: ${selectedLabel}`);
    }
};

export const setAdminDropdownValue = (menu, value, dispatchChange = false) => {
    const options = [...menu.querySelectorAll('[data-dropdown-option]')];
    const selectedOption = options.find((option) => option.dataset.value === value);
    const valueInput = menu.querySelector('[data-dropdown-value]');
    const display = menu.querySelector('[data-dropdown-selected]');
    const trigger = menu.querySelector('[data-dropdown-trigger]');
    const label = selectedOption?.querySelector('span')?.textContent?.trim()
        ?? trigger?.dataset.dropdownPlaceholder
        ?? 'Select an option';

    options.forEach((option) => {
        option.setAttribute('aria-selected', String(option === selectedOption));
    });

    if (valueInput instanceof HTMLInputElement) {
        valueInput.value = selectedOption ? value : '';
        if (dispatchChange) {
            valueInput.dispatchEvent(new Event('input', { bubbles: true }));
            valueInput.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }
    if (display) display.textContent = label;
    if (trigger instanceof HTMLButtonElement) {
        trigger.setAttribute('aria-label', `${trigger.dataset.dropdownLabel}: ${label}`);
    }
};

export const initializeAdminDropdowns = () => {
    document.querySelectorAll('[data-admin-dropdown-select]').forEach((menu) => {
        if (menu.dataset.dropdownInitialized === 'true') return;

        const trigger = menu.querySelector('[data-dropdown-trigger]');
        const panel = menu.querySelector('[data-dropdown-panel]');
        const selectedLabel = menu.querySelector('[data-dropdown-selected]');
        const valueInput = menu.querySelector('[data-dropdown-value]');
        const error = menu.querySelector('[data-dropdown-error]');

        if (!(trigger instanceof HTMLButtonElement) || !(panel instanceof HTMLElement)) return;

        menu.dataset.dropdownInitialized = 'true';
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let closeTimeout = null;
        const isPortaled = menu.dataset.dropdownPortal === 'true';
        const isOpen = () => trigger.getAttribute('aria-expanded') === 'true';
        const options = () => [...panel.querySelectorAll('[data-dropdown-option]')];
        const selectedIndex = () => Math.max(options().findIndex((option) => option.getAttribute('aria-selected') === 'true'), 0);

        const updatePlacement = () => {
            positionAdminDropdownPanel(trigger, panel);
        };

        const followModalMorph = () => {
            const dialog = trigger.closest('dialog');
            if (!(dialog instanceof HTMLDialogElement)) return;

            const follow = () => {
                if (!isOpen()) return;
                updatePlacement();
                if (dialog.getAnimations().some((animation) => animation.playState === 'running')) {
                    window.requestAnimationFrame(follow);
                }
            };

            if (dialog.getAnimations().some((animation) => animation.playState === 'running')) {
                window.requestAnimationFrame(follow);
            }
        };

        const focusOption = (index) => {
            const currentOptions = options();
            if (currentOptions.length) currentOptions[(index + currentOptions.length) % currentOptions.length].focus();
        };

        const hidePanel = () => {
            panel.hidden = true;
            panel.inert = false;
            panel.dataset.state = 'closed';
            panel.removeAttribute('aria-hidden');
            if (isPortaled) restoreAdminDropdownPanel(panel);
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
            if (isOpen() || trigger.disabled || !options().length) return;

            if (closeTimeout !== null) {
                window.clearTimeout(closeTimeout);
                closeTimeout = null;
            }

            if (isPortaled) mountAdminDropdownPanel(trigger, panel);
            panel.hidden = false;
            panel.inert = false;
            panel.removeAttribute('aria-hidden');
            trigger.setAttribute('aria-expanded', 'true');
            updatePlacement();
            followModalMorph();

            window.requestAnimationFrame(() => {
                if (!isOpen()) return;

                panel.dataset.state = 'open';
                focusOption(selectedIndex());
            });
        };

        const selectOption = (option) => {
            if (option.getAttribute('aria-disabled') === 'true') return;

            const value = option.dataset.value ?? '';
            const label = option.querySelector('span')?.textContent?.trim() ?? '';

            options().forEach((item) => {
                item.setAttribute('aria-selected', String(item === option));
            });

            if (valueInput instanceof HTMLInputElement) {
                const changed = valueInput.value !== value;
                valueInput.value = value;

                if (changed) {
                    valueInput.dispatchEvent(new Event('input', { bubbles: true }));
                    valueInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
            if (trigger.dataset.serverInvalid !== 'true') trigger.removeAttribute('aria-invalid');
            if (error instanceof HTMLElement) error.hidden = true;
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
            if (!isOpen()) {
                open();
            } else {
                focusOption(selectedIndex());
            }
        });

        panel.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) return;
            const option = event.target.closest('[data-dropdown-option]');
            if (option instanceof HTMLElement) selectOption(option);
        });

        panel.addEventListener('keydown', (event) => {
            if (!(event.target instanceof HTMLElement)) return;

            const option = event.target.closest('[data-dropdown-option]');
            if (!(option instanceof HTMLElement)) return;

            const index = options().indexOf(option);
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
                focusOption(options().length - 1);
            } else if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                selectOption(option);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                close(true);
            }
        });

        const form = menu.closest('form');
        if (form && trigger.getAttribute('aria-required') === 'true') {
            initializeRequiredDropdownValidation(form);
        }

        valueInput?.addEventListener('change', () => {
            if (!valueInput.value) return;

            if (trigger.dataset.serverInvalid !== 'true') trigger.removeAttribute('aria-invalid');
            if (error instanceof HTMLElement) error.hidden = true;
        });

        document.addEventListener('pointerdown', (event) => {
            if (isOpen() && !menu.contains(event.target) && !panel.contains(event.target)) close();
        });

        document.addEventListener('focusin', (event) => {
            if (isOpen() && !menu.contains(event.target) && !panel.contains(event.target)) close();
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
        window.addEventListener('scroll', () => {
            if (isOpen()) updatePlacement();
        }, { capture: true, passive: true });

        if (menu.dataset.dropdownDisableEmpty === 'true') {
            trigger.disabled = options().length === 0;
        }
    });
};
