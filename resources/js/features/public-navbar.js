import { initializeRandomLetterSwap } from '../utils/random-letter-swap.js';
import { t } from './i18n.js';

const header = document.querySelector('[data-public-navbar]');

if (header) {
    if (document.documentElement.lang !== 'my') initializeRandomLetterSwap(header.querySelectorAll('#public-navigation > [data-letter-swap]'));
    const toggle = header.querySelector('[data-public-menu-toggle]');
    const navigation = header.querySelector('#public-navigation');
    const mobile = window.matchMedia('(max-width: 900px)');
    const profile = header.querySelector('[data-site-profile-menu]');
    const closeMenu = (restoreFocus = false) => {
        header.removeAttribute('data-menu-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', t('Open navigation menu'));
        navigation.inert = mobile.matches;
        if (restoreFocus) toggle.focus();
    };

    toggle.addEventListener('click', () => {
        if (toggle.getAttribute('aria-expanded') === 'true') return closeMenu();
        if (profile) profile.open = false;
        header.setAttribute('data-menu-open', '');
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', t('Close navigation menu'));
        navigation.inert = false;
        navigation.querySelector('a')?.focus();
    });
    header.addEventListener('click', event => {
        if (event.target instanceof Element && event.target.closest('a, .site-nav__profile')) closeMenu();
    });
    document.addEventListener('click', event => {
        if (!header.contains(event.target)) closeMenu();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && header.hasAttribute('data-menu-open')) {
            event.preventDefault();
            closeMenu(true);
        }
    });
    header.addEventListener('focusout', event => {
        if (event.relatedTarget && !header.contains(event.relatedTarget)) closeMenu();
    });
    mobile.addEventListener('change', () => closeMenu(navigation.contains(document.activeElement) && mobile.matches));

    let queued = false;
    const updateScroll = () => {
        header.classList.toggle('is-scrolled', window.scrollY > 8);
        queued = false;
    };
    window.addEventListener('scroll', () => {
        if (!queued) { queued = true; window.requestAnimationFrame(updateScroll); }
    }, { passive: true });
    window.addEventListener('pageshow', () => { closeMenu(); updateScroll(); });
    closeMenu();
    updateScroll();
}
