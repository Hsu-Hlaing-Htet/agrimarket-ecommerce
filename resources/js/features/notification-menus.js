import { t } from './i18n.js';

const notificationText = (value) => {
    const patterns = [
        [/^(New order|Order accepted|Order ready|Delivery assigned|Order picked up|Order in transit|Order delivered|Order rejected|Order cancelled|Order delivery failed) (#\d+)$/, ':event :number'],
        [/^Payment (paid|failed|cancelled|refunded) for order (#\d+)$/, 'Payment :status for order :number'],
        [/^Order (#\d+) needs your response\.$/, 'Order :number needs your response.'],
        [/^Review assignment for order (#\d+)\.$/, 'Review assignment for order :number.'],
        [/^The offer for order (#\d+) has expired\.$/, 'The offer for order :number has expired.'],
        [/^A customer reviewed a product in order (#\d+)\.$/, 'A customer reviewed a product in order :number.'],
    ];
    for (const [pattern, template] of patterns) {
        const match = value.match(pattern);
        if (!match) continue;
        return t(template, template === ':event :number'
            ? { event: t(match[1]), number: match[2] }
            : template === 'Payment :status for order :number'
                ? { status: t(match[1]), number: match[2] }
                : { number: match[1] });
    }
    return t(value);
};

const notificationTime = (value) => {
    const elapsed = Math.max(0, Date.now() - Date.parse(value));
    if (!Number.isFinite(elapsed)) return '';
    const count = (amount) => new Intl.NumberFormat(document.documentElement.lang === 'my' ? 'my-MM' : 'en-GB').format(amount);
    const minutes = Math.floor(elapsed / 60_000);
    if (minutes < 1) return t('Just now');
    if (minutes < 60) return minutes === 1 ? t('1 min ago') : t(':count mins ago', { count: count(minutes) });
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return hours === 1 ? t('1 hr ago') : t(':count hrs ago', { count: count(hours) });
    const days = Math.floor(hours / 24);
    return days === 1 ? t('1 day ago') : t(':count days ago', { count: count(days) });
};

export const initializeNotificationMenus = () => {
    document.querySelectorAll('[data-notification-menu]').forEach((menu) => {
        if (menu.dataset.notificationsInitialized === 'true') return;
        menu.dataset.notificationsInitialized = 'true';
        const button = menu.querySelector('[data-notification-toggle]');
        const panel = menu.querySelector('[data-notification-panel]');
        const count = menu.querySelector('[data-notification-count]');
        const list = menu.querySelector('[data-notification-list]');
        const empty = menu.querySelector('[data-notification-empty]');
        const error = menu.querySelector('[data-notification-error]');
        const profileMenu = menu.parentElement?.querySelector('.portal-profile-menu, .site-profile-menu');

        if (!(button instanceof HTMLButtonElement) || !(panel instanceof HTMLElement)) return;

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let closeTimeout = null;
        let loading = false;
        let opening = false;
        let rendered = '';
        let refreshTimer = null;
        const isOpen = () => button.getAttribute('aria-expanded') === 'true';

        const showCount = (value) => {
            const unread = Math.max(0, Number(value) || 0);
            count.hidden = unread === 0;
            count.textContent = unread > 99 ? '99+' : String(unread);
            button.setAttribute('aria-label', unread ? t('Notifications, :count unread', { count: unread }) : t('Open notifications'));
        };

        const updateTimes = () => {
            if (!menu.isConnected || document.hidden) return;
            list.querySelectorAll('time[data-notification-time]').forEach((time) => {
                time.textContent = notificationTime(time.dateTime);
            });
        };

        const render = (items) => {
            const fingerprint = JSON.stringify(items.map((item) => [item.id, item.read]));
            if (fingerprint === rendered) return;
            const focusedId = list.contains(document.activeElement) ? document.activeElement?.dataset.notificationId : null;
            rendered = fingerprint;
            list.replaceChildren();
            empty.hidden = items.length > 0;
            for (const item of items) {
                const row = document.createElement('button');
                row.type = 'button';
                row.className = 'portal-notification-item';
                row.dataset.notificationId = item.id;
                if (!item.read) row.classList.add('is-unread');
                const top = document.createElement('span');
                top.className = 'portal-notification-item__top';
                const heading = document.createElement('strong');
                heading.textContent = notificationText(item.title);
                const message = document.createElement('span');
                message.className = 'portal-notification-item__message';
                message.textContent = notificationText(item.message);
                const time = document.createElement('time');
                time.dateTime = item.created_at || '';
                time.dataset.notificationTime = '';
                time.textContent = item.created_at ? notificationTime(item.created_at) : '';
                time.title = item.created_at ? new Intl.DateTimeFormat(document.documentElement.lang === 'my' ? 'my-MM' : 'en-GB', {
                    dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Yangon',
                }).format(new Date(item.created_at)) : '';
                top.append(heading, time);
                row.append(top, message);
                list.append(row);
            }
            if (focusedId) list.querySelector(`[data-notification-id="${CSS.escape(focusedId)}"]`)?.focus({ preventScroll: true });
        };

        const refresh = async () => {
            if (loading || document.hidden || !menu.isConnected) return;
            loading = true;
            try {
                const response = await fetch(menu.dataset.notificationsUrl, {
                    credentials: 'same-origin', headers: { Accept: 'application/json' }, cache: 'no-store',
                });
                if (!response.ok) throw new Error('Notifications could not be loaded.');
                const data = await response.json();
                showCount(data.unread_count);
                render(data.notifications || []);
                error.hidden = true;
            } catch {
                if (isOpen()) error.hidden = false;
            } finally {
                loading = false;
            }
        };

        const scheduleRefresh = () => {
            if (refreshTimer !== null) window.clearTimeout(refreshTimer);
            if (!menu.isConnected) return;
            refreshTimer = window.setTimeout(async () => {
                await refresh();
                scheduleRefresh();
            }, isOpen() ? 5_000 : 15_000);
        };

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
            button.setAttribute('aria-label', t('Open notifications'));
            button.title = t('Open notifications');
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
            scheduleRefresh();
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
            button.setAttribute('aria-label', t('Close notifications'));
            button.title = t('Close notifications');

            window.requestAnimationFrame(() => {
                if (isOpen()) panel.dataset.state = 'open';
            });
            refresh();
            scheduleRefresh();
        };

        list.addEventListener('click', async (event) => {
            const row = event.target instanceof Element ? event.target.closest('[data-notification-id]') : null;
            if (!(row instanceof HTMLButtonElement) || opening) return;
            opening = true;
            row.disabled = true;
            try {
                const readUrl = menu.dataset.notificationsReadUrl.replace('__ID__', encodeURIComponent(row.dataset.notificationId));
                const response = await fetch(readUrl, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                });
                if (!response.ok) throw new Error('Notification could not be opened.');
                const data = await response.json();
                showCount(data.unread_count);
                row.classList.remove('is-unread');
                const target = new URL(data.url, window.location.origin);
                if (target.origin !== window.location.origin) throw new Error('Invalid notification destination.');
                window.location.assign(target.href);
            } catch {
                row.disabled = false;
                error.textContent = t('Notification could not be opened. Please try again.');
                error.hidden = false;
            } finally {
                opening = false;
            }
        });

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

        refresh();
        scheduleRefresh();
        window.setInterval(updateTimes, 30_000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) { updateTimes(); refresh(); scheduleRefresh(); } });
    });
};
