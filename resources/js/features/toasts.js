import { t } from './i18n.js';

export const initializeToasts = () => {
    const toastContainer = document.querySelector('[data-toast-container]');

    if (toastContainer) {
        const toastDefaults = JSON.parse(toastContainer.dataset.toastDefaults);
        const iconTemplates = new Map(
            [...document.querySelectorAll('[data-toast-icon-template]')].map((template) => [
                template.dataset.toastIconTemplate,
                template,
            ]),
        );
        const activeToasts = new Map();
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const hoverPointer = window.matchMedia('(hover: hover) and (pointer: fine)');
        const isToastVariant = (variant) => Object.prototype.hasOwnProperty.call(toastDefaults, variant);

        const fingerprint = (variant, title, message) => `${variant}\u0000${title}\u0000${message}`;

        const createIcon = (variant) => {
            const template = iconTemplates.get(variant);
            const icon = template?.content.querySelector('svg')?.cloneNode(true);

            if (!(icon instanceof SVGElement)) throw new Error(`Missing toast icon template for "${variant}".`);

            return icon;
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
            const title = t(typeof options.title === 'string' && options.title.trim() !== ''
                ? options.title.trim()
                : toastDefaults[variant].title);
            const message = t(typeof options.message === 'string' ? options.message : '');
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
            closeButton.setAttribute('aria-label', t('Dismiss notification: :title', { title }));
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
};
