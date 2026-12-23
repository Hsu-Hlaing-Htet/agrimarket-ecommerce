import { clearInlineError, showInlineError } from './inline-validation.js';
import { t } from './i18n.js';

const initialized = new WeakSet();
let active = null;

const parseDate = (value) => {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return null;
    const [year, month, day] = value.split('-').map(Number);
    if (year < 1 || month < 1 || month > 12 || day < 1 || day > new Date(year, month, 0).getDate()) return null;
    return { year, month, day };
};
const iso = ({ year, month, day }) => `${year.toString().padStart(4, '0')}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
const displayDate = (date) => `${String(date.day).padStart(2, '0')}/${String(date.month).padStart(2, '0')}/${date.year}`;
const numbers = (start, end) => Array.from({ length: Math.max(0, end - start + 1) }, (_, index) => start + index);

export const initializeDateWheelPickers = () => {
    document.querySelectorAll('[data-date-wheel]').forEach((root) => {
        if (initialized.has(root)) return;
        initialized.add(root);

        const trigger = root.querySelector('[data-date-wheel-trigger]');
        const input = root.querySelector('[data-date-wheel-input]');
        const popup = root.querySelector('[data-date-wheel-popup]');
        const label = root.querySelector('[data-date-wheel-display]');
        const wheels = Object.fromEntries(['day', 'month', 'year'].map(key => [key, popup.querySelector(`[data-date-wheel-column="${key}"]`)]));
        const today = new Date();
        const max = parseDate(root.dataset.maxDate) ?? {
            year: today.getFullYear(), month: today.getMonth() + 1, day: today.getDate(),
        };
        let draft = null;
        let scrollTimer = null;

        const valuesFor = (key) => {
            if (key === 'year') return numbers(Math.min(1900, draft.year), max.year);
            if (key === 'month') return numbers(1, draft.year === max.year ? max.month : 12);
            const days = new Date(draft.year, draft.month, 0).getDate();
            return numbers(1, draft.year === max.year && draft.month === max.month ? Math.min(days, max.day) : days);
        };
        const paint = (key) => {
            wheels[key].querySelectorAll('[data-value]').forEach(option => {
                option.setAttribute('aria-selected', String(Number(option.dataset.value) === draft[key]));
            });
            wheels[key].setAttribute('aria-activedescendant', `${input.id}-${key}-${draft[key]}`);
        };
        const build = (key) => {
            const wheel = wheels[key];
            const items = valuesFor(key);
            wheel.replaceChildren(...items.map(value => {
                const option = document.createElement('div');
                option.className = 'date-wheel__option';
                option.id = `${input.id}-${key}-${value}`;
                option.dataset.value = String(value);
                option.setAttribute('role', 'option');
                option.textContent = key === 'month'
                    ? new Intl.DateTimeFormat(document.documentElement.lang || 'en', { month: 'short' }).format(new Date(2024, value - 1, 1))
                    : String(value);
                return option;
            }));
            wheel.scrollTop = Math.max(0, items.indexOf(draft[key])) * 40;
            paint(key);
        };
        const select = (key, value, smooth = false) => {
            if (!valuesFor(key).includes(value)) return;
            draft[key] = value;
            if (key === 'year') {
                draft.month = Math.min(draft.month, draft.year === max.year ? max.month : 12);
            }
            if (key === 'year' || key === 'month') {
                draft.day = Math.min(draft.day, valuesFor('day').at(-1));
                if (key === 'year') build('month');
                build('day');
            }
            paint(key);
            if (smooth) {
                const index = valuesFor(key).indexOf(value);
                wheels[key].scrollTo({ top: index * 40, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            }
        };
        const close = (restoreFocus = true) => {
            popup.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            if (active === root) active = null;
            if (restoreFocus) trigger.focus();
        };
        const open = () => {
            if (active && active !== root) active.dispatchEvent(new Event('date-wheel:close'));
            const saved = parseDate(input.value);
            draft = { ...(saved && iso(saved) <= iso(max) ? saved : max) };
            for (const key of ['year', 'month', 'day']) build(key);
            popup.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            const bounds = trigger.getBoundingClientRect();
            const popupHeight = popup.getBoundingClientRect().height;
            popup.style.left = `${Math.max(12, Math.min(bounds.left, window.innerWidth - popup.offsetWidth - 12))}px`;
            popup.style.top = `${bounds.bottom + popupHeight + 8 <= window.innerHeight ? bounds.bottom + 8 : Math.max(12, bounds.top - popupHeight - 8)}px`;
            active = root;
            wheels.day.focus();
        };

        trigger.addEventListener('click', () => popup.hidden ? open() : close());
        root.addEventListener('date-wheel:close', () => close(false));
        popup.addEventListener('click', event => {
            if (!(event.target instanceof Element)) return;
            if (event.target.closest('[data-date-wheel-cancel]')) { close(); return; }
            if (event.target.closest('[data-date-wheel-confirm]')) {
                const value = iso(draft);
                if (value > iso(max)) return;
                input.value = value;
                label.textContent = displayDate(draft);
                clearInlineError(trigger);
                input.dispatchEvent(new Event('change', { bubbles: true }));
                close();
                return;
            }
            const option = event.target.closest('[data-value]');
            const wheel = option?.closest('[data-date-wheel-column]');
            if (wheel) select(wheel.dataset.dateWheelColumn, Number(option.dataset.value), true);
        });
        for (const [key, wheel] of Object.entries(wheels)) {
            wheel.addEventListener('scroll', () => {
                window.clearTimeout(scrollTimer);
                scrollTimer = window.setTimeout(() => {
                    if (popup.hidden) return;
                    const value = valuesFor(key)[Math.round(wheel.scrollTop / 40)];
                    if (value && value !== draft[key]) select(key, value);
                }, 55);
            });
            wheel.addEventListener('keydown', event => {
                const values = valuesFor(key);
                const index = values.indexOf(draft[key]);
                const next = event.key === 'ArrowUp' ? index - 1 : event.key === 'ArrowDown' ? index + 1
                    : event.key === 'PageUp' ? index - 5 : event.key === 'PageDown' ? index + 5
                        : event.key === 'Home' ? 0 : event.key === 'End' ? values.length - 1 : null;
                if (next === null) return;
                event.preventDefault();
                select(key, values[Math.max(0, Math.min(values.length - 1, next))], true);
            });
        }
        root.closest('form')?.addEventListener('submit', event => {
            const value = parseDate(input.value);
            if ((root.dataset.required === 'true' && !value) || (value && iso(value) > iso(max))) {
                event.preventDefault();
                showInlineError(trigger, t('Please select a valid date of birth.'));
                trigger.focus();
            }
        });
    });
};

document.addEventListener('pointerdown', event => {
    if (active && !active.contains(event.target)) active.dispatchEvent(new Event('date-wheel:close'));
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && active) {
        const trigger = active.querySelector('[data-date-wheel-trigger]');
        active.dispatchEvent(new Event('date-wheel:close'));
        trigger?.focus();
        event.preventDefault();
    }
});
