export const initializeAdminDataTables = () => {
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
