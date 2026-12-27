import { t } from './i18n.js';

document.querySelectorAll('[data-ai-chat]').forEach(widget => {
    const launcher = widget.querySelector('[data-ai-chat-open]');
    const panel = widget.querySelector('[data-ai-chat-panel]');
    const input = widget.querySelector('[data-ai-chat-input]');
    const send = widget.querySelector('[data-ai-chat-send]');
    const messages = widget.querySelector('[data-ai-chat-messages]');
    const welcome = widget.querySelector('[data-ai-chat-welcome]');
    const status = widget.querySelector('[data-ai-chat-status]');
    const body = widget.querySelector('[data-ai-chat-body]');
    const loading = widget.querySelector('[data-ai-chat-loading]');
    const prompts = [...widget.querySelectorAll('[data-ai-chat-prompt]')];
    const defaultPrompts = prompts.map(prompt => prompt.dataset.aiChatPrompt);
    const isCustomer = defaultPrompts.includes(t('How can I check my orders?'));
    const mobile = window.matchMedia('(max-width: 640px)');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const defaultPlaceholder = input.placeholder;
    const storageKey = `agrimarket-ai-chat:v2:${widget.dataset.aiChatSession}`;
    const contactUrl = status.querySelector('a')?.href;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const fallbackTemplate = widget.querySelector('[data-ai-chat-image-fallback]');
    let busy = false;
    let lastStatusCheck = 0;
    const saved = (() => {
        try {
            const value = JSON.parse(sessionStorage.getItem(storageKey) || '{}');
            return Array.isArray(value.messages) ? value : {};
        } catch { return {}; }
    })();
    const history = [];
    const safeUrl = value => {
        if (typeof value !== 'string' || !value.trim()) return null;
        try {
            const url = new URL(value, window.location.origin);
            return url.origin === window.location.origin && ['http:', 'https:'].includes(url.protocol) ? url.href : null;
        } catch { return null; }
    };
    // Render a small Markdown subset as DOM nodes. Model output is never interpreted as HTML.
    const inlineMarkdown = value => {
        const fragment = document.createDocumentFragment();
        const pattern = /\*\*([^*\n]+)\*\*|\[([^\]\n]+)\]\(([^\s)]+)\)/g;
        let offset = 0;
        for (const match of value.matchAll(pattern)) {
            fragment.append(document.createTextNode(value.slice(offset, match.index)));
            if (match[1]) {
                const strong = document.createElement('strong');
                strong.textContent = match[1];
                fragment.append(strong);
            } else {
                const url = safeUrl(match[3]);
                if (url) {
                    const link = document.createElement('a');
                    link.href = url;
                    link.textContent = match[2];
                    fragment.append(link);
                } else fragment.append(document.createTextNode(match[2]));
            }
            offset = match.index + match[0].length;
        }
        fragment.append(document.createTextNode(value.slice(offset)));
        return fragment;
    };
    const renderMarkdown = value => {
        const fragment = document.createDocumentFragment();
        let paragraph = [];
        let list = null;
        const flushParagraph = () => {
            if (!paragraph.length) return;
            const element = document.createElement('p');
            element.append(inlineMarkdown(paragraph.join(' ')));
            fragment.append(element);
            paragraph = [];
        };
        for (const raw of value.replace(/\r\n?/g, '\n').split('\n')) {
            const line = raw.trim();
            if (!line) { flushParagraph(); list = null; continue; }
            const heading = line.match(/^(#{1,3})\s+(.+)$/);
            if (heading) {
                flushParagraph(); list = null;
                const element = document.createElement(`h${Math.min(heading[1].length + 2, 5)}`);
                element.append(inlineMarkdown(heading[2]));
                fragment.append(element);
                continue;
            }
            const bullet = line.match(/^[-*+]\s+(.+)$/);
            const numbered = line.match(/^\d+[.)]\s+(.+)$/);
            if (bullet || numbered) {
                flushParagraph();
                const tag = bullet ? 'ul' : 'ol';
                if (!list || list.localName !== tag) {
                    list = document.createElement(tag);
                    fragment.append(list);
                }
                const item = document.createElement('li');
                item.append(inlineMarkdown((bullet || numbered)[1]));
                list.append(item);
                continue;
            }
            list = null;
            paragraph.push(line);
        }
        flushParagraph();
        return fragment;
    };
    let followLatest = true;
    body.addEventListener('scroll', () => {
        followLatest = body.scrollHeight - body.scrollTop - body.clientHeight < 48;
    }, { passive: true });
    const scrollToEnd = (force = false) => window.requestAnimationFrame(() => {
        if (followLatest || force) body.scrollTop = body.scrollHeight;
    });
    const promptSets = {
        products: ['What products are available?', 'How do I shop?', 'How does delivery work?'],
        orders: [isCustomer ? 'How can I check my orders?' : 'How do I shop?', 'How does delivery work?', 'What happens if an order is cancelled?'],
        payments: ['What happens if an order is cancelled?', 'How do I shop?', 'How does delivery work?'],
        delivery: ['How does delivery work?', 'What products are available?', 'What happens if an order is cancelled?'],
        farmers: ['How can I become a farmer?', 'Can I sell immediately after registration?', 'What products are available?'],
        customers: ['How do I shop?', 'What products are available?', 'How does delivery work?'],
    };
    let promptContext = typeof saved.context === 'string' && Object.hasOwn(promptSets, saved.context) ? saved.context : 'default';
    const updatePrompts = context => {
        promptContext = Object.hasOwn(promptSets, context) ? context : 'default';
        const options = promptSets[promptContext] || defaultPrompts;
        prompts.forEach((button, index) => {
            const key = options[index] || defaultPrompts[index];
            if (!key) return;
            button.dataset.aiChatPrompt = t(key);
            button.textContent = t(key);
        });
        promptIndex = 0;
        startTypewriter();
    };
    const save = () => {
        try { sessionStorage.setItem(storageKey, JSON.stringify({ messages: history.slice(-12), draft: input.value.slice(0, 500), context: promptContext })); }
        catch { /* Chat remains usable when browser storage is disabled. */ }
    };
    const setUnavailable = () => {
        status.replaceChildren(document.createTextNode(`${t('AI service is unavailable. Contact Support for help.')} `));
        if (contactUrl) {
            const link = document.createElement('a');
            link.href = contactUrl;
            link.textContent = t('Contact Support');
            status.append(link);
        }
    };
    const setAvailability = (available, reason = '') => {
        widget.dataset.aiChatReason = reason;
        const label = t(available ? 'Online' : reason === 'local_limit' ? 'Limit reached' : 'Offline');
        const dot = widget.querySelector('.ai-chat__status-dot');
        dot.classList.toggle('ai-chat__status-dot--online', available);
        dot.classList.toggle('ai-chat__status-dot--offline', !available);
        widget.querySelector('.ai-chat__status-text').textContent = label;
        launcher.setAttribute('aria-label', `${t('Open AgriMarket Assistant')} — ${label}`);
        if (!busy) {
            if (available) status.textContent = t('Ask an AgriMarket question.');
            else if (reason === 'local_limit') status.textContent = t('AI usage limit reached. Showing approved FAQ guidance instead.');
            else setUnavailable();
        }
    };
    const checkAvailability = async () => {
        if (Date.now() - lastStatusCheck < 60000) return;
        lastStatusCheck = Date.now();
        try {
            const response = await fetch(widget.dataset.aiChatStatusUrl, {
                headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store',
            });
            if (!response.ok) throw new Error('Availability request failed');
            const result = await response.json();
            if (typeof result.available !== 'boolean') throw new Error('Invalid availability response');
            setAvailability(result.available, result.reason);
        } catch {
            // A failed status request cannot establish that the Gemini service is offline.
            // Allow a fresh check when the user opens the panel after a short delay.
            lastStatusCheck = Date.now() - 45000;
        }
    };
    const appendMessage = (content, role, result = {}) => {
        const entry = document.createElement('div');
        entry.className = `ai-chat__message${role === 'assistant' ? ' ai-chat__message--assistant' : ''}`;
        const bubble = document.createElement('div');
        bubble.className = 'ai-chat__bubble';
        if (role === 'assistant') {
            bubble.classList.add('ai-chat__bubble--formatted');
            bubble.append(renderMarkdown(content));
        } else bubble.textContent = content;
        entry.append(bubble);
        if (role === 'assistant' && Array.isArray(result.products) && result.products.length) {
            const list = document.createElement('div');
            list.className = 'ai-chat__products';
            result.products.slice(0, 4).forEach(product => {
                const url = safeUrl(product.url);
                if (!url) return;
                const card = document.createElement('a');
                card.className = 'ai-chat__product';
                card.href = url;
                const media = document.createElement('span');
                media.className = 'ai-chat__product-media';
                const imageUrl = safeUrl(product.image);
                if (imageUrl) {
                    const img = document.createElement('img');
                    img.src = imageUrl;
                    img.alt = '';
                    img.loading = 'lazy';
                    img.addEventListener('error', () => { media.replaceChildren(fallbackTemplate.content.cloneNode(true)); scrollToEnd(); }, { once: true });
                    img.addEventListener('load', () => scrollToEnd(), { once: true });
                    media.append(img);
                } else media.append(fallbackTemplate.content.cloneNode(true));
                const details = document.createElement('span');
                details.className = 'ai-chat__product-details';
                for (const [className, value] of [['ai-chat__product-name', product.name], ['ai-chat__product-price', product.price], ['ai-chat__product-stock', product.availability]]) {
                    const line = document.createElement('span');
                    line.className = className;
                    line.textContent = String(value || '');
                    details.append(line);
                }
                card.append(media, details);
                list.append(card);
            });
            entry.append(list);
        }
        if (role === 'assistant' && Array.isArray(result.orders) && result.orders.length) {
            const list = document.createElement('div');
            list.className = 'ai-chat__orders';
            result.orders.slice(0, 3).forEach(order => {
                const url = safeUrl(order.url);
                if (!url) return;
                const link = document.createElement('a');
                link.href = url;
                link.textContent = `${order.number} · ${order.status}`;
                list.append(link);
            });
            entry.append(list);
        }
        if (role === 'assistant' && Array.isArray(result.links) && result.links.length) {
            const links = document.createElement('div');
            links.className = 'ai-chat__links';
            result.links.slice(0, 2).forEach(item => {
                const url = safeUrl(item.url);
                if (!url) return;
                const link = document.createElement('a');
                link.href = url;
                link.textContent = item.label;
                links.append(link);
            });
            entry.append(links);
        }
        messages.append(entry);
        scrollToEnd();
        return entry;
    };
    document.addEventListener('keydown', () => { widget.dataset.aiChatFocusMode = 'keyboard'; }, true);
    widget.addEventListener('pointerdown', () => { widget.dataset.aiChatFocusMode = 'pointer'; }, true);
    const segmenter = typeof Intl.Segmenter === 'function'
        ? new Intl.Segmenter(document.documentElement.lang, { granularity: 'grapheme' }) : null;
    const characters = value => segmenter ? [...segmenter.segment(value)].map(part => part.segment) : Array.from(value);
    let typingTimer = null;
    let closingTimer = null;
    let promptIndex = 0;
    let letterIndex = 0;
    let deleting = false;
    let lastFailed = null;

    const resizeInput = () => {
        input.style.height = 'auto';
        input.style.height = `${Math.min(input.scrollHeight, 112)}px`;
    };

    const stopTypewriter = () => {
        window.clearTimeout(typingTimer);
        typingTimer = null;
        input.placeholder = defaultPlaceholder;
    };

    const typeNext = () => {
        if (panel.hidden || reducedMotion.matches || input.value || document.hidden || !prompts.length) {
            stopTypewriter();
            return;
        }
        const letters = characters(prompts[promptIndex].textContent.trim());
        letterIndex = Math.max(0, Math.min(letters.length, letterIndex + (deleting ? -1 : 1)));
        input.placeholder = letters.slice(0, letterIndex).join('') || defaultPlaceholder;
        if (letterIndex === letters.length && !deleting) {
            deleting = true;
            typingTimer = window.setTimeout(typeNext, 1500);
        } else if (letterIndex === 0 && deleting) {
            deleting = false;
            promptIndex = (promptIndex + 1) % prompts.length;
            typingTimer = window.setTimeout(typeNext, 360);
        } else {
            typingTimer = window.setTimeout(typeNext, deleting ? 32 : 75);
        }
    };

    const startTypewriter = () => {
        stopTypewriter();
        letterIndex = 0;
        deleting = false;
        if (!reducedMotion.matches && !input.value && !panel.hidden && !document.hidden) {
            typingTimer = window.setTimeout(typeNext, 450);
        }
    };

    const updateMobile = () => {
        const modal = !panel.hidden && mobile.matches;
        panel.setAttribute('aria-modal', String(modal));
        document.body.classList.toggle('ai-chat-mobile-open', modal);
    };

    const reset = () => {
        if (busy) return;
        input.value = '';
        history.length = 0;
        lastFailed = null;
        try { sessionStorage.removeItem(storageKey); } catch { /* Storage may be disabled. */ }
        messages.replaceChildren();
        welcome.hidden = false;
        followLatest = true;
        updatePrompts('default');
        setAvailability(widget.querySelector('.ai-chat__status-dot').classList.contains('ai-chat__status-dot--online'), widget.dataset.aiChatReason);
        promptIndex = 0;
        letterIndex = 0;
        deleting = false;
        resizeInput();
        startTypewriter();
    };

    const open = () => {
        window.clearTimeout(closingTimer);
        panel.classList.remove('is-closing');
        panel.hidden = false;
        launcher.hidden = true;
        launcher.setAttribute('aria-expanded', 'true');
        updateMobile();
        startTypewriter();
        checkAvailability();
        scrollToEnd(true);
        input.focus({ preventScroll: true });
    };

    const hide = () => {
        if (panel.hidden || panel.classList.contains('is-closing')) return;
        stopTypewriter();
        const finish = () => {
            panel.hidden = true;
            panel.classList.remove('is-closing');
            launcher.hidden = false;
            launcher.setAttribute('aria-expanded', 'false');
            updateMobile();
            launcher.focus({ preventScroll: true });
        };
        if (reducedMotion.matches) finish();
        else {
            panel.classList.add('is-closing');
            closingTimer = window.setTimeout(finish, 170);
        }
    };

    const sendMessage = async (value = input.value.trim(), requestId = crypto.randomUUID(), existingEntry = null) => {
        value = value.trim();
        if (!value || busy) { if (!value) input.focus(); return; }
        busy = true;
        send.disabled = true;
        widget.querySelector('[data-ai-chat-reset]').disabled = true;
        const userEntry = existingEntry || appendMessage(value, 'user');
        userEntry.querySelector('[data-ai-chat-retry]')?.remove();
        loading.hidden = false;
        input.value = '';
        resizeInput();
        stopTypewriter();
        status.textContent = t('Waiting for a reply');
        scrollToEnd(true);
        const aborter = new AbortController();
        const timeout = window.setTimeout(() => aborter.abort(), 18000);
        let failureMessage = t('The assistant could not answer right now. Please try again or contact support.');
        try {
            const response = await fetch(widget.dataset.aiChatMessageUrl, {
                method: 'POST', credentials: 'same-origin',
                signal: aborter.signal,
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ message: value, request_id: requestId,
                    history: history.slice(-6).map(({ role, content }) => ({ role, content: content.slice(0, 800) })) }),
            });
            const result = await response.json();
            if (!response.ok) {
                failureMessage = result.errors?.message?.[0] || result.error || (response.status === 429
                    ? t('Too many requests. Please try again shortly.')
                    : failureMessage);
                throw new Error('Request failed');
            }
            history.push({ role: 'user', content: value.slice(0, 500) },
                { role: 'assistant', content: String(result.reply || '').slice(0, 1500) });
            while (history.length > 12) history.shift();
            lastFailed = null;
            appendMessage(String(result.reply || ''), 'assistant', result);
            updatePrompts(result.type === 'faq' ? result.topic : result.type);
            save();
            if (typeof result.available === 'boolean') setAvailability(result.available, result.reason);
            status.textContent = result.notice || (result.type === 'fallback'
                ? t('Ask an AgriMarket question.') : result.source === 'ai'
                ? t('AI response · verify important details before checkout.')
                : t('Based on current AgriMarket records.'));
        } catch {
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.className = 'ai-chat__retry';
            retry.dataset.aiChatRetry = '';
            retry.textContent = t('Retry');
            retry.addEventListener('click', () => sendMessage(value, requestId, userEntry));
            userEntry.append(retry);
            lastFailed = { value, requestId, userEntry };
            status.textContent = failureMessage;
            if (contactUrl) {
                const link = document.createElement('a');
                link.href = contactUrl;
                link.textContent = t('Contact Support');
                status.append(document.createTextNode(' '), link);
            }
            checkAvailability();
        } finally {
            window.clearTimeout(timeout);
            loading.hidden = true;
            busy = false;
            send.disabled = false;
            widget.querySelector('[data-ai-chat-reset]').disabled = false;
            scrollToEnd(true);
        }
    };

    launcher.addEventListener('click', open);
    widget.querySelector('[data-ai-chat-minimize]').addEventListener('click', () => hide());
    widget.querySelector('[data-ai-chat-close]').addEventListener('click', () => hide());
    widget.querySelector('[data-ai-chat-reset]').addEventListener('click', () => { reset(); input.focus(); });
    send.addEventListener('click', () => {
        if (lastFailed && (!input.value.trim() || input.value.trim() === lastFailed.value)) {
            sendMessage(lastFailed.value, lastFailed.requestId, lastFailed.userEntry);
        } else sendMessage();
    });
    input.addEventListener('input', () => {
        resizeInput();
        save();
        if (input.value) stopTypewriter();
        else startTypewriter();
    });
    input.addEventListener('keydown', event => {
        if (event.key !== 'Enter' || event.shiftKey || event.isComposing) return;
        event.preventDefault();
        if (lastFailed && input.value.trim() === lastFailed.value) sendMessage(lastFailed.value, lastFailed.requestId, lastFailed.userEntry);
        else sendMessage();
    });
    prompts.forEach(prompt => prompt.addEventListener('click', () => {
        input.value = prompt.dataset.aiChatPrompt;
        stopTypewriter();
        resizeInput();
        save();
        input.focus();
    }));
    widget.addEventListener('keydown', event => {
        if (panel.hidden) return;
        if (event.key === 'Escape') { event.preventDefault(); hide(); return; }
        if (event.key !== 'Tab' || !mobile.matches) return;
        const focusable = [...panel.querySelectorAll('button:not(:disabled), textarea:not(:disabled), a[href]')];
        const first = focusable[0];
        const last = focusable.at(-1);
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });
    mobile.addEventListener('change', updateMobile);
    reducedMotion.addEventListener('change', () => reducedMotion.matches ? stopTypewriter() : startTypewriter());
    document.addEventListener('visibilitychange', () => document.hidden ? stopTypewriter() : startTypewriter());
    for (const entry of saved.messages?.slice(-12) || []) {
        if (!['user', 'assistant'].includes(entry.role) || typeof entry.content !== 'string') continue;
        const content = entry.content.slice(0, entry.role === 'assistant' ? 1500 : 500);
        appendMessage(content, entry.role);
        history.push({ role: entry.role, content });
    }
    if (history.length) welcome.hidden = true;
    updatePrompts(promptContext);
    input.value = typeof saved.draft === 'string' ? saved.draft.slice(0, 500) : '';
    document.querySelectorAll('form').forEach(form => {
        if (form.action !== widget.dataset.aiChatLogoutUrl) return;
        form.addEventListener('submit', () => {
            try { sessionStorage.removeItem(storageKey); } catch { /* Storage may be disabled. */ }
        });
    });
    resizeInput();
    checkAvailability();
});
