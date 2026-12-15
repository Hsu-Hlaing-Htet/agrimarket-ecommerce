export const initializeNotificationMenus = () => {
    document.querySelectorAll('[data-notification-menu]').forEach((menu) => {
        const button = menu.querySelector('[data-notification-toggle]');
        const panel = menu.querySelector('[data-notification-panel]');
        const profileMenu = menu.parentElement?.querySelector('.portal-profile-menu, .site-profile-menu');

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
