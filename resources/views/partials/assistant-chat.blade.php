<div class="assistant-root" data-assistant-root data-endpoint="{{ route('assistant.chat') }}">
    <button type="button" class="assistant-launcher" data-assistant-toggle aria-expanded="false" aria-controls="assistant-panel">
        <span class="icon icon-message-circle" aria-hidden="true"></span>
        <span class="assistant-launcher-label">Une question ?</span>
    </button>
    <section class="assistant-panel" id="assistant-panel" data-assistant-panel hidden aria-label="Assistant virtuel Réussir TCF-TEF Canada">
        <header class="assistant-head">
            <div>
                <strong>Assistant TCF Canada</strong>
                <small>Réponse instantanée · IA</small>
            </div>
            <button type="button" class="assistant-close" data-assistant-toggle aria-label="Fermer le chat">
                <span class="icon icon-x" aria-hidden="true"></span>
            </button>
        </header>
        <div class="assistant-messages" data-assistant-messages role="log" aria-live="polite">
            <div class="assistant-message is-assistant">Bonjour ! Je peux vous aider à choisir un forfait, comprendre les épreuves du TCF Canada ou trouver la bonne page.</div>
        </div>
        <div class="assistant-suggestions" data-assistant-suggestions>
            <button type="button" data-assistant-suggestion="Quel forfait choisir pour préparer le TCF Canada ?">Quel forfait choisir ?</button>
            <button type="button" data-assistant-suggestion="Quels sont les modes de paiement disponibles ?">Modes de paiement</button>
            <button type="button" data-assistant-suggestion="Quels tests sont inclus dans mon espace ?">Tests inclus</button>
            <button type="button" data-assistant-suggestion="Comment préparer l’expression orale du TCF Canada ?">Préparer l’oral</button>
        </div>
        <form class="assistant-form" data-assistant-form>
            <input type="text" name="website" value="" data-assistant-honeypot autocomplete="off" tabindex="-1" aria-hidden="true" class="assistant-honeypot">
            <textarea id="assistant-input" rows="1" maxlength="1000" placeholder="Posez votre question…" aria-label="Votre message" data-assistant-input required></textarea>
            <button type="submit" class="assistant-send" data-assistant-send aria-label="Envoyer le message">
                <span class="icon icon-arrow-right" aria-hidden="true"></span>
            </button>
        </form>
        <p class="assistant-note">Réponses générées par IA — vérifiez les tarifs et conditions sur les pages officielles.</p>
    </section>
</div>
