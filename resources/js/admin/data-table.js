import { t } from '../features/i18n.js';

const dataTableInstances = new WeakMap();
const dataTableSizingPreferences = new WeakMap();

const readNonNegativeNumber = (value, fallback) => {
    if (typeof value !== 'string' || value.trim() === '') return fallback;

    const number = Number(value);
    return Number.isFinite(number) && number >= 0 ? number : fallback;
};

const measureTextWidth = (element, context) => {
    const text = element.textContent?.replace(/\s+/g, ' ').trim() ?? '';
    if (!text) return 0;

    const style = window.getComputedStyle(element);
    context.font = `${style.fontStyle} ${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;

    const letterSpacing = Number.parseFloat(style.letterSpacing) || 0;
    const horizontalSpacing = [
        style.paddingLeft,
        style.paddingRight,
        style.borderLeftWidth,
        style.borderRightWidth,
    ].reduce((total, value) => total + (Number.parseFloat(value) || 0), 0);

    return context.measureText(text).width + letterSpacing * text.length + horizontalSpacing + 8;
};

const distributeWidth = (amount, weights) => {
    const validWeights = weights.map((weight) => (Number.isFinite(weight) && weight > 0 ? weight : 0));
    const totalWeight = validWeights.reduce((total, weight) => total + weight, 0);
    const effectiveWeights = totalWeight > 0 ? validWeights : weights.map(() => 1);
    const effectiveTotal = effectiveWeights.reduce((total, weight) => total + weight, 0);

    return effectiveWeights.map((weight) => amount * weight / effectiveTotal);
};

const fitColumnWidths = (targetWidth, columns, baseWidths, weights) => {
    const minimumWidth = columns.reduce((total, column) => total + column.minWidth, 0);
    const widths = columns.map((column, index) => Math.max(column.minWidth, baseWidths[index]));
    const currentExtra = widths.reduce((total, width, index) => total + width - columns[index].minWidth, 0);
    const targetExtra = Math.max(0, targetWidth - minimumWidth);

    if (currentExtra > targetExtra) {
        const scale = targetExtra / currentExtra;
        return widths.map((width, index) => columns[index].minWidth + (width - columns[index].minWidth) * scale);
    }

    const additions = distributeWidth(targetExtra - currentExtra, weights);
    return widths.map((width, index) => width + additions[index]);
};

export const initializeAdminDataTables = (root = document) => {
    const selector = '[data-data-table], [data-admin-data-table]';
    const containers = [...(root.querySelectorAll?.(selector) ?? [])];

    if (root instanceof Element && root.matches(selector)) containers.unshift(root);

    containers.forEach((container) => {
        dataTableInstances.get(container)?.();
        dataTableInstances.delete(container);

        const table = container.querySelector('[data-data-table-grid], [data-admin-table], table');
        if (!(table instanceof HTMLTableElement)) return;

        const body = table.tBodies.item(0);
        const headers = [...table.querySelectorAll('thead th')];
        if (!body || !headers.length) return;

        const rows = [...body.rows];
        const rowNumberStart = readNonNegativeNumber(table.dataset.rowNumberStart, 1);
        rows.forEach((row, index) => {
            row.dataset.tableOriginalIndex = String(index);
        });

        const syncRowNumbers = () => {
            rows.forEach((row, index) => {
                const cell = row.querySelector('[data-table-row-number]');
                if (cell) cell.textContent = String(rowNumberStart + index);
            });
        };

        syncRowNumbers();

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
        if (table.hasAttribute('data-server-sort')) {
            const filterForm = container.querySelector('[data-table-filter-form], [data-farmer-filter]');
            const selectedSort = filterForm?.querySelector('[data-table-sort-field]')?.value;
            const selectedDirection = filterForm?.querySelector('[data-table-direction-field]')?.value;
            sortButtons.forEach((button) => {
                const active = button.dataset.tableSort === selectedSort;
                button.dataset.sortDirection = active ? selectedDirection : '';
                button.closest('th')?.setAttribute('aria-sort', active ? (selectedDirection === 'desc' ? 'descending' : 'ascending') : 'none');
            });
        }

        sortButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const heading = button.closest('th');
                if (!heading) return;

                const direction = button.dataset.sortDirection === 'asc' ? 'desc' : 'asc';

                if (table.hasAttribute('data-server-sort')) {
                    const form = container.querySelector('[data-table-filter-form], [data-farmer-filter]');
                    const sortField = form?.querySelector('[data-table-sort-field]');
                    const directionField = form?.querySelector('[data-table-direction-field]');
                    if (!(form instanceof HTMLFormElement) || !(sortField instanceof HTMLInputElement) || !(directionField instanceof HTMLInputElement)) return;

                    sortButtons.forEach((otherButton) => {
                        const otherHeading = otherButton.closest('th');
                        otherButton.dataset.sortDirection = '';
                        otherHeading?.setAttribute('aria-sort', 'none');
                    });

                    button.dataset.sortDirection = direction;
                    heading.setAttribute('aria-sort', direction === 'asc' ? 'ascending' : 'descending');
                    sortField.value = button.dataset.tableSort ?? '';
                    directionField.value = direction;
                    form.requestSubmit();

                    if (sortStatus) {
                        const label = button.querySelector('span')?.textContent?.trim() ?? 'column';
                        sortStatus.textContent = t('Sorted all results by :label in :direction order.', { label, direction: t(direction === 'asc' ? 'ascending' : 'descending') });
                    }
                    return;
                }

                const columnIndex = heading.cellIndex;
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
                syncRowNumbers();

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
                    sortStatus.textContent = t('Sorted the current page by :label in :direction order.', { label, direction: t(direction === 'asc' ? 'ascending' : 'descending') });
                }
            });
        });

        let columnGroup = table.querySelector('colgroup');

        if (!columnGroup) {
            columnGroup = document.createElement('colgroup');
            table.insertBefore(columnGroup, table.firstChild);
        }

        if (columnGroup.children.length !== headers.length) {
            columnGroup.replaceChildren(...headers.map(() => document.createElement('col')));
        }

        table.classList.add('data-table__grid');
        table.style.tableLayout = 'fixed';

        const columns = [...columnGroup.children];
        const contentContext = document.createElement('canvas').getContext('2d');
        const sizing = headers.map((heading, index) => {
            const minWidth = Math.max(1, readNonNegativeNumber(heading.dataset.minWidth, 72));
            const defaultWeight = minWidth;
            const defaultContentLimit = minWidth + Math.max(48, minWidth * 0.5);
            const contentWidthLimit = Math.max(
                minWidth,
                readNonNegativeNumber(heading.dataset.contentWidthLimit, defaultContentLimit),
            );
            const cells = rows
                .map((row) => row.cells.item(index))
                .filter((cell) => cell instanceof HTMLElement);
            const contentWidth = contentContext
                ? Math.max(...[heading, ...cells].map((element) => measureTextWidth(element, contentContext)))
                : minWidth;

            return {
                minWidth,
                weight: readNonNegativeNumber(heading.dataset.widthWeight, defaultWeight),
                preferredWidth: Math.max(minWidth, Math.min(contentWidthLimit, contentWidth)),
            };
        });

        const minimumTableWidth = sizing.reduce((total, column) => total + column.minWidth, 0);
        const scrollContainer = container.querySelector('[data-table-scroll]') ?? container;
        const savedSizing = dataTableSizingPreferences.get(container);
        let userWeights = savedSizing?.weights.length === sizing.length ? [...savedSizing.weights] : null;
        let manualTableWidth = userWeights
            ? Math.max(minimumTableWidth, savedSizing.tableWidth)
            : minimumTableWidth;
        let currentWidths = sizing.map((column) => column.preferredWidth);
        let resizeFrame = null;

        const renderWidths = (widths) => {
            currentWidths = widths;
            table.style.width = `${widths.reduce((total, width) => total + width, 0)}px`;
            widths.forEach((width, index) => {
                columns[index].style.width = `${width}px`;
            });
        };

        const syncColumnWidths = () => {
            const viewportWidth = scrollContainer.clientWidth;
            if (viewportWidth <= 0) return;

            const targetWidth = Math.max(viewportWidth, minimumTableWidth, manualTableWidth);
            const widths = fitColumnWidths(
                targetWidth,
                sizing,
                userWeights ? sizing.map((column) => column.minWidth) : sizing.map((column) => column.preferredWidth),
                userWeights ?? sizing.map((column) => column.weight),
            );

            renderWidths(widths);
        };

        const scheduleColumnSync = () => {
            if (resizeFrame !== null) return;

            resizeFrame = window.requestAnimationFrame(() => {
                resizeFrame = null;
                syncColumnWidths();
            });
        };

        const rememberUserWidths = (widths) => {
            userWeights = [...widths];
            const tableWidth = widths.reduce((total, width) => total + width, 0);
            manualTableWidth = tableWidth > scrollContainer.clientWidth
                ? tableWidth
                : minimumTableWidth;
            dataTableSizingPreferences.set(container, {
                weights: [...userWeights],
                tableWidth: manualTableWidth,
            });
        };

        const resizeColumn = (widths, columnIndex, delta) => {
            const nextWidths = [...widths];
            const currentWidth = widths[columnIndex];
            const nextWidth = Math.max(sizing[columnIndex].minWidth, currentWidth + delta);
            const actualDelta = nextWidth - currentWidth;

            if (actualDelta === 0) return nextWidths;
            nextWidths[columnIndex] = nextWidth;

            const otherIndexes = sizing
                .map((_, index) => index)
                .filter((index) => index !== columnIndex);

            if (actualDelta > 0) {
                const capacities = otherIndexes.map((index) => Math.max(0, widths[index] - sizing[index].minWidth));
                const available = capacities.reduce((total, capacity) => total + capacity, 0);
                const transferred = Math.min(actualDelta, available);
                const reductions = distributeWidth(transferred, capacities);

                otherIndexes.forEach((index, otherIndex) => {
                    nextWidths[index] -= reductions[otherIndex];
                });
            } else {
                const additions = distributeWidth(-actualDelta, otherIndexes.map((index) => sizing[index].weight));
                otherIndexes.forEach((index, otherIndex) => {
                    nextWidths[index] += additions[otherIndex];
                });
            }

            return nextWidths;
        };

        headers.forEach((heading) => {
            const handle = heading.querySelector('[data-column-resizer]');
            if (!(handle instanceof HTMLElement)) return;

            handle.addEventListener('click', (event) => event.stopPropagation());

            handle.addEventListener('pointerdown', (event) => {
                if (!event.isPrimary || event.button !== 0) return;

                event.preventDefault();
                event.stopPropagation();
                const columnIndex = heading.cellIndex;
                const pointerId = event.pointerId;
                const startX = event.clientX;
                const startWidths = [...currentWidths];
                handle.setPointerCapture(pointerId);
                handle.classList.add('is-resizing');
                document.body.classList.add('data-table--resizing');

                const resize = (moveEvent) => {
                    if (moveEvent.pointerId !== pointerId) return;
                    renderWidths(resizeColumn(startWidths, columnIndex, moveEvent.clientX - startX));
                };

                const finish = (finishEvent) => {
                    if (finishEvent.pointerId !== pointerId) return;

                    document.removeEventListener('pointermove', resize);
                    document.removeEventListener('pointerup', finish);
                    document.removeEventListener('pointercancel', finish);
                    handle.classList.remove('is-resizing');
                    document.body.classList.remove('data-table--resizing');
                    rememberUserWidths(currentWidths);

                    if (handle.hasPointerCapture(pointerId)) handle.releasePointerCapture(pointerId);
                };

                document.addEventListener('pointermove', resize);
                document.addEventListener('pointerup', finish);
                document.addEventListener('pointercancel', finish);
            });

            handle.addEventListener('keydown', (event) => {
                if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;

                event.preventDefault();
                const delta = event.key === 'ArrowRight' ? 10 : -10;
                renderWidths(resizeColumn(currentWidths, heading.cellIndex, delta));
                rememberUserWidths(currentWidths);
            });
        });

        let resizeObserver = null;
        if ('ResizeObserver' in window) {
            resizeObserver = new ResizeObserver(scheduleColumnSync);
            resizeObserver.observe(scrollContainer);
        } else {
            window.addEventListener('resize', scheduleColumnSync);
        }

        dataTableInstances.set(container, () => {
            resizeObserver?.disconnect();
            window.removeEventListener('resize', scheduleColumnSync);
            if (resizeFrame !== null) window.cancelAnimationFrame(resizeFrame);
        });

        syncColumnWidths();
    });
};
