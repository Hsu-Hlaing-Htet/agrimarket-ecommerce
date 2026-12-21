import { t } from './features/i18n.js';

const root = document.documentElement;
const toggle = document.querySelector('[data-theme-toggle]');
const isPortalTheme = root.dataset.themeScope === 'portal';
const storageKey = root.dataset.themeStorageKey;
const themeColor = document.querySelector('meta[name="theme-color"]');
const lightThemeColor = root.dataset.themeLightColor || '#F7F6EF';
const darkThemeColor = root.dataset.themeDarkColor || '#122B1E';

function applyTheme(theme) {
    const selectedTheme = theme === 'dark' ? 'dark' : 'light';

    root.dataset.theme = selectedTheme;
    themeColor?.setAttribute('content', selectedTheme === 'dark' ? darkThemeColor : lightThemeColor);

    if (toggle) {
        const nextTheme = selectedTheme === 'dark' ? 'light' : 'dark';
        const nextAction = t(nextTheme === 'dark' ? 'Switch to dark mode' : 'Switch to light mode');
        toggle.setAttribute('aria-label', nextAction);
        toggle.setAttribute('title', nextAction);
        toggle.setAttribute('aria-pressed', String(selectedTheme === 'dark'));

        const label = toggle.querySelector('[data-theme-toggle-label]');
        const labelText = t(nextTheme === 'dark' ? 'Dark mode' : 'Light mode');

        if (label) {
            label.textContent = labelText;
        } else {
            toggle.textContent = labelText;
        }
    }
}

if (isPortalTheme) {
    applyTheme(root.dataset.theme);

    if (toggle) {
        toggle.addEventListener('click', () => {
            const nextTheme = root.dataset.theme === 'dark' ? 'light' : 'dark';

            applyTheme(nextTheme);

            try {
                window.localStorage.setItem(storageKey, nextTheme);
            } catch {
                // The selected theme still works for this page if storage is unavailable.
            }
        });
    }
}
