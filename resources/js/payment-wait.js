const waiting = document.querySelector('[data-payment-wait]');

if (waiting) {
    const message = waiting.querySelector('[data-wait-message]');
    const timer = waiting.querySelector('[data-wait-time]');
    const progress = waiting.querySelector('[data-wait-progress]');
    const bar = waiting.querySelector('[data-wait-bar]');
    const steps = [...waiting.querySelectorAll('[data-wait-step]')];
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const startedAt = Date.now();
    let finished = false;
    let checking = false;
    let nextCheck = 4000;
    let failures = 0;

    const phases = [
        { after: 0, step: 1, text: 'Nous attendons la confirmation de votre paiement' },
        { after: 20, step: 1, text: 'Validez la demande Mobile Money sur votre téléphone' },
        { after: 60, step: 2, text: 'Nous vérifions la confirmation auprès de Mobile Money' },
        { after: 150, step: 2, text: 'La confirmation prend plus de temps que prévu. Nous continuons de vérifier' },
    ];

    const formatTime = (seconds) => `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;

    const paint = () => {
        if (finished) return;

        const seconds = Math.floor((Date.now() - startedAt) / 1000);
        const phase = [...phases].reverse().find((item) => seconds >= item.after) ?? phases[0];
        // Approach 92% while the payment is still pending, and reach 100% only after confirmation.
        const percent = Math.round(8 + 84 * (1 - Math.exp(-seconds / 50)));

        if (message && message.textContent !== phase.text) {
            message.textContent = phase.text;
        }
        if (timer) timer.textContent = formatTime(seconds);
        if (bar) bar.style.width = `${percent}%`;
        progress?.setAttribute('aria-valuenow', String(percent));

        for (const step of steps) {
            const index = Number(step.dataset.waitStep);
            step.classList.toggle('is-done', index < phase.step);
            step.classList.toggle('is-current', index === phase.step);
        }
    };

    const finish = (status) => {
        finished = true;
        waiting.classList.add(status === 'paid' ? 'is-complete' : 'is-closed');

        if (status === 'paid') {
            if (bar) bar.style.width = '100%';
            progress?.setAttribute('aria-valuenow', '100');
            if (message) message.textContent = 'Paiement confirmé';
            window.setTimeout(() => window.location.assign(waiting.dataset.successUrl), 700);
            return;
        }

        if (message) message.textContent = 'Le paiement a été refusé. Fermeture de l’attente…';
        window.setTimeout(() => window.location.assign(waiting.dataset.pageUrl), 900);
    };

    const check = async () => {
        if (finished || checking) return;
        checking = true;

        try {
            const response = await fetch(waiting.dataset.statusUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (response.status === 429) {
                failures += 1;
                nextCheck = Math.min(30000, 10000 * failures);
                return;
            }

            if (response.status === 401 || response.status === 419) {
                finished = true;
                if (message) message.textContent = 'Votre session a expiré. Rechargez la page pour suivre ce paiement.';
                return;
            }

            if (!response.ok) {
                failures += 1;
                nextCheck = Math.min(20000, 6000 + failures * 2000);
                return;
            }

            const data = await response.json();
            failures = 0;
            nextCheck = 6000;

            if (data.status === 'paid') {
                finish('paid');
            } else if (['failed', 'cancelled'].includes(data.status)) {
                finish(data.status);
            }
        } catch {
            failures += 1;
            nextCheck = Math.min(20000, 6000 + failures * 2000);
        } finally {
            checking = false;
            if (!finished) window.setTimeout(check, nextCheck);
        }
    };

    paint();
    window.setInterval(paint, 1000);
    window.setTimeout(check, nextCheck);
}
