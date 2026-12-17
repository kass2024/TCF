<section class="listening-hero" aria-labelledby="listening-title">
    <div class="listening-backdrop" aria-hidden="true">
        <img src="{{ asset('media/listening-airfocus.jpg') }}" alt="" width="1800" height="1200" fetchpriority="high">
        <img src="{{ asset('media/listening-headway.jpg') }}" alt="" width="1800" height="1200" loading="lazy">
    </div>
    <div class="listening-hero-content">
        <h1 id="listening-title">{{ config('listening.title') }}</h1>
        <p>{{ config('listening.intro') }}</p>
        <div class="listening-hero-actions">
            <a class="listening-pill" href="#one12">S’entraîner<br>gratuitement</a>
            <a class="listening-pill listening-pill-outline" href="#pispis">S’entraîner avec<br>des tests adaptés</a>
        </div>
    </div>
</section>

<div class="listening-content">
    <section class="listening-panel" id="one12" aria-labelledby="listening-practice-title">
        <div class="listening-section-heading">
            <span aria-hidden="true">01</span>
            <h2 id="listening-practice-title">S’entraîner au TCF</h2>
        </div>
        <p>Choisissez une série et répondez aux questions dans le délai prescrit, chaque question ne comportant qu’une seule réponse correcte parmi les quatre réponses proposées. (Voir les <a href="#cons">Consignes générales de la compréhension orale</a>)</p>
    </section>

    <nav class="listening-series" aria-label="Séries d’entraînement en compréhension orale" aria-describedby="listening-series-note">
        @foreach (config('listening.series') as $series)
            <a href="{{ $series['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $series['label'] }} — site d’origine, nouvel onglet">
                {{ $series['label'] }}
                @if ($series['premium'] ?? false)
                    <span class="listening-crown" aria-label="Premium">♛</span>
                @endif
                <span aria-hidden="true">↗</span>
            </a>
        @endforeach
    </nav>
    <p class="listening-series-note" id="listening-series-note">Les tests audio s’ouvrent sur le site d’origine dans un nouvel onglet.</p>

    <section class="listening-panel" id="pispis" aria-labelledby="listening-adapted-title">
        <div class="listening-section-heading">
            <span aria-hidden="true">02</span>
            <h2 id="listening-adapted-title">Tests adaptés pour une préparation optimale (Compréhension orale)</h2>
        </div>
        <div class="listening-adapted">
            <img src="{{ asset('media/listening-practice.jpg') }}" alt="Deux candidates préparent leur test de compréhension orale sur un ordinateur portable" width="1024" height="768" loading="lazy">
            <div>
                <p>Vous vous sentez prêt ? <a class="listening-subscribe" href="#entrainement">Abonnez-vous</a> à notre <a class="listening-subscribe" href="#entrainement">plate-forme</a> et faites des tests dans les conditions réelles du TCF.</p>
                <p>Évoluez vos résultats, faites les tests autant de fois que vous voulez.</p>
                <hr>
                <p>Afin de vous préparer au mieux au TCF, nous mettons à votre disposition des tests qui réunissent les mêmes conditions que lors d’une session officielle. C’est l’entraînement idéal pour réussir votre examen.</p>
                <a class="listening-pill listening-ready" href="#entrainement">Je suis prêt !</a>
            </div>
        </div>
    </section>

    <section class="listening-panel listening-instructions" id="cons" aria-labelledby="listening-instructions-title">
        <div class="listening-section-heading">
            <span aria-hidden="true">03</span>
            <h2 id="listening-instructions-title">Compréhension Orale : Consignes générales</h2>
        </div>
        <ul>
            @foreach (config('listening.instructions') as $instruction)
                <li>{{ $instruction }}</li>
            @endforeach
            <li>Gérez bien votre temps. Cette partie dure <strong>35 minutes</strong>.</li>
        </ul>
        <p><strong>Cette épreuve est constituée de questions à choix multiples (QCM). Pour chaque question, il y a 4 choix de réponse (A, B, C, D) mais une seule réponse est exacte.</strong></p>
        <p>Les épreuves se présentent selon un principe de difficulté progressive.</p>
        <div class="listening-warning">
            <span aria-hidden="true">!</span>
            <p>Chaque enregistrement n’est diffusé qu’une seule fois.<br>La question est posée après l’écoute du document sonore.</p>
        </div>
    </section>
</div>
