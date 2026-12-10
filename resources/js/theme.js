const root = document.documentElement;
const toggle = document.querySelector('[data-theme-toggle]');
const isPortalTheme = root.dataset.themeScope === 'portal';
const storageKey = root.dataset.themeStorageKey;
const themeColor = document.querySelector('meta[name="theme-color"]');

function applyTheme(theme) {
    const selectedTheme = theme === 'dark' ? 'dark' : 'light';

    root.dataset.theme = selectedTheme;
    themeColor?.setAttribute('content', selectedTheme === 'dark' ? '#122B1E' : '#F7F6EF');

    if (toggle) {
        const nextTheme = selectedTheme === 'dark' ? 'light' : 'dark';
        toggle.setAttribute('aria-label', `Switch to ${nextTheme} mode`);
        toggle.textContent = `${nextTheme === 'dark' ? 'Dark' : 'Light'} mode`;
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
