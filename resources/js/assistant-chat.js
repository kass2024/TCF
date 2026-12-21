const assistantRoot = document.querySelector('[data-assistant-root]');

if (assistantRoot) {
    const endpoint = assistantRoot.dataset.endpoint;
    const panel = assistantRoot.querySelector('[data-assistant-panel]');
    const launcher = assistantRoot.querySelector('.assistant-launcher');
    const toggles = Array.from(assistantRoot.querySelectorAll('[data-assistant-toggle]'));
    const form = assistantRoot.querySelector('[data-assistant-form]');
    const input = assistantRoot.querySelector('[data-assistant-input]');
    const sendButton = assistantRoot.querySelector('[data-assistant-send]');
    const messages = assistantRoot.querySelector('[data-assistant-messages]');
    const suggestions = assistantRoot.querySelector('[data-assistant-suggestions]');
    const honeypot = assistantRoot.querySelector('[data-assistant-honeypot]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const storageKey = 'tcf-assistant-conversation';
    let conversationId = null;
    try { conversationId = window.sessionStorage.getItem(storageKey); } catch (error) { conversationId = null; }
    const history = [];
    let busy = false;

    const setOpen = (open) => {
        if (!panel) return;
        panel.hidden = !open;
        assistantRoot.classList.toggle('is-open', open);
        launcher?.setAttribute('aria-expanded', String(open));
        if (open) window.setTimeout(() => input?.focus(), 80);
    };

    toggles.forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            setOpen(panel.hidden);
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && panel && !panel.hidden) setOpen(false);
    });

    const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (character) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[character]));

    const renderMessage = (text) => escapeHtml(text).split(/\r?\n/).map((line) => {
        let output = line
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (match, label, url) => {
                if (!/^(https?:\/\/|\/)/i.test(url)) return label;
                const external = /^https?:/i.test(url);
                return `<a href="${url}"${external ? ' target="_blank" rel="noopener"' : ''}>${label}</a>`;
            });
        if (output.startsWith('- ')) output = '<span class="assistant-bullet">•</span> ' + output.slice(2);
        return output;
    }).join('<br>');

    const appendMessage = (role, text, typing = false) => {
        const element = document.createElement('div');
        element.className = `assistant-message is-${role}${typing ? ' is-typing' : ''}`;
        if (typing) element.textContent = text;
        else element.innerHTML = renderMessage(text);
        messages.appendChild(element);
        messages.scrollTop = messages.scrollHeight;
        return element;
    };

    const ask = async (rawMessage) => {
        const message = rawMessage.trim();
        if (message === '' || busy) return;
        busy = true;
        if (sendButton) sendButton.disabled = true;
        if (suggestions) suggestions.hidden = true;
        input.value = '';
        const priorHistory = history.slice(-8);
        history.push({ role: 'user', text: message });
        appendMessage('user', message);
        const typing = appendMessage('assistant', 'L’assistant rédige une réponse…', true);

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    message,
                    conversation_id: conversationId,
                    history: priorHistory.map((item) => ({ role: item.role, text: String(item.text).slice(0, 700) })),
                    page: window.location.pathname + window.location.search,
                    website: honeypot?.value ?? '',
                }),
            });

            if (response.status === 422) {
                const data = await response.json().catch(() => ({}));
                throw new Error(data.message || 'Message invalide.');
            }
            if (!response.ok) throw new Error('Service indisponible.');

            const data = await response.json();
            if (typeof data.conversation_id === 'string' && data.conversation_id !== '') {
                conversationId = data.conversation_id;
                try { window.sessionStorage.setItem(storageKey, conversationId); } catch (error) { /* storage unavailable */ }
            }
            const reply = typeof data.reply === 'string' && data.reply.trim() !== ''
                ? data.reply.trim()
                : 'Je n’ai pas de réponse pour le moment. Consultez la FAQ ou contactez-nous.';
            typing.remove();
            appendMessage('assistant', reply);
            history.push({ role: 'assistant', text: reply });
        } catch (error) {
            typing.remove();
            const message = error instanceof Error ? error.message : '';
            const fallback = message && message !== 'Failed to fetch' && message !== 'Service indisponible.'
                ? message
                : 'Le chat est momentanément indisponible. Consultez la [FAQ](/faq) ou la [page de contact](/contactez-nous).';
            appendMessage('assistant', fallback);
            history.push({ role: 'assistant', text: fallback });
        } finally {
            busy = false;
            if (sendButton) sendButton.disabled = false;
            input?.focus();
        }
    };

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        ask(input.value);
    });

    input?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            ask(input.value);
        }
    });

    suggestions?.querySelectorAll('[data-assistant-suggestion]').forEach((button) => {
        button.addEventListener('click', () => {
            ask(button.dataset.assistantSuggestion ?? button.textContent ?? '');
        });
    });
}
