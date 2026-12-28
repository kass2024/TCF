@extends('layouts.site')

@section('body-class', request()->query('vue') === 'tarifs' ? 'figma-pricing' : 'home-page')

@php
    $skills = config('tcf.skills');
    $skillKeys = ['ecoute', 'lecture', 'ecriture', 'oral'];
    $formats = [
        'tcf' => ['name' => 'TCF Canada', 'organisation' => 'France Éducation international', 'id' => 'tcf-canada',
            'minutes' => [35, 60, 60, 12], 'items' => ['39 questions', '39 questions', '3 tâches', '3 tâches']],
        'tef' => ['name' => 'TEF Canada', 'organisation' => 'CCI Paris Île-de-France', 'id' => 'tef-canada',
            'minutes' => [40, 60, 60, 15], 'items' => ['40 questions', '40 questions', '2 sections', '2 sections']],
    ];
    $descriptions = [
        'tcf' => [
            'Écoutez des extraits sonores et exercez-vous à reconnaître les idées essentielles.',
            'Lisez des textes variés et repérez les informations qui répondent à chaque question.',
            'Écrivez un message, un récit, puis un texte qui compare deux points de vue.',
            'Répondez à un entretien, menez un échange, puis défendez un point de vue.',
        ],
        'tef' => [
            'Écoutez des documents audio et répondez à un questionnaire à choix multiples.',
            'Lisez des documents écrits variés et évaluez votre compréhension de l’écrit.',
            'Écrivez la suite d’un article, puis exprimez et justifiez votre point de vue.',
            'Obtenez des informations, puis présentez un argumentaire pour convaincre.',
        ],
    ];
    $comparison = [
        ['Conçu par', 'France Éducation international', 'CCI Paris Île-de-France'],
        ['Compréhension', '39 questions à l’oral et 39 à l’écrit', '40 questions à l’oral et 40 à l’écrit'],
        ['Expression écrite', '3 tâches, de 60 à 180 mots chacune', '2 sections, de 80 et 200 mots minimum'],
        ['Expression orale', '12 minutes et 3 tâches, face à un examinateur', '15 minutes et 2 sections : obtenir des informations, puis convaincre'],
        ['Résultats', '15 jours ouvrés après réception des épreuves', 'Environ 2 semaines'],
        ['À savoir', '20 jours d’attente avant de le repasser', 'Les quatre épreuves se passent le même jour'],
    ];
    $planGroups = \App\Support\PlanCatalog::groups();
    $planLabels = ['formations' => 'Formations', 'entrainement' => 'Entraînement et Simulateur'];
    $formationPlans = collect($planGroups['formations']['plans'] ?? []);
    $featuredPlan = $formationPlans->firstWhere('popular', true) ?? $formationPlans->firstWhere('slug', 'progression');
    $startUrl = auth()->check() ? route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'dashboard') : route('registration');
    $faqs = [
        ['Qu’est-ce que le TCF Canada ?', 'Le TCF Canada est un test de français conçu par France Éducation international. Il est reconnu par Immigration, Réfugiés et Citoyenneté Canada (IRCC) pour les démarches d’immigration et de citoyenneté.'],
        ['Combien de temps durent les épreuves ?', 'Compréhension orale : 35 minutes. Compréhension écrite : 60 minutes. Expression écrite : 60 minutes. Expression orale : 12 minutes.'],
        ['Quel niveau NCLC dois-je viser ?', 'Le niveau requis dépend de votre programme d’immigration. Nous vous aidons à fixer un objectif réaliste et à suivre votre progression épreuve par épreuve.'],
        ['Puis-je m’entraîner sur mon téléphone ?', 'Oui. La plateforme fonctionne sur ordinateur, tablette et téléphone. Vous retrouvez vos tests et vos résultats dans votre espace.'],
        ['Quelle est la différence entre le TCF Canada et le TEF Canada ?', 'Les deux évaluent les mêmes compétences. Le TCF Canada est conçu par France Éducation international et le TEF Canada par la CCI Paris Île-de-France. Le format et les durées diffèrent.'],
        ['Le TEF Canada est-il valable pour le Québec ?', 'Le Québec accepte le TEF Canada et le TCF Canada, en plus du TEFAQ et du TCF Québec. Consultez les conditions de votre programme.'],
        ['Combien de temps faut-il pour préparer le TCF Canada ?', 'Cela dépend de votre niveau de départ, de votre objectif NCLC et du temps que vous pouvez consacrer à votre préparation.'],
    ];
@endphp

@section('content')
@if (request()->query('vue') === 'tarifs')
    @include('partials.pricing')
@else
<section class="design-hero" aria-labelledby="home-title">
    <div class="design-hero-content container">
        <h1 id="home-title">Réussir son<br><em>TCF Canada</em>,<br> épreuve par épreuve</h1>
        <p>Entraînez-vous au TCF Canada avec plus de 4 000 questions, plus de 40 tests de compréhension et des sujets mis à jour chaque mois.</p>
        <div class="design-actions">
            <a class="design-button" href="{{ $startUrl }}">Commencer maintenant</a>
            <a class="design-button is-outline" href="#tarifs">Voir les tarifs</a>
        </div>
    </div>

    <div class="design-hero-left">
        <img class="design-candidate" src="{{ asset('media/design/figma-candidate-back.webp') }}" alt="" width="730" height="730" fetchpriority="high">
        <img class="design-hero-circle" src="{{ asset('media/design/figma-ring.svg') }}" alt="" width="532" height="532">
        <img class="design-candidate design-candidate-front" src="{{ asset('media/design/figma-candidate-front.webp') }}" alt="" width="730" height="730" fetchpriority="high">
        <a class="design-float design-demo" href="{{ route('listening.test', ['series' => 1]) }}">
            <strong>Compréhension orale</strong>
            <small>{{ \App\Support\FreeTrial::QUESTION_LIMIT }} questions · 35 min</small>
            <span class="design-demo-track" aria-hidden="true">
                <span class="design-play"><img src="{{ asset('media/design/figma-play.svg') }}" alt=""></span>
                <span class="design-wave">@foreach ([10, 18, 11, 24, 28, 17, 32, 18, 30, 23, 36, 15, 23, 15, 24, 14, 25, 10, 18, 12, 16, 8, 16, 9] as $height)<i style="--bar: {{ $height }}px; --motion-index: {{ $loop->index }}"></i>@endforeach</span>
            </span>
        </a>
        <div class="design-float design-candidate-note">
            <span aria-hidden="true">GS</span>
            <div><strong>Gloria Stephan</strong><small>NCLC 9 après un mois</small></div>
        </div>
    </div>

    <div class="design-hero-right">
        <a class="design-float design-course" href="{{ $featuredPlan ? route('forfait', $featuredPlan['slug']) : route('page', 'page-formation') }}">
            <img src="{{ asset('media/design/figma-course.webp') }}" alt="" width="540" height="218" fetchpriority="high">
            <div>
                <strong>{{ $featuredPlan ? 'Formation '.$featuredPlan['name'] : 'Formation individuelle' }}</strong>
                @if ($featuredPlan && $featuredPlan['lessons_count'] && $featuredPlan['lesson_minutes'])
                    <small>{{ $featuredPlan['lessons_count'] }} cours particuliers de {{ $featuredPlan['lesson_minutes'] }} minutes avec un professeur</small>
                @else
                    <small>Cours particuliers avec un professeur</small>
                @endif
            </div>
        </a>
        <a class="design-float design-writing" href="{{ route('page', 'expression-ecrite') }}">
            <img src="{{ asset('media/design/figma-pen.svg') }}" alt="">
            <div><strong>Expression écrite</strong><small>Sujets mis à jour chaque mois</small></div>
        </a>
        <div class="design-float design-report">
            <strong>Votre note par épreuve</strong>
            <small>Exemple de résultat</small>
            @foreach ($skillKeys as $key)
                @php($level = $key === 'ecriture' ? 8 : 9)
                <div class="design-score-line">
                    <span>{{ $skills[$key]['title'] }}</span><b>NCLC {{ $level }}</b>
                    <span class="design-score-meter" aria-hidden="true"><i style="--score: {{ $level * 10 }}%; --motion-index: {{ $loop->index }}"></i></span>
                </div>
            @endforeach
        </div>
    </div>
    <label class="design-motion-toggle"><input type="checkbox" data-motion-off> Réduire les animations</label>
</section>

<section class="design-nclc" aria-labelledby="nclc-title">
    <div class="container">
        <div class="design-stats">
            <dl>
                <div><dt>questions d’entraînement</dt><dd>4 000<sup>+</sup></dd></div>
                <div><dt>extraits sonores</dt><dd>2 000<sup>+</sup></dd></div>
                <div><dt>tests de compréhension</dt><dd>40</dd></div>
                <div><dt>épreuves couvertes</dt><dd>4</dd></div>
            </dl>
            <div class="design-partners">
                <p>Tests reconnus par l’IRCC et le Québec</p>
                <img src="{{ asset('media/design/figma-fei.webp') }}" alt="France Éducation international" width="108" height="49" loading="lazy">
                <img src="{{ asset('media/design/figma-tcf.webp') }}" alt="TCF" width="76" height="46" loading="lazy">
                <img src="{{ asset('media/design/figma-cci.svg') }}" alt="CCI Paris Île-de-France Éducation" width="254" height="45" loading="lazy">
                <img src="{{ asset('media/design/figma-tef.webp') }}" alt="TEF – Test d’évaluation de français" width="220" height="38" loading="lazy">
            </div>
        </div>

        <div class="design-nclc-heading">
            <h2 id="nclc-title">Quel NCLC pour votre projet&nbsp;?</h2>
            <p>Votre programme fixe un niveau minimal par épreuve. Nous vous aidons à fixer un objectif réaliste, puis à le suivre.</p>
        </div>
        <div class="design-nclc-grid">
            <div class="design-programs" aria-label="Objectif de niveau NCLC">
                @foreach ([[4, 'Citoyenneté', 'à l’oral'], [5, 'Mobilité Francophone', null], [7, 'Entrée Express', 'compréhension et expression'], [9, 'Objectif de nos candidats', null]] as [$goal, $label, $description])
                    <div class="{{ $goal === 7 ? 'is-highlighted' : '' }}">
                        <button type="button" data-nclc-goal="{{ $goal }}" aria-pressed="{{ $goal === 7 ? 'true' : 'false' }}">
                            <span><strong>{{ $label }}</strong>@if ($description)<small>{{ $description }}</small>@endif</span>
                            <span class="design-program-level">NCLC {{ $goal }}</span>
                        </button>
                    </div>
                @endforeach
            </div>
            <ol class="design-chart" aria-label="Échelle NCLC de 4 à 10" data-nclc-chart>
                @foreach (range(4, 10) as $level)
                    <li data-nclc-level="{{ $level }}" class="{{ $level <= 7 ? 'is-reached' : '' }} {{ $level === 7 ? 'is-highlighted' : '' }}" style="--level: {{ $level - 3 }}"><span>{{ $level }}</span><i aria-hidden="true"></i></li>
                @endforeach
            </ol>
        </div>
    </div>
</section>

<section class="design-section" id="epreuves" aria-labelledby="epreuves-title">
    <div class="container">
        <h2 id="epreuves-title">Les quatre épreuves, au TCF<br> comme au TEF</h2>
        <p class="design-lead">Les deux tests évaluent les mêmes compétences, sont reconnus par l’IRCC et restent valables 2 ans. Le format et le nombre de questions changent.</p>
        <div class="design-exams" data-tabs>
            <div class="design-segment" role="tablist" aria-label="Format de l’examen">
                @foreach ($formats as $format)
                    <button type="button" role="tab" id="tab-{{ $format['id'] }}" aria-controls="{{ $format['id'] }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $format['name'] }}</button>
                @endforeach
            </div>
            @foreach ($formats as $type => $format)
                <div class="design-exam-panel" id="{{ $format['id'] }}" data-anchor="{{ $format['id'] }}" role="tabpanel" aria-labelledby="tab-{{ $format['id'] }}">
                    <p class="design-format-org">Conçu par {{ $format['organisation'] }}</p>
                    <div class="design-exam-grid">
                        @foreach ($skillKeys as $index => $key)
                            <article class="design-exam">
                                <div>
                                    <h3>{{ $skills[$key]['title'] }}</h3>
                                    <p>{{ $descriptions[$type][$index] }}</p>
                                    <a class="design-link" href="{{ route('page', $skills[$key]['path']) }}">{{ $index < 2 ? 'S’entraîner' : 'Sujets récents' }} <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                                </div>
                                <div class="design-exam-duration">
                                    <strong>{{ $format['minutes'][$index] }}</strong>
                                    <span>minutes</span><small>{{ $format['items'][$index] }}</small>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <h3 class="design-comparison-title">TCF ou TEF : les différences</h3>
        <div class="design-comparison" tabindex="0" role="region" aria-label="Tableau de comparaison du TCF et du TEF">
            <table>
                <thead><tr><th scope="col" aria-label="Critère"></th><th scope="col"><span>TCF Canada</span></th><th scope="col"><span>TEF Canada</span></th></tr></thead>
                <tbody>
                    @foreach ($comparison as [$label, $tcf, $tef])
                        <tr><th scope="row">{{ $label }}</th><td>{{ $tcf }}</td><td>{{ $tef }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="design-comparison-note">Le Québec accepte aussi le TCF Canada et le TEF Canada, en plus du TCF Québec et du TEFAQ.</p>
    </div>
</section>

<section class="design-section design-tinted" aria-labelledby="steps-title">
    <div class="container design-steps">
        <figure>
            <div class="design-workshop">
                <img src="{{ asset('media/design/figma-workshop.webp') }}" alt="Trois personnes étudient ensemble autour d’une table" width="800" height="540" loading="lazy">
                <div class="design-float design-correction">
                    <small>Correction de votre formateur</small>
                    <span>J’habite <del>en</del> <ins>à</ins> Montréal.</span>
                </div>
            </div>
            <figcaption>Cours en ligne du lundi au samedi, via Google Meet ou Zoom. Un formateur corrige vos productions et suit vos progrès dans tous les modules.</figcaption>
        </figure>
        <div>
            <h2 id="steps-title">Trois étapes vers votre objectif NCLC</h2>
            <ol>
                <li><span aria-hidden="true">1</span><div><h3>Créez votre compte</h3><p>Inscrivez-vous en quelques secondes et choisissez le forfait adapté à votre date d’examen.</p></div></li>
                <li><span aria-hidden="true">2</span><div><h3>Entraînez-vous</h3><p>Passez des tests au format officiel et travaillez les sujets récents d’expression écrite et orale.</p></div></li>
                <li><span aria-hidden="true">3</span><div><h3>Suivez vos progrès</h3><p>Obtenez votre note selon le NCLC pour chaque épreuve et ciblez vos points faibles.</p></div></li>
            </ol>
        </div>
    </div>
</section>

<section class="design-section" id="tarifs" aria-labelledby="tarifs-title">
    <div class="container" data-tabs>
        <div class="design-price-head">
            <h2 id="tarifs-title">Choisissez votre forfait</h2>
            @if ($planGroups)
                <div class="design-segment" role="tablist" aria-label="Types de forfaits">
                    @foreach ($planGroups as $key => $group)
                        <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $planLabels[$key] }}</button>
                    @endforeach
                </div>
            @endif
        </div>
        @forelse ($planGroups as $key => $group)
            <div id="{{ $key }}" data-anchor="{{ $key }}" role="tabpanel" aria-labelledby="tab-{{ $key }}">
                <p class="design-lead">{{ $group['description'] }}</p>
                @include('partials.formation-plans', ['plans' => $group['plans'], 'isFormation' => $key === 'formations'])
                @if ($key === 'entrainement')
                    <p class="design-simulator-link"><a class="design-link" href="{{ route('simulator') }}">Accéder au simulateur <span class="icon icon-arrow-right" aria-hidden="true"></span></a></p>
                @endif
            </div>
        @empty
            <p class="design-lead">Les forfaits seront bientôt disponibles.</p>
        @endforelse
        <p class="design-payment-note">Prix en dollars américains (USD). Paiement unique et non récurrent, sans renouvellement automatique. Après confirmation du paiement, vos tests et cours sont accessibles dans votre espace membre pour la durée indiquée. Consultez nos <a href="{{ route('page', 'mentions-legales-et-cgu') }}">conditions d’utilisation</a>, notre <a href="{{ route('page', 'politique-de-confidentialite') }}">politique de confidentialité</a> et notre <a href="{{ route('page', 'politique-de-retour') }}">politique de remboursement et d’annulation</a>.</p>
    </div>
</section>

<section class="design-section design-tinted" aria-labelledby="reviews-title">
    <div class="container">
        <h2 id="reviews-title">Avis de nos candidats</h2>
        <div class="design-reviews">
            <figure class="design-review-featured">
                <strong>NCLC 9</strong>
                <blockquote>Elle a préparé son examen en un mois et a obtenu un NCLC 9. Les séances avec un formateur l’ont aidée à cibler ses difficultés à l’oral et à l’écrit.</blockquote>
                <figcaption>Gloria Stephan</figcaption>
            </figure>
            <div>
                <figure><blockquote>Il indique avoir obtenu un NCLC 8 au TCF Québec et a apprécié les séries d’entraînement.</blockquote><figcaption>Abdelkader Bouzayani</figcaption></figure>
                <figure><blockquote>La pratique sur la plateforme l’a aidé à se sentir prêt le jour du test.</blockquote><figcaption>Jihad Fikani</figcaption></figure>
                <figure><blockquote>Il a particulièrement apprécié les ressources, les tests actualisés et le suivi de Nabil.</blockquote><figcaption>Salim Abdelkrim</figcaption></figure>
            </div>
        </div>
    </div>
</section>

<section class="design-section" aria-labelledby="faq-title">
    <div class="container design-faq">
        <div>
            <h2 id="faq-title">Tout savoir avant de commencer</h2>
            <p class="design-lead">Vous ne trouvez pas votre réponse&nbsp;? Notre équipe vous répond par WhatsApp, téléphone ou e-mail.</p>
            <a class="design-button is-outline" href="{{ route('page', 'contactez-nous') }}">Nous contacter</a>
        </div>
        <div>
            @foreach ($faqs as [$question, $answer])
                <details @if ($loop->first) open @endif>
                    <summary>{{ $question }}<span aria-hidden="true"></span></summary>
                    <p>{{ $answer }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>

<section class="design-end" aria-labelledby="cta-title">
    <div class="container">
        <div><h2 id="cta-title">Prêt à décrocher votre NCLC&nbsp;?</h2><p>Contactez-nous où que vous soyez, nous vous répondrons.</p></div>
        <div class="design-actions">
            <a class="design-button is-light" href="{{ $startUrl }}">Commencer maintenant</a>
            <a class="design-button is-outline-light" href="https://wa.me/{{ preg_replace('/\D/', '', config('tcf.phone')) }}" target="_blank" rel="noopener">WhatsApp</a>
        </div>
    </div>
</section>
@endif
@endsection
