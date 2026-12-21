import {
    mountAdminDropdownPanel,
    positionAdminDropdownPanel,
    restoreAdminDropdownPanel,
    setAdminDropdownOptions,
} from './dropdown-select.js';

const parseDate = (value) => {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return null;

    const [year, month, day] = value.split('-').map(Number);
    const date = new Date(year, month - 1, day);

    return date.getFullYear() === year && date.getMonth() === month - 1 && date.getDate() === day
        ? date
        : null;
};

const formatDate = (date) => [
    date.getFullYear().toString().padStart(4, '0'),
    (date.getMonth() + 1).toString().padStart(2, '0'),
    date.getDate().toString().padStart(2, '0'),
].join('-');

const shiftMonth = (date, amount) => new Date(date.getFullYear(), date.getMonth() + amount, 1);
const shiftDateMonth = (date, amount) => {
    const targetMonth = new Date(date.getFullYear(), date.getMonth() + amount, 1);
    const lastDay = new Date(targetMonth.getFullYear(), targetMonth.getMonth() + 1, 0).getDate();

    return new Date(targetMonth.getFullYear(), targetMonth.getMonth(), Math.min(date.getDate(), lastDay));
};

const dateBounds = (root) => {
    let min = parseDate(root.dataset.minDate ?? '');
    let max = parseDate(root.dataset.maxDate ?? '');
    const linkedMin = parseDate(document.getElementById(root.dataset.minField)?.value ?? '');
    const linkedMax = parseDate(document.getElementById(root.dataset.maxField)?.value ?? '');
    if (linkedMin && (!min || linkedMin > min)) min = linkedMin;
    if (linkedMax && (!max || linkedMax < max)) max = linkedMax;
    return { min, max };
};

export const validateChronoSelects = (form) => {
    for (const root of form.querySelectorAll('[data-chrono-select]')) {
        const input = root.querySelector('[data-chrono-input]');
        const trigger = root.querySelector('[data-chrono-trigger]');
        const date = parseDate(input?.value ?? '');
        const { min, max } = dateBounds(root);
        const invalid = (!date && (root.dataset.required === 'true' || input?.value))
            || (date && ((min && date < min) || (max && date > max)));
        if (invalid) {
            trigger?.setAttribute('aria-invalid', 'true');
            trigger?.focus();
            return false;
        }
        trigger?.removeAttribute('aria-invalid');
    }
    return true;
};

const initializedCalendars = new WeakSet();

export const initializeChronoSelects = () => {
    document.querySelectorAll('[data-chrono-select]').forEach((root) => {
        if (initializedCalendars.has(root)) return;

        const trigger = root.querySelector('[data-chrono-trigger]');
        const valueLabel = root.querySelector('[data-chrono-value]');
        const input = root.querySelector('[data-chrono-input]');
        const calendar = root.querySelector('[data-chrono-calendar]');
        const heading = root.querySelector('[data-chrono-heading]');
        const weekdays = root.querySelector('[data-chrono-weekdays]');
        const grid = root.querySelector('[data-chrono-grid]');
        const monthButtons = root.querySelectorAll('[data-chrono-month-change]');
        const monthSelect = root.querySelector('[data-chrono-month]');
        const yearSelect = root.querySelector('[data-chrono-year]');

        if (
            !(trigger instanceof HTMLButtonElement)
            || !(valueLabel instanceof HTMLElement)
            || !(input instanceof HTMLInputElement)
            || !(calendar instanceof HTMLElement)
            || !(heading instanceof HTMLElement)
            || !(weekdays instanceof HTMLElement)
            || !(grid instanceof HTMLElement)
            || !(monthSelect instanceof HTMLElement)
            || !(yearSelect instanceof HTMLElement)
        ) {
            return;
        }

        initializedCalendars.add(root);
        let { min: minDate, max: maxDate } = dateBounds(root);
        let selectedDate = parseDate(root.dataset.initialDate ?? '');
        let visibleMonth = selectedDate
            ? new Date(selectedDate.getFullYear(), selectedDate.getMonth(), 1)
            : maxDate
                ? new Date(maxDate.getFullYear(), maxDate.getMonth(), 1)
                : new Date(new Date().getFullYear(), new Date().getMonth(), 1);

        const displayLocale = document.documentElement.lang === 'my' ? 'my-MM' : 'en';
        const formatLabel = (date) => new Intl.DateTimeFormat(displayLocale, {
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }).format(date);

        const displayDate = new Intl.DateTimeFormat(document.documentElement.lang === 'my' ? 'my-MM' : 'en-GB', {
            day: '2-digit',
            month: '2-digit',
            year: '2-digit',
        });
        // These panels can be moved outside the calendar by the shared dropdown.
        const interactionRoots = [root, calendar, ...calendar.querySelectorAll('[data-dropdown-panel]')];

        const focusDate = (date) => {
            const target = Array.from(grid.querySelectorAll('[data-chrono-day]'))
                .find((button) => button.dataset.date === formatDate(date));

            if (target instanceof HTMLButtonElement && !target.disabled) target.focus();
            else grid.querySelector('[data-chrono-day]:not(:disabled)')?.focus();
        };

        const renderCalendar = () => {
            ({ min: minDate, max: maxDate } = dateBounds(root));
            heading.textContent = new Intl.DateTimeFormat(displayLocale, {
                month: 'long',
                year: 'numeric',
            }).format(visibleMonth);
            const monthOptions = Array.from({ length: 12 }, (_, month) => ({
                value: String(month),
                label: new Intl.DateTimeFormat(displayLocale, { month: 'long' }).format(new Date(2020, month, 1)),
            }));
            const latestYear = maxDate?.getFullYear() ?? new Date().getFullYear();
            const earliestYear = minDate?.getFullYear() ?? Math.min(1900, selectedDate?.getFullYear() ?? 1900);
            const yearOptions = Array.from({ length: latestYear - earliestYear + 1 }, (_, index) => {
                const year = latestYear - index;
                return { value: String(year), label: String(year) };
            });

            setAdminDropdownOptions(monthSelect, monthOptions, String(visibleMonth.getMonth()));
            setAdminDropdownOptions(yearSelect, yearOptions, String(visibleMonth.getFullYear()));

            weekdays.replaceChildren();
            Array.from({ length: 7 }, (_, day) => new Intl.DateTimeFormat(displayLocale, { weekday: 'short' }).format(new Date(2023, 0, day + 1))).forEach((day) => {
                const weekday = document.createElement('span');
                weekday.setAttribute('role', 'columnheader');
                weekday.textContent = day;
                weekdays.append(weekday);
            });

            grid.replaceChildren();
            const firstWeekday = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth(), 1).getDay();
            const daysInMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 0).getDate();
            const rowCount = Math.ceil((firstWeekday + daysInMonth) / 7);
            const today = formatDate(new Date());

            for (let week = 0; week < rowCount; week += 1) {
                const row = document.createElement('div');
                row.className = 'chrono-select__week';
                row.setAttribute('role', 'row');

                for (let weekday = 0; weekday < 7; weekday += 1) {
                    const dayNumber = week * 7 + weekday - firstWeekday + 1;

                    if (dayNumber < 1 || dayNumber > daysInMonth) {
                        const empty = document.createElement('span');
                        empty.setAttribute('role', 'gridcell');
                        empty.setAttribute('aria-hidden', 'true');
                        row.append(empty);
                        continue;
                    }

                    const date = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth(), dayNumber);
                    const dateValue = formatDate(date);
                    const button = document.createElement('button');
                    button.className = 'chrono-select__day';
                    button.type = 'button';
                    button.setAttribute('role', 'gridcell');
                    button.setAttribute('aria-label', formatLabel(date));
                    button.setAttribute('aria-selected', String(selectedDate !== null && dateValue === formatDate(selectedDate)));
                    button.tabIndex = dateValue === (selectedDate ? formatDate(selectedDate) : today) ? 0 : -1;
                    button.textContent = String(dayNumber);
                    button.dataset.chronoDay = '';
                    button.dataset.date = dateValue;
                    button.disabled = (maxDate !== null && date > maxDate) || (minDate !== null && date < minDate);
                    row.append(button);
                }

                grid.append(row);
            }

            if (!grid.querySelector('[data-chrono-day][tabindex="0"]:not(:disabled)')) {
                const first = grid.querySelector('[data-chrono-day]:not(:disabled)');
                if (first) first.tabIndex = 0;
            }
            const nextMonth = shiftMonth(visibleMonth, 1);
            const previousEnd = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth(), 0);
            monthButtons.forEach((button) => {
                if (button instanceof HTMLButtonElement && button.dataset.chronoMonthChange === '1') {
                    button.disabled = maxDate !== null && nextMonth > maxDate;
                } else if (button instanceof HTMLButtonElement) {
                    button.disabled = minDate !== null && previousEnd < minDate;
                }
            });
        };

        let closeTimeout = null;
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

        const positionCalendar = () => positionAdminDropdownPanel(trigger, calendar, 380);
        const followModalMorph = () => {
            const dialog = trigger.closest('dialog');
            if (!(dialog instanceof HTMLDialogElement)) return;

            const follow = () => {
                if (calendar.hidden || trigger.getAttribute('aria-expanded') !== 'true') return;
                positionCalendar();
                if (dialog.getAnimations().some((animation) => animation.playState === 'running')) {
                    window.requestAnimationFrame(follow);
                }
            };

            if (dialog.getAnimations().some((animation) => animation.playState === 'running')) {
                window.requestAnimationFrame(follow);
            }
        };

        const closeCalendar = (restoreFocus = false, immediate = false) => {
            if (calendar.hidden) return;
            [monthSelect, yearSelect].forEach(menu => menu.dispatchEvent(new Event('dropdown:close')));

            trigger.setAttribute('aria-expanded', 'false');
            calendar.dataset.state = 'closing';
            calendar.inert = true;
            calendar.setAttribute('aria-hidden', 'true');

            if (closeTimeout !== null) window.clearTimeout(closeTimeout);

            const hideCalendar = () => {
                calendar.hidden = true;
                calendar.inert = false;
                calendar.dataset.state = 'closed';
                calendar.removeAttribute('aria-hidden');
                restoreAdminDropdownPanel(calendar);
                closeTimeout = null;
            };

            if (prefersReducedMotion.matches || immediate) {
                hideCalendar();
            } else {
                closeTimeout = window.setTimeout(hideCalendar, 150);
            }

            if (restoreFocus) trigger.focus();
        };

        root.addEventListener('chrono:close', () => closeCalendar(false, true));

        const openCalendar = () => {
            ({ min: minDate, max: maxDate } = dateBounds(root));
            if (closeTimeout !== null) {
                window.clearTimeout(closeTimeout);
                closeTimeout = null;
            }

            mountAdminDropdownPanel(trigger, calendar);
            calendar.hidden = false;
            calendar.inert = false;
            calendar.removeAttribute('aria-hidden');
            trigger.setAttribute('aria-expanded', 'true');
            renderCalendar();
            positionCalendar();
            followModalMorph();

            window.requestAnimationFrame(() => {
                if (calendar.hidden || trigger.getAttribute('aria-expanded') !== 'true') return;

                calendar.dataset.state = 'open';
                focusDate(selectedDate ?? maxDate ?? new Date());
            });

        };

        const updateDisplay = () => {
            input.value = selectedDate ? formatDate(selectedDate) : '';
            valueLabel.textContent = selectedDate ? displayDate.format(selectedDate) : 'DD/MM/YY';
            trigger.removeAttribute('aria-invalid');
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        };

        trigger.addEventListener('click', () => {
            if (trigger.getAttribute('aria-expanded') !== 'true') openCalendar();
        });

        monthButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const amount = Number.parseInt(button.dataset.chronoMonthChange ?? '0', 10);
                if (!Number.isFinite(amount)) return;

                const candidate = shiftMonth(visibleMonth, amount);
                if (maxDate && candidate > maxDate && amount > 0) return;
                if (minDate && new Date(candidate.getFullYear(), candidate.getMonth() + 1, 0) < minDate) return;

                visibleMonth = candidate;
                renderCalendar();
            });
        });

        monthSelect.querySelector('[data-dropdown-value]')?.addEventListener('change', (event) => {
            const month = Number.parseInt(event.currentTarget.value, 10);
            if (!Number.isInteger(month) || month < 0 || month > 11) return;

            visibleMonth = new Date(visibleMonth.getFullYear(), month, 1);
            renderCalendar();
        });

        yearSelect.querySelector('[data-dropdown-value]')?.addEventListener('change', (event) => {
            const year = Number.parseInt(event.currentTarget.value, 10);
            if (!Number.isInteger(year)) return;

            visibleMonth = new Date(year, visibleMonth.getMonth(), 1);
            if (maxDate && visibleMonth > maxDate) {
                visibleMonth = new Date(maxDate.getFullYear(), maxDate.getMonth(), 1);
            }
            renderCalendar();
        });

        grid.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) return;

            const dayButton = event.target.closest('[data-chrono-day]');
            if (!(dayButton instanceof HTMLButtonElement) || dayButton.disabled) return;

            selectedDate = parseDate(dayButton.dataset.date ?? '');
            updateDisplay();
            closeCalendar(true);
        });

        grid.addEventListener('keydown', (event) => {
            if (!(event.target instanceof HTMLButtonElement) || !event.target.matches('[data-chrono-day]')) return;

            const currentDate = parseDate(event.target.dataset.date ?? '');
            if (!currentDate) return;

            let nextDate = null;

            switch (event.key) {
                case 'ArrowLeft':
                    nextDate = new Date(currentDate.getFullYear(), currentDate.getMonth(), currentDate.getDate() - 1);
                    break;
                case 'ArrowRight':
                    nextDate = new Date(currentDate.getFullYear(), currentDate.getMonth(), currentDate.getDate() + 1);
                    break;
                case 'ArrowUp':
                    nextDate = new Date(currentDate.getFullYear(), currentDate.getMonth(), currentDate.getDate() - 7);
                    break;
                case 'ArrowDown':
                    nextDate = new Date(currentDate.getFullYear(), currentDate.getMonth(), currentDate.getDate() + 7);
                    break;
                case 'Home':
                    nextDate = new Date(currentDate.getFullYear(), currentDate.getMonth(), currentDate.getDate() - currentDate.getDay());
                    break;
                case 'End':
                    nextDate = new Date(currentDate.getFullYear(), currentDate.getMonth(), currentDate.getDate() + 6 - currentDate.getDay());
                    break;
                case 'PageUp':
                    nextDate = shiftDateMonth(currentDate, -1);
                    break;
                case 'PageDown':
                    nextDate = shiftDateMonth(currentDate, 1);
                    break;
                default:
                    return;
            }

            event.preventDefault();
            if (maxDate && nextDate > maxDate) nextDate = maxDate;
            if (minDate && nextDate < minDate) nextDate = minDate;
            visibleMonth = new Date(nextDate.getFullYear(), nextDate.getMonth(), 1);
            renderCalendar();
            focusDate(nextDate);
        });

        document.addEventListener('click', (event) => {
            // The option may already have been replaced while handling its change.
            const path = event.composedPath();
            if (!interactionRoots.some((element) => path.includes(element))) {
                closeCalendar();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !calendar.hidden) {
                event.preventDefault();
                event.stopPropagation();
                closeCalendar(true);
            }
        });

        window.addEventListener('resize', () => {
            if (calendar.hidden) return;
            positionCalendar();
        }, { passive: true });

        window.addEventListener('scroll', () => {
            if (calendar.hidden) return;
            positionCalendar();
        }, { capture: true, passive: true });

        if (selectedDate) {
            valueLabel.textContent = displayDate.format(selectedDate);
        } else {
            valueLabel.textContent = 'DD/MM/YY';
        }

        renderCalendar();
    });
};
