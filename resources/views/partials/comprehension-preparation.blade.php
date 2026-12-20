@php($data = config('comprehension.'.$mode))
<section class="listening-hero" aria-labelledby="comprehension-title">
    <div class="listening-backdrop" aria-hidden="true">
        <img src="{{ asset('media/listening-airfocus.jpg') }}" alt="" width="1800" height="1200" fetchpriority="high">
        <img src="{{ asset('media/listening-headway.jpg') }}" alt="" width="1800" height="1200" loading="lazy">
    </div>
    <div class="listening-hero-content">
        <h1 id="comprehension-title">{{ $data['title'] }}</h1>
        <p>{{ $data['intro'] }}</p>
        <div class="listening-hero-actions">
            <a class="listening-pill" href="#one12">S’entraîner<br>gratuitement</a>
            <a class="listening-pill listening-pill-outline" href="#pispis">S’entraîner avec<br>des tests adaptés</a>
        </div>
    </div>
</section>

<div class="listening-content">
    <section class="listening-panel" id="one12" aria-labelledby="comprehension-practice-title">
        <div class="listening-section-heading">
            <span aria-hidden="true">01</span>
            <h2 id="comprehension-practice-title">S’entraîner au TCF</h2>
        </div>
        <p>{{ $data['series_intro'] }} (Voir les <a href="#cons">{{ $data['instructions_label'] }}</a>)</p>
    </section>

    <nav class="listening-series" aria-label="Séries d’entraînement">
        @foreach ($data['series'] as $series)
            <a href="{{ route($data['series_route'], ['series' => $series['route']]) }}">{{ $series['label'] }}</a>
        @endforeach
    </nav>

    <section class="listening-panel" id="pispis" aria-labelledby="comprehension-adapted-title">
        <div class="listening-section-heading">
            <span aria-hidden="true">02</span>
            <h2 id="comprehension-adapted-title">{{ $data['adapted_title'] }}</h2>
        </div>
        <div class="listening-adapted">
            <img src="{{ asset($data['image']) }}" alt="{{ $data['image_alt'] }}" width="1024" height="684" loading="lazy">
            <div>
                <p>Vous vous sentez prêt ? <a class="listening-subscribe" href="#entrainement">Abonnez-vous</a> à notre <a class="listening-subscribe" href="#entrainement">plate-forme</a> et faites des tests dans les conditions réelles du TCF.</p>
                <p>Évoluez vos résultats, faites les tests autant de fois que vous voulez.</p>
                <hr>
                <p>Afin de vous préparer au mieux au TCF, nous mettons à votre disposition des tests qui réunissent les mêmes conditions que lors d’une session officielle. C’est l’entraînement idéal pour réussir votre examen.</p>
                <a class="listening-pill listening-ready" href="#entrainement">Je suis prêt !</a>
            </div>
        </div>
    </section>

    <section class="listening-panel listening-instructions" id="cons" aria-labelledby="comprehension-instructions-title">
        <div class="listening-section-heading">
            <span aria-hidden="true">03</span>
            <h2 id="comprehension-instructions-title">{{ $data['instructions_title'] }}</h2>
        </div>
        <ul>
            @foreach ($data['instructions'] as $instruction)
                <li>{{ $instruction }}</li>
            @endforeach
        </ul>
        @isset($data['warning'])
            <div class="listening-warning">
                <span aria-hidden="true">!</span>
                <p>
                    @foreach ($data['warning'] as $line)
                        {{ $line }}@if (! $loop->last)<br>@endif
                    @endforeach
                </p>
            </div>
        @endisset
    </section>
</div>
