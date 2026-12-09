const storageKey = 'agrimarket-theme';
const root = document.documentElement;
const toggle = document.querySelector('[data-theme-toggle]');

function applyTheme(theme) {
    const selectedTheme = theme === 'dark' ? 'dark' : 'light';

    root.dataset.theme = selectedTheme;

    if (toggle) {
        const nextTheme = selectedTheme === 'dark' ? 'light' : 'dark';
        toggle.setAttribute('aria-label', `Switch to ${nextTheme} mode`);
        toggle.textContent = `${nextTheme === 'dark' ? 'Dark' : 'Light'} mode`;
    }
}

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

try {
    const savedTheme = window.localStorage.getItem(storageKey);

    if (savedTheme === 'light' || savedTheme === 'dark') {
        applyTheme(savedTheme);
    }
} catch {
    // The default light theme remains available if storage is unavailable.
}
