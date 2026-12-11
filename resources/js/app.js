import './theme.js';

const initializeYangonClock = () => {
    const clocks = [...document.querySelectorAll('[data-yangon-clock]')];
    if (!clocks.length) return;

    const timeFormatter = new Intl.DateTimeFormat('en-US', {
        timeZone: 'Asia/Yangon',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
    });
    const dateFormatter = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Yangon',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
    const isoDateFormatter = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Yangon',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    });

    const render = () => {
        const now = new Date();
        const isoDate = Object.fromEntries(
            isoDateFormatter.formatToParts(now).map(({ type, value }) => [type, value]),
        );

        clocks.forEach((clock) => {
            const time = clock.querySelector('[data-yangon-clock-time]');
            const date = clock.querySelector('[data-yangon-clock-date]');

            if (time) {
                time.textContent = timeFormatter.format(now);
                time.dateTime = now.toISOString();
            }

            if (date) {
                date.textContent = dateFormatter.format(now);
                date.dateTime = `${isoDate.year}-${isoDate.month}-${isoDate.day}`;
            }
        });

        window.setTimeout(render, 60_000 - (Date.now() % 60_000));
    };

    render();
};

const initializeNotificationMenus = () => {
    document.querySelectorAll('[data-notification-menu]').forEach((menu) => {
        const button = menu.querySelector('[data-notification-toggle]');
        const panel = menu.querySelector('[data-notification-panel]');
        const profileMenu = menu.parentElement?.querySelector('.portal-profile-menu');

        if (!(button instanceof HTMLButtonElement) || !(panel instanceof HTMLElement)) return;

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let closeTimeout = null;
        const isOpen = () => button.getAttribute('aria-expanded') === 'true';

        const hidePanel = () => {
            panel.hidden = true;
            panel.inert = false;
            panel.dataset.state = 'closed';
            panel.removeAttribute('aria-hidden');
            closeTimeout = null;
        };

        const close = (restoreFocus = false, immediate = false) => {
            if (!isOpen()) return;

            button.setAttribute('aria-expanded', 'false');
            button.setAttribute('aria-label', 'Open notifications');
            button.title = 'Open notifications';
            panel.dataset.state = 'closing';
            panel.inert = true;
            panel.setAttribute('aria-hidden', 'true');

            if (closeTimeout !== null) window.clearTimeout(closeTimeout);

            if (immediate || prefersReducedMotion.matches) {
                hidePanel();
            } else {
                closeTimeout = window.setTimeout(hidePanel, 160);
            }

            if (restoreFocus) button.focus();
        };

        const open = () => {
            if (isOpen()) return;

            if (closeTimeout !== null) {
                window.clearTimeout(closeTimeout);
                closeTimeout = null;
            }

            if (profileMenu instanceof HTMLDetailsElement) profileMenu.open = false;

            panel.hidden = false;
            panel.inert = false;
            panel.removeAttribute('aria-hidden');
            button.setAttribute('aria-expanded', 'true');
            button.setAttribute('aria-label', 'Close notifications');
            button.title = 'Close notifications';

            window.requestAnimationFrame(() => {
                if (isOpen()) panel.dataset.state = 'open';
            });
        };

        button.addEventListener('click', () => {
            if (isOpen()) {
                close();
            } else {
                open();
            }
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

        if (profileMenu instanceof HTMLDetailsElement) {
            profileMenu.addEventListener('toggle', () => {
                if (profileMenu.open) close(false, true);
            });
        }
    });
};

initializeYangonClock();
initializeNotificationMenus();

const initializeAdminDropdowns = () => {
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

initializeAdminDropdowns();

const initializeAdminDataTables = () => {
    document.querySelectorAll('[data-admin-data-table]').forEach((container) => {
        const table = container.querySelector('[data-admin-table]');
        if (!(table instanceof HTMLTableElement)) return;

        const body = table.tBodies.item(0);
        const headers = [...table.querySelectorAll('thead th')];
        if (!body || !headers.length) return;

        const rows = [...body.rows];
        rows.forEach((row, index) => {
            row.dataset.tableOriginalIndex = String(index);
        });

        const rowCheckboxes = [...container.querySelectorAll('[data-table-row-select]')];
        const selectAll = container.querySelector('[data-table-select-all]');
        const selectionStatus = container.querySelector('[data-table-selection-status]');

        const syncSelection = () => {
            const selectedCount = rowCheckboxes.filter((checkbox) => checkbox.checked).length;

            if (selectAll instanceof HTMLInputElement) {
                selectAll.checked = rowCheckboxes.length > 0 && selectedCount === rowCheckboxes.length;
                selectAll.indeterminate = selectedCount > 0 && selectedCount < rowCheckboxes.length;
            }

            rows.forEach((row) => {
                const checkbox = row.querySelector('[data-table-row-select]');
                row.classList.toggle('is-selected', checkbox instanceof HTMLInputElement && checkbox.checked);
            });

            if (selectionStatus) {
                selectionStatus.textContent = selectedCount === 0
                    ? 'No rows selected on this page.'
                    : `${selectedCount} of ${rowCheckboxes.length} rows selected on this page.`;
            }
        };

        if (selectAll instanceof HTMLInputElement) {
            selectAll.addEventListener('change', () => {
                rowCheckboxes.forEach((checkbox) => {
                    checkbox.checked = selectAll.checked;
                });
                syncSelection();
            });
        }

        rowCheckboxes.forEach((checkbox) => checkbox.addEventListener('change', syncSelection));
        syncSelection();

        const sortStatus = container.querySelector('[data-table-sort-status]');
        const sortButtons = [...table.querySelectorAll('[data-table-sort]')];

        sortButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const heading = button.closest('th');
                if (!heading) return;

                const columnIndex = heading.cellIndex;
                const direction = button.dataset.sortDirection === 'asc' ? 'desc' : 'asc';
                const multiplier = direction === 'asc' ? 1 : -1;
                const type = heading.dataset.sortType;

                rows.sort((firstRow, secondRow) => {
                    const firstCell = firstRow.cells.item(columnIndex);
                    const secondCell = secondRow.cells.item(columnIndex);
                    const firstValue = firstCell?.dataset.sortValue ?? firstCell?.textContent?.trim() ?? '';
                    const secondValue = secondCell?.dataset.sortValue ?? secondCell?.textContent?.trim() ?? '';
                    let result;

                    if (type === 'number') {
                        const firstNumber = Number(firstValue);
                        const secondNumber = Number(secondValue);
                        result = Number.isFinite(firstNumber) && Number.isFinite(secondNumber)
                            ? firstNumber - secondNumber
                            : String(firstValue).localeCompare(String(secondValue), undefined, { numeric: true });
                    } else {
                        result = String(firstValue).localeCompare(String(secondValue), undefined, {
                            numeric: true,
                            sensitivity: 'base',
                        });
                    }

                    if (result === 0) {
                        return Number(firstRow.dataset.tableOriginalIndex) - Number(secondRow.dataset.tableOriginalIndex);
                    }

                    return result * multiplier;
                });

                body.append(...rows);

                sortButtons.forEach((otherButton) => {
                    const otherHeading = otherButton.closest('th');
                    if (otherButton !== button) {
                        otherButton.dataset.sortDirection = '';
                        otherHeading?.setAttribute('aria-sort', 'none');
                    }
                });

                button.dataset.sortDirection = direction;
                heading.setAttribute('aria-sort', direction === 'asc' ? 'ascending' : 'descending');

                if (sortStatus) {
                    const label = button.querySelector('span')?.textContent?.trim() ?? 'column';
                    sortStatus.textContent = `Sorted the current page by ${label} in ${direction === 'asc' ? 'ascending' : 'descending'} order.`;
                }
            });
        });

        const initializeResizeHandles = () => {
            let columnGroup = table.querySelector('colgroup');

            if (!columnGroup) {
                columnGroup = document.createElement('colgroup');
                headers.forEach((heading) => {
                    const column = document.createElement('col');
                    const width = heading.getBoundingClientRect().width;

                    if (width > 0) column.style.width = `${width}px`;
                    columnGroup.append(column);
                });
                table.insertBefore(columnGroup, table.firstChild);
            }

            const columns = [...columnGroup.children];
            if (columns.length !== headers.length) return;

            table.style.tableLayout = 'fixed';

            headers.forEach((heading) => {
                const handle = heading.querySelector('[data-column-resizer]');
                if (!(handle instanceof HTMLElement)) return;

                handle.addEventListener('pointerdown', (event) => {
                    if (!event.isPrimary || event.button !== 0) return;

                    const columnIndex = heading.cellIndex;
                    const column = columns[columnIndex];
                    if (!column) return;

                    event.preventDefault();
                    const startX = event.clientX;
                    const startWidth = column.getBoundingClientRect().width;
                    const startTableWidth = table.getBoundingClientRect().width;
                    const minimumWidth = Number(heading.dataset.minWidth) || 72;
                    const pointerId = event.pointerId;
                    handle.setPointerCapture(pointerId);
                    handle.classList.add('is-resizing');
                    document.body.classList.add('admin-data-table--resizing');

                    const resize = (moveEvent) => {
                        if (moveEvent.pointerId !== pointerId) return;

                        const width = Math.max(minimumWidth, Math.min(800, startWidth + moveEvent.clientX - startX));
                        column.style.width = `${width}px`;
                        table.style.width = `${Math.max(container.clientWidth, startTableWidth + width - startWidth)}px`;
                    };

                    const finish = (finishEvent) => {
                        if (finishEvent.pointerId !== pointerId) return;

                        document.removeEventListener('pointermove', resize);
                        document.removeEventListener('pointerup', finish);
                        document.removeEventListener('pointercancel', finish);
                        handle.classList.remove('is-resizing');
                        document.body.classList.remove('admin-data-table--resizing');

                        if (handle.hasPointerCapture(pointerId)) handle.releasePointerCapture(pointerId);
                    };

                    document.addEventListener('pointermove', resize);
                    document.addEventListener('pointerup', finish);
                    document.addEventListener('pointercancel', finish);
                });

                handle.addEventListener('keydown', (event) => {
                    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;

                    event.preventDefault();
                    const column = columns[heading.cellIndex];
                    if (!column) return;

                    const delta = event.key === 'ArrowRight' ? 10 : -10;
                    const currentWidth = column.getBoundingClientRect().width;
                    const minimumWidth = Number(heading.dataset.minWidth) || 72;
                    const width = Math.max(minimumWidth, Math.min(800, currentWidth + delta));

                    column.style.width = `${width}px`;
                    table.style.width = `${Math.max(container.clientWidth, table.getBoundingClientRect().width + width - currentWidth)}px`;
                });
            });
        };

        initializeResizeHandles();
    });
};

initializeAdminDataTables();

document.querySelectorAll('[data-dialog-open]').forEach((button) => {
    button.addEventListener('click', () => {
        const dialog = document.getElementById(button.dataset.dialogOpen);

        if (dialog instanceof HTMLDialogElement) dialog.showModal();
    });
});

document.querySelectorAll('[data-dialog-close]').forEach((button) => {
    button.addEventListener('click', () => button.closest('dialog')?.close());
});

document.querySelectorAll('dialog[data-close-on-backdrop]').forEach((dialog) => {
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
});

const initializeSidebar = (shell, sidebarSelector, openClass, collapsedClass) => {
    const sidebar = shell.querySelector(sidebarSelector);
    if (!sidebar) return;

    const toggles = [...document.querySelectorAll(`[data-sidebar-toggle][aria-controls="${sidebar.id}"]`)];
    const overlay = shell.querySelector('[data-sidebar-overlay]');
    const mobileSidebar = window.matchMedia('(max-width: 900px)');

    const syncToggleState = () => {
        const expanded = mobileSidebar.matches
            ? shell.classList.contains(openClass)
            : !shell.classList.contains(collapsedClass);

        toggles.forEach((toggle) => {
            toggle.setAttribute('aria-expanded', String(expanded));

            const label = toggle.hasAttribute('data-sidebar-toggle-desktop')
                ? (expanded ? 'Collapse sidebar' : 'Expand sidebar')
                : (expanded ? 'Close navigation' : 'Open navigation');

            toggle.setAttribute('aria-label', label);
            toggle.setAttribute('title', label);
        });

        const showNavigationTooltips = !mobileSidebar.matches && shell.classList.contains(collapsedClass);

        shell.querySelectorAll('[data-sidebar-tooltip]').forEach((item) => {
            if (showNavigationTooltips) {
                item.setAttribute('title', item.dataset.sidebarTooltip);
            } else {
                item.removeAttribute('title');
            }
        });
    };

    const closeMobileSidebar = () => {
        shell.classList.remove(openClass);
        syncToggleState();
    };

    toggles.forEach((toggle) => {
        toggle.addEventListener('click', () => {
            shell.classList.toggle(mobileSidebar.matches ? openClass : collapsedClass);
            syncToggleState();
        });
    });

    overlay?.addEventListener('click', closeMobileSidebar);

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !shell.classList.contains(openClass)) return;

        closeMobileSidebar();
        toggles.find((toggle) => getComputedStyle(toggle).display !== 'none')?.focus();
    });

    mobileSidebar.addEventListener('change', () => {
        closeMobileSidebar();
        syncToggleState();
    });

    syncToggleState();
};

const adminShell = document.querySelector('[data-admin-shell]');
const portalShell = document.querySelector('[data-portal-shell]');

if (adminShell) initializeSidebar(adminShell, '.admin-sidebar', 'admin-shell--sidebar-open', 'admin-shell--sidebar-collapsed');
if (portalShell) initializeSidebar(portalShell, '.portal-sidebar', 'portal-shell--sidebar-open', 'portal-shell--sidebar-collapsed');

const toastContainer = document.querySelector('[data-toast-container]');

if (toastContainer) {
    const toastDefaults = {
        success: { title: 'Success', duration: 4000 },
        error: { title: 'Something went wrong', duration: 6000 },
        warning: { title: 'Please note', duration: 5000 },
        info: { title: 'Information', duration: 5000 },
    };
    const toastIcons = {
        success: [['circle', { cx: '12', cy: '12', r: '9' }], ['path', { d: 'm8 12 2.5 2.5L16 9' }]],
        error: [['circle', { cx: '12', cy: '12', r: '9' }], ['path', { d: 'm9 9 6 6m0-6-6 6' }]],
        warning: [['path', { d: 'm10.3 3.9-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3.1l-8-14a2 2 0 0 0-3.4 0Z' }], ['path', { d: 'M12 9v4m0 4h.01' }]],
        info: [['circle', { cx: '12', cy: '12', r: '9' }], ['path', { d: 'M12 11v5m0-8h.01' }]],
    };
    const activeToasts = new Map();
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const hoverPointer = window.matchMedia('(hover: hover) and (pointer: fine)');
    const isToastVariant = (variant) => Object.prototype.hasOwnProperty.call(toastDefaults, variant);

    const fingerprint = (variant, title, message) => `${variant}\u0000${title}\u0000${message}`;

    const createIcon = (variant) => {
        const namespace = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(namespace, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('width', '20');
        svg.setAttribute('height', '20');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '1.9');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');

        for (const [tag, attributes] of toastIcons[variant]) {
            const shape = document.createElementNS(namespace, tag);
            for (const [name, value] of Object.entries(attributes)) shape.setAttribute(name, value);
            svg.append(shape);
        }

        return svg;
    };

    const removeToast = (toast, key) => {
        if (!toast.isConnected || toast.dataset.toastState === 'leaving') return;

        toast.dataset.toastState = 'leaving';
        toast.classList.add('toast--leaving');

        const finish = () => {
            toast.remove();
            if (activeToasts.get(key) === toast) activeToasts.delete(key);
        };

        if (reducedMotion.matches) {
            finish();
            return;
        }

        toast.addEventListener('animationend', (event) => {
            if (event.animationName === 'toast-leave') finish();
        }, { once: true });
        window.setTimeout(finish, 260);
    };

    const initializeToast = (toast) => {
        const variant = isToastVariant(toast.dataset.toastVariant) ? toast.dataset.toastVariant : 'info';
        const title = toast.querySelector('.toast__title')?.textContent?.trim() || toastDefaults[variant].title;
        const message = toast.querySelector('.toast__message')?.textContent?.trim() || '';
        const key = fingerprint(variant, title, message);
        const existing = activeToasts.get(key);

        if (existing?.isConnected && existing !== toast) {
            toast.remove();
            return;
        }

        activeToasts.set(key, toast);

        let remaining = Math.max(0, Number(toast.dataset.toastDuration) || 0);
        let timer = null;
        let startedAt = 0;
        let hovered = false;
        let focused = false;
        let closeHoverTimer = null;
        const persistent = toast.dataset.toastPersistent === 'true' || remaining === 0;
        const closeButton = toast.querySelector('[data-toast-dismiss]');

        const pauseTimer = () => {
            if (timer === null) return;
            window.clearTimeout(timer);
            timer = null;
            remaining = Math.max(0, remaining - (performance.now() - startedAt));
        };

        const resumeTimer = () => {
            if (persistent || hovered || focused || timer !== null || toast.dataset.toastState === 'leaving') return;
            startedAt = performance.now();
            timer = window.setTimeout(() => removeToast(toast, key), remaining);
        };

        toast.addEventListener('pointerenter', () => {
            hovered = true;
            pauseTimer();
        });
        toast.addEventListener('pointerleave', () => {
            hovered = false;
            resumeTimer();
        });
        toast.addEventListener('focusin', () => {
            focused = true;
            pauseTimer();
        });
        toast.addEventListener('focusout', (event) => {
            if (toast.contains(event.relatedTarget)) return;
            focused = false;
            resumeTimer();
        });

        closeButton?.addEventListener('click', () => removeToast(toast, key));

        if (closeButton && hoverPointer.matches && !reducedMotion.matches) {
            closeButton.addEventListener('pointerenter', (event) => {
                if (event.pointerType !== 'mouse') return;
                closeButton.classList.add('toast__dismiss--hover-filling');
                closeHoverTimer = window.setTimeout(() => removeToast(toast, key), 680);
            });
            closeButton.addEventListener('pointerleave', () => {
                if (closeHoverTimer !== null) window.clearTimeout(closeHoverTimer);
                closeHoverTimer = null;
                closeButton.classList.remove('toast__dismiss--hover-filling');
            });
        }

        resumeTimer();
    };

    toastContainer.querySelectorAll('[data-toast]').forEach(initializeToast);

    const showToast = (options = {}) => {
        if (options === null || typeof options !== 'object') options = {};
        const requestedVariant = typeof options.variant === 'string' ? options.variant : 'info';
        const variant = isToastVariant(requestedVariant) ? requestedVariant : 'info';
        const title = typeof options.title === 'string' && options.title.trim() !== ''
            ? options.title.trim()
            : toastDefaults[variant].title;
        const message = typeof options.message === 'string' ? options.message : '';
        const key = fingerprint(variant, title, message.trim());
        const existing = activeToasts.get(key);

        if (existing?.isConnected && existing.dataset.toastState !== 'leaving') return existing;

        const toast = document.createElement('article');
        toast.className = `toast toast--${variant}`;
        toast.dataset.toast = '';
        toast.dataset.toastVariant = variant;
        toast.dataset.toastPersistent = options.persistent === true ? 'true' : 'false';
        toast.dataset.toastDuration = options.persistent === true
            ? '0'
            : String(Number.isFinite(options.duration) && options.duration >= 0 ? options.duration : toastDefaults[variant].duration);
        toast.setAttribute('role', variant === 'error' ? 'alert' : 'status');
        toast.setAttribute('aria-live', variant === 'error' ? 'assertive' : 'polite');
        toast.setAttribute('aria-atomic', 'true');

        const icon = document.createElement('span');
        icon.className = 'toast__icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.append(createIcon(variant));

        const content = document.createElement('div');
        content.className = 'toast__content';
        const heading = document.createElement('p');
        heading.className = 'toast__title';
        heading.textContent = title;
        content.append(heading);

        if (message.trim() !== '') {
            const description = document.createElement('p');
            description.className = 'toast__message';
            description.textContent = message;
            content.append(description);
        }

        toast.append(icon, content);

        const closeButton = document.createElement('button');
        closeButton.className = 'toast__dismiss';
        closeButton.type = 'button';
        closeButton.dataset.toastDismiss = '';
        closeButton.setAttribute('aria-label', `Dismiss notification: ${title}`);
        const fill = document.createElement('span');
        fill.className = 'toast__dismiss-fill';
        fill.setAttribute('aria-hidden', 'true');
        const closeIcon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        closeIcon.setAttribute('viewBox', '0 0 24 24');
        closeIcon.setAttribute('width', '15');
        closeIcon.setAttribute('height', '15');
        closeIcon.setAttribute('fill', 'none');
        closeIcon.setAttribute('stroke', 'currentColor');
        closeIcon.setAttribute('stroke-width', '1.8');
        closeIcon.setAttribute('stroke-linecap', 'round');
        closeIcon.setAttribute('aria-hidden', 'true');
        closeIcon.setAttribute('focusable', 'false');
        const closePath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        closePath.setAttribute('d', 'm18 6-12 12M6 6l12 12');
        closeIcon.append(closePath);
        closeButton.append(fill, closeIcon);
        toast.append(closeButton);

        toastContainer.prepend(toast);
        initializeToast(toast);

        return toast;
    };

    window.AgriMarketToasts = Object.freeze({
        show: showToast,
        dismissAll() {
            toastContainer.querySelectorAll('[data-toast]').forEach((toast) => {
                const variant = isToastVariant(toast.dataset.toastVariant) ? toast.dataset.toastVariant : 'info';
                const title = toast.querySelector('.toast__title')?.textContent?.trim() || toastDefaults[variant].title;
                const message = toast.querySelector('.toast__message')?.textContent?.trim() || '';
                removeToast(toast, fingerprint(variant, title, message));
            });
        },
    });
}
