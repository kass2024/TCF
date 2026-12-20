@extends('layouts.site')

@section('body-class', 'home-page')

@php
    $skills = config('tcf.skills');
    $skillFormat = [
        'lecture' => ['39 questions', '60 min'],
        'ecoute' => ['39 questions', '35 min'],
        'ecriture' => ['3 tâches', '60 min'],
        'oral' => ['3 tâches', '12 min'],
    ];
    $planGroups = \App\Support\PlanCatalog::groups();
    $groupLabels = [
        'formations' => ['Formations', 'Séances avec un formateur', 'graduation-cap'],
        'entrainement' => ['Entraînement et Simulateur', 'Tests CE / CO et simulateur EE/EO', 'clipboard-check'],
    ];
    $reviews = [
        ['Gloria Stephan', 'NCLC 9', 'Elle a préparé son examen en un mois et a obtenu un NCLC 9. Les séances avec un formateur l’ont aidée à cibler ses difficultés à l’oral et à l’écrit.'],
        ['Soumya Nwt', null, 'Elle souligne l’accompagnement de l’équipe et les conseils de sa formatrice Sarah.'],
        ['Jihad Fikani', null, 'La pratique sur la plateforme l’a aidé à se sentir prêt le jour du test.'],
        ['Abdelkader Bouzayani', 'NCLC 8', 'Il indique avoir obtenu un NCLC 8 au TCF Québec et a apprécié les séries d’entraînement.'],
        ['Sarah Daryf', null, 'Elle remercie les formateurs pour leur soutien et leur accompagnement jusqu’à son objectif.'],
        ['Salim Abdelkrim', null, 'Il a particulièrement apprécié les ressources, les tests actualisés et le suivi de Nabil.'],
    ];
    $faqs = [
        ['Qu’est-ce que le TCF Canada ?', 'Le TCF Canada est un test de français conçu par France Éducation international. Il est reconnu par Immigration, Réfugiés et Citoyenneté Canada (IRCC) pour les démarches d’immigration et de citoyenneté.'],
        ['Combien de temps durent les épreuves ?', 'Les quatre épreuves sont obligatoires : compréhension orale (35 min), compréhension écrite (60 min), expression écrite (60 min) et expression orale (12 min).'],
        ['Quel niveau NCLC dois-je viser ?', 'Le niveau requis dépend de votre programme d’immigration. Nous vous aidons à fixer un objectif réaliste et à suivre votre progression épreuve par épreuve.'],
        ['Puis-je m’entraîner sur mon téléphone ?', 'Oui. La plateforme fonctionne sur ordinateur, tablette et téléphone : vous retrouvez vos tests et vos résultats dans votre espace.'],
        ['Qu’est-ce que le TEF Canada ?', 'Le TEF Canada est la version canadienne du Test d’évaluation de français, délivré par la CCI Paris Île-de-France. Reconnu par l’IRCC depuis 2002, il sert aux démarches d’immigration fédérale, de citoyenneté et de reconnaissance professionnelle au Canada.'],
        ['Quelle est la différence entre le TCF Canada et le TEF Canada ?', 'Les deux tests évaluent les mêmes quatre compétences et sont reconnus par l’IRCC. Le TCF Canada est conçu par France Éducation international, tandis que le TEF Canada est proposé par la CCI Paris Île-de-France. Leurs formats et durées diffèrent légèrement : choisissez celui qui correspond à vos besoins et aux dates disponibles dans votre centre agréé.'],
        ['Le TEF Canada est-il valable pour le Québec ?', 'Le TEF Canada et le TCF Canada concernent les démarches d’immigration fédérale. Pour l’immigration au Québec, on utilise le TEFAQ (version québécoise du TEF) ou le TCF Québec. Nous vous préparons aux formats officiels TEF et TCF.'],
        ['Combien de temps faut-il pour préparer le TEF Canada ?', 'La durée dépend de votre niveau de départ et de votre objectif NCLC. Avec un entraînement régulier et un suivi adapté, la plupart des candidats progressent sur 2 à 8 semaines avant l’examen.'],
    ];
    $tefFacts = [
        ['calendar-days', '2 ans', 'de validité pour votre certificat'],
        ['badge-check', 'IRCC', 'reconnu depuis 2002'],
        ['map-pin', '500+ centres', 'dans plus de 110 pays'],
        ['list-checks', '4 épreuves', 'obligatoires pour l’immigration'],
    ];
    $tefExams = [
        ['icon' => 'headphones', 'badge' => 'CO', 'title' => 'Compréhension orale', 'meta' => ['40 questions', '40 min'], 'description' => 'Écoutez des documents audio et répondez à un questionnaire à choix multiples pour mesurer votre compréhension du français parlé.'],
        ['icon' => 'book-open', 'badge' => 'CE', 'title' => 'Compréhension écrite', 'meta' => ['40 questions', '60 min'], 'description' => 'Lisez des documents écrits variés et répondez à 40 questions à choix multiples pour évaluer votre compréhension de l’écrit.'],
        ['icon' => 'pen-line', 'badge' => 'EE', 'title' => 'Expression écrite', 'meta' => ['2 sections', '60 min'], 'description' => 'Section A (25 min) : écrire la suite d’un article, 80 mots minimum. Section B (35 min) : exprimer et justifier son point de vue, 200 mots minimum.'],
        ['icon' => 'mic', 'badge' => 'EO', 'title' => 'Expression orale', 'meta' => ['2 sections', '15 min'], 'description' => 'Section A (5 min) : obtenir des informations. Section B (10 min) : présenter un argumentaire pour convaincre un interlocuteur.'],
    ];
    $tefNotes = [
        ['calendar-check', 'Le même jour, au même centre', 'Toutes les épreuves doivent être passées le même jour pour que votre certificat TEF Canada soit reconnu par les autorités canadiennes.'],
        ['target', 'Des objectifs NCLC selon votre projet', 'NCLC 7 en compréhension et expression pour Entrée Express, NCLC 5 pour la Mobilité Francophone et NCLC 4 à l’oral pour la citoyenneté.'],
        ['clock', 'Résultats et validité', 'Les résultats sont envoyés sous environ deux semaines et le certificat TEF Canada est valable deux ans à partir de sa date de délivrance.'],
    ];
    $tefComparison = [
        ['Organisme', 'France Éducation international', 'CCI Paris Île-de-France'],
        ['Épreuves obligatoires', '4 épreuves (CO, CE, EE, EO)', '4 épreuves (CO, CE, EE, EO)'],
        ['Compréhension orale', '39 questions · 35 min', '40 questions · 40 min'],
        ['Compréhension écrite', '39 questions · 60 min', '40 questions · 60 min'],
        ['Expression écrite', '3 tâches · 60 min', '2 sections · 60 min (80 puis 200 mots)'],
        ['Expression orale', '3 tâches · 12 min', '2 sections · 15 min'],
        ['Validité du certificat', '2 ans', '2 ans'],
    ];
    $tefSteps = [
        ['target', 'Préparation ciblée', 'Comprenez la structure du TEF (compréhension orale, compréhension écrite, expression écrite et orale) et identifiez vos points faibles grâce à des modules courts.'],
        ['activity', 'Simulations identiques', 'Entraînez-vous avec des examens blancs chronométrés conçus pour reproduire le format officiel, le timing et le niveau de difficulté réel.'],
        ['map-pin', 'Réservez votre centre agréé', 'Choisissez un centre d’examen officiel et vérifiez les dates disponibles au moins 4 à 6 semaines à l’avance pour passer les quatre épreuves le même jour.'],
    ];
@endphp

@section('content')

{{-- ================= HERO ================= --}}
<section class="h-hero" aria-labelledby="home-title">
    <div class="h-hero-slides" aria-hidden="true">
        <img class="h-hero-photo h-slide-1" src="{{ asset('media/study-group.jpg') }}" alt="" width="1800" height="1200" fetchpriority="high">
        <img class="h-hero-photo h-slide-2" src="{{ asset('media/formation-tcf-2026.jpg') }}" alt="" width="1200" height="896" loading="lazy">
    </div>
    <span class="h-aurora h-aurora-a" aria-hidden="true"></span>
    <span class="h-aurora h-aurora-b" aria-hidden="true"></span>
    <span class="h-aurora h-aurora-c" aria-hidden="true"></span>
    <div class="container h-hero-inner">
        <div class="h-hero-copy">
            <span class="h-pill"><span class="icon icon-badge-check" aria-hidden="true"></span>Préparation au TCF &amp; TEF Canada</span>
            <h1 id="home-title">Réussir son <em>TCF Canada</em>, épreuve par épreuve</h1>
            <p class="h-hero-lead">Plateforme spécialisée dans la préparation au TCF Canada et au TEF Canada. Entraînez-vous sur ordinateur, tablette ou téléphone avec des tests adaptés et des sujets mis à jour.</p>
            <div class="h-hero-actions">
                <a class="btn btn-primary btn-lg" href="{{ route('page', 'expression-ecrite') }}">Sujets d’expression écrite <span class="icon icon-pen-line" aria-hidden="true"></span></a>
                <a class="btn btn-glass btn-lg" href="{{ route('page', 'expression-orale') }}">Sujets d’expression orale <span class="icon icon-mic" aria-hidden="true"></span></a>
            </div>
            <ul class="h-hero-checks">
                <li><span class="icon icon-circle-check" aria-hidden="true"></span>Sujets mis à jour chaque mois</li>
                <li><span class="icon icon-circle-check" aria-hidden="true"></span>Format officiel</li>
                <li><span class="icon icon-circle-check" aria-hidden="true"></span>Note NCLC par épreuve</li>
                <li><span class="icon icon-circle-check" aria-hidden="true"></span>TCF et TEF Canada</li>
            </ul>
        </div>
    </div>
</section>

{{-- ================= STATS ================= --}}
<section class="h-stats-wrap" aria-label="Chiffres clés">
    <div class="container">
        <ul class="h-stats">
            <li><span class="icon icon-file-text" aria-hidden="true"></span><div><strong data-count="1000" data-prefix="+">+1000</strong><span>textes d’entraînement</span></div></li>
            <li><span class="icon icon-clipboard-check" aria-hidden="true"></span><div><strong data-count="44">44</strong><span>tests au format officiel</span></div></li>
            <li><span class="icon icon-layers" aria-hidden="true"></span><div><strong>4</strong><span>épreuves couvertes</span></div></li>
            <li><span class="icon icon-trophy" aria-hidden="true"></span><div><strong>NCLC 9</strong><span>objectif de nos candidats</span></div></li>
        </ul>
    </div>
</section>

{{-- ================= EPREUVES ================= --}}
<section class="h-section" aria-labelledby="epreuves-title">
    <div class="container">
        <div class="h-head" data-reveal>
            <span class="eyebrow">Les épreuves</span>
            <h2 id="epreuves-title">Les 4 épreuves du <em>TCF Canada</em></h2>
            <p>Choisissez une épreuve et entraînez-vous avec des sujets au format de l’examen.</p>
        </div>
        <div class="h-skills">
            @foreach (['ecoute', 'lecture', 'ecriture', 'oral'] as $key)
                @php($skill = $skills[$key])
                <article class="h-skill" data-reveal>
                    <div class="h-skill-top">
                        <span class="h-skill-icon icon icon-{{ $skill['icon'] }}" aria-hidden="true"></span>
                        <span class="h-skill-num">0{{ $loop->iteration }}</span>
                    </div>
                    <h3><a href="{{ route('page', $skill['path']) }}">{{ $skill['title'] }}</a></h3>
                    <ul class="h-skill-meta">
                        <li><span class="icon icon-list-checks" aria-hidden="true"></span>{{ $skillFormat[$key][0] }}</li>
                        <li><span class="icon icon-timer" aria-hidden="true"></span>{{ $skillFormat[$key][1] }}</li>
                    </ul>
                    <p>{{ $skill['description'] }}</p>
                    <div class="h-skill-links">
                        <a href="{{ route('page', $skill['path']) }}">{{ isset($skill['method']) ? 'Sujets récents' : 'S’entraîner' }} <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                        @isset($skill['method'])
                            <a class="is-muted" href="{{ route('page', $skill['method']) }}">Méthodologie</a>
                        @endisset
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

{{-- ================= TEF CANADA ================= --}}
<section id="tef-canada" class="h-section h-tef" aria-labelledby="tef-title">
    <div class="container">
        <div class="h-tef-panel" data-reveal>
            <div class="h-tef-panel-copy">
                <span class="eyebrow">TEF Canada</span>
                <h2 id="tef-title">Réussir aussi le <em>TEF Canada</em>, une autre voie vers le Canada</h2>
                <p>Le <strong>Test d’évaluation de français (TEF)</strong> est délivré par la CCI Paris Île-de-France. Sa version <strong>TEF Canada</strong> est reconnue par Immigration, Réfugiés et Citoyenneté Canada (IRCC) depuis 2002 pour l’immigration, la citoyenneté et les ordres professionnels canadiens.</p>
                <p>Comme le TCF Canada, il évalue vos compétences dans les quatre mêmes domaines. Le choix entre les deux dépend surtout du format qui vous convient et des dates disponibles dans votre centre agréé. Notre préparation couvre les formats officiels TCF et TEF pour vous aider à atteindre votre objectif NCLC.</p>
                <div class="h-actions-row">
                    <a class="btn btn-primary btn-lg" href="{{ route('page', 'page-formation') }}">Voir nos formations <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                    <a class="btn btn-soft btn-lg" href="#tarifs">Voir les tarifs</a>
                </div>
            </div>
            <ul class="h-tef-facts">
                @foreach ($tefFacts as [$icon, $value, $label])
                    <li>
                        <span class="icon icon-{{ $icon }}" aria-hidden="true"></span>
                        <strong>{{ $value }}</strong>
                        <span>{{ $label }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="h-tef-head" data-reveal>
            <h3>Les 4 épreuves obligatoires du <em>TEF Canada</em></h3>
            <p>Pour une demande d’immigration au Canada, les quatre épreuves sont obligatoires et doivent être passées le même jour.</p>
        </div>

        <div class="h-tef-grid">
            @foreach ($tefExams as $exam)
                <article class="h-tef-card" data-reveal>
                    <div class="h-tef-card-top">
                        <span class="h-tef-card-icon icon icon-{{ $exam['icon'] }}" aria-hidden="true"></span>
                        <span class="h-tef-card-badge">{{ $exam['badge'] }}</span>
                    </div>
                    <h4>{{ $exam['title'] }}</h4>
                    <ul class="h-tef-meta">
                        <li><span class="icon icon-list-checks" aria-hidden="true"></span>{{ $exam['meta'][0] }}</li>
                        <li><span class="icon icon-timer" aria-hidden="true"></span>{{ $exam['meta'][1] }}</li>
                    </ul>
                    <p>{{ $exam['description'] }}</p>
                </article>
            @endforeach
        </div>

        <div class="h-tef-info">
            @foreach ($tefNotes as [$icon, $title, $copy])
                <article class="h-tef-note" data-reveal>
                    <span class="icon icon-{{ $icon }}" aria-hidden="true"></span>
                    <div>
                        <h4>{{ $title }}</h4>
                        <p>{{ $copy }}</p>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="h-tef-compare" data-reveal>
            <div class="h-tef-compare-head">
                <span class="eyebrow">TCF Canada ou TEF Canada ?</span>
                <h3>Deux tests reconnus, <em>un même objectif</em></h3>
            </div>
            <div class="h-tef-table-wrap">
                <table class="h-tef-table">
                    <thead>
                        <tr>
                            <th scope="col">Critère</th>
                            <th scope="col">TCF Canada</th>
                            <th scope="col">TEF Canada</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tefComparison as [$criterion, $tcf, $tef])
                            <tr>
                                <th scope="row">{{ $criterion }}</th>
                                <td>{{ $tcf }}</td>
                                <td>{{ $tef }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="h-tef-table-note"><span class="icon icon-info" aria-hidden="true"></span>Pour l’immigration au Québec, le TEFAQ (version québécoise du TEF) et le TCF Québec sont utilisés. Nos formations vous préparent aux formats officiels TCF et TEF.</p>
        </div>

        <div class="h-tef-steps">
            <div class="h-tef-head" data-reveal>
                <span class="eyebrow">Préparer le TEF Canada</span>
                <h3>Trois leviers pour <em>réussir le TEF Canada</em></h3>
                <p>Une méthode structurée pour progresser rapidement et aborder l’examen avec confiance.</p>
            </div>
            <div class="h-tef-steps-grid">
                @foreach ($tefSteps as [$icon, $title, $copy])
                    <article class="h-tef-step" data-reveal>
                        <span class="icon icon-{{ $icon }}" aria-hidden="true"></span>
                        <h4>{{ $title }}</h4>
                        <p>{{ $copy }}</p>
                    </article>
                @endforeach
            </div>
            <div class="centered h-tef-links" data-reveal>
                <a class="text-link" href="{{ route('page', 'centres-dexamen') }}">Trouver un centre d’examen agréé <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                <a class="text-link" href="{{ route('page', 'faq') }}">Consulter la FAQ <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
            </div>
        </div>
    </div>
</section>

{{-- ================= HOW IT WORKS ================= --}}
<section class="h-section h-section-tint" aria-labelledby="steps-title">
    <div class="container">
        <div class="h-head" data-reveal>
            <span class="eyebrow">Comment ça marche</span>
            <h2 id="steps-title">Trois étapes vers votre <em>objectif NCLC</em></h2>
        </div>
        <ol class="h-steps" data-reveal>
            <li data-reveal>
                <span class="h-step-num">1</span>
                <span class="icon icon-user-round-plus" aria-hidden="true"></span>
                <h3>Créez votre compte</h3>
                <p>Inscrivez-vous en quelques secondes et choisissez le forfait adapté à votre date d’examen.</p>
            </li>
            <li data-reveal>
                <span class="h-step-num">2</span>
                <span class="icon icon-monitor-smartphone" aria-hidden="true"></span>
                <h3>Entraînez-vous</h3>
                <p>Passez des tests au format officiel et travaillez les sujets récents d’expression écrite et orale.</p>
            </li>
            <li data-reveal>
                <span class="h-step-num">3</span>
                <span class="icon icon-trending-up" aria-hidden="true"></span>
                <h3>Suivez vos progrès</h3>
                <p>Obtenez votre note selon le NCLC pour chaque épreuve et ciblez vos points faibles.</p>
            </li>
        </ol>
    </div>
</section>

{{-- ================= FORMATION ================= --}}
<section class="h-section" aria-labelledby="formation-title">
    <div class="container h-split">
        <div class="h-media" data-reveal>
            <img data-photo-reveal="left" src="{{ asset('media/formation-tcf-2026.jpg') }}" alt="Formation TCF Canada" width="1200" height="896" loading="lazy">
            <div class="h-media-badge"><span class="icon icon-calendar-check" aria-hidden="true"></span><span><strong>Du lundi au samedi</strong><small>Cours en ligne via Google Meet ou Zoom</small></span></div>
        </div>
        <div class="h-split-copy" data-reveal>
            <span class="eyebrow">Nos formations</span>
            <h2 id="formation-title">Préparation complète au <em>TCF Canada</em></h2>
            <p>Cette formation regroupe les quatre types d’épreuves, avec des cours théoriques, des exercices et une correction approfondie de vos productions. Elle prépare aussi bien au TCF Canada qu’au TEF Canada et au TEFAQ.</p>
            <div class="h-chips">
                @foreach (['lecture', 'ecoute', 'ecriture', 'oral'] as $key)
                    <a href="{{ route('page', $skills[$key]['path']) }}"><span class="icon icon-{{ $skills[$key]['icon'] }}" aria-hidden="true"></span>{{ $skills[$key]['title'] }}</a>
                @endforeach
            </div>
            <div class="h-actions-row">
                <a class="btn btn-primary btn-lg" href="{{ route('page', 'page-formation') }}">Programme de la formation <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                <a class="btn btn-soft btn-lg" href="#tarifs">Voir les tarifs</a>
            </div>
        </div>
    </div>
</section>

{{-- ================= WHY US ================= --}}
<section class="h-section h-why" aria-labelledby="why-title">
    <div class="container">
        <div class="h-why-grid">
            <div class="h-why-copy" data-reveal>
                <span class="eyebrow eyebrow-dark">Pourquoi nous</span>
                <h2 id="why-title">Votre <em>cheminement vers le Canada</em> commence ici</h2>
                <div class="h-why-points">
                    <div>
                        <span class="icon icon-users" aria-hidden="true"></span>
                        <div>
                            <h3>Multipliez vos chances de réussite</h3>
                            <p>Un suivi personnalisé pour chaque candidat, avec un contrôle de vos progrès dans tous les modules.</p>
                        </div>
                    </div>
                    <div>
                        <span class="icon icon-cloud-upload" aria-hidden="true"></span>
                        <div>
                            <h3>Une plateforme dédiée à la formation à distance</h3>
                            <p>Suivez nos cours via Google Meet ou Zoom, où que vous soyez.</p>
                        </div>
                    </div>
                </div>
                <figure class="h-why-photo">
                    <img data-photo-reveal="right" src="{{ asset('media/formatrice-tcf-green.jpg') }}" alt="Formatrice Réussir TCF-TEF Canada" width="1024" height="652" loading="lazy">
                </figure>
            </div>
            <div class="h-benefits">
                @foreach ([
                    ['wallet', 'Abordabilité', 'Nous vous formons à des prix réduits, avec des forfaits adaptés à chaque budget.'],
                    ['badge-check', 'Évaluation NCLC', 'Testez votre niveau et obtenez votre note selon le NCLC pour chaque épreuve.'],
                    ['graduation-cap', 'Excellence', 'Une note et des recommandations après chaque formation.'],
                    ['award', 'Meilleurs résultats', 'Nos candidats visent les niveaux les plus élevés, jusqu’au C2.'],
                ] as [$icon, $label, $copy])
                    <article class="h-benefit" data-reveal>
                        <span class="icon icon-{{ $icon }}" aria-hidden="true"></span>
                        <h3>{{ $label }}</h3>
                        <p>{{ $copy }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ================= PRICING ================= --}}
<section id="tarifs" class="h-section h-pricing" aria-labelledby="tarifs-title">
    <div class="container">
        <div class="h-head" data-reveal>
            <span class="eyebrow">Tarifs</span>
            <h2 id="tarifs-title">Choisissez votre <em>forfait</em></h2>
            <p>Faites votre choix, enregistrez-vous et commencez aujourd’hui.</p>
        </div>

        <div class="h-tabs" data-tabs>
            <div class="h-tablist" role="tablist" aria-label="Types de forfaits">
                @foreach (array_keys($planGroups) as $groupId)
                    <button type="button" role="tab" id="tab-{{ $groupId }}" aria-controls="{{ $groupId }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                        <span class="icon icon-{{ $groupLabels[$groupId][2] }}" aria-hidden="true"></span>
                        <span><strong>{{ $groupLabels[$groupId][0] }}</strong><small>{{ $groupLabels[$groupId][1] }}</small></span>
                    </button>
                @endforeach
            </div>

            @foreach ($planGroups as $groupId => $group)
                <div class="h-tabpanel" id="{{ $groupId }}" data-anchor="{{ $groupId }}" role="tabpanel" aria-labelledby="tab-{{ $groupId }}">
                    <h3 class="h-tabpanel-title">{{ $groupLabels[$groupId][0] }}</h3>
                    <p class="h-tabpanel-lead">{{ $group['description'] }}</p>
                    @if ($groupId === 'formations')
                        @include('partials.formation-plans', ['plans' => $group['plans']])
                    @else
                        <div class="h-plans h-plans-{{ count($group['plans']) }}">
                            @foreach ($group['plans'] as $plan)
                                @php([$dollars, $cents] = explode(',', $plan['price']))
                                @php($featured = $plan['popular'] ?? false)
                                <article class="h-plan @if($featured) is-featured @endif">
                                    @if ($featured)<span class="h-plan-flag">Le plus populaire</span>@endif
                                    <h4>{{ $plan['name'] }}</h4>
                                    <p class="h-plan-duration">{{ isset($plan['sessions']) ? $plan['sessions'].' séances · '.$plan['access_duration'] : 'Accès : '.$plan['access_duration'] }}</p>
                                    <div class="h-plan-price" aria-label="{{ $plan['price'] }} dollars">
                                        <span aria-hidden="true">$</span><strong aria-hidden="true">{{ $dollars }}</strong><span aria-hidden="true">,{{ $cents }}</span>
                                    </div>
                                    <ul class="h-plan-list">
                                        @isset($plan['sessions'])
                                            <li><strong>{{ $plan['sessions'] }} séances</strong> d’expression orale et écrite</li>
                                            <li>Durée : {{ $plan['access_duration'] }} · du lundi au samedi</li>
                                            <li>Sujets d’examen niveau avancé (C1/C2)</li>
                                            <li>Cours, exercices et correction approfondie</li>
                                        @endisset
                                        @if ($plan['practice'] ?? false)
                                            <li><strong>44 tests</strong> de compréhension écrite (+1000 textes)</li>
                                            <li><strong>44 tests</strong> de compréhension orale</li>
                                            <li>Corrections EO : tâches 2 et 3 des actualités</li>
                                        @endif
                                        @if ($plan['simulator'] ?? false)
                                            <li><strong>{{ $plan['duration'] }}</strong> au choix : écrit ou oral</li>
                                            <li>Format officiel et sujets récents</li>
                                            <li>Corrections : cohérence, structure, fluidité</li>
                                            <li>Deux passages inclus par test</li>
                                        @endif
                                    </ul>
                                    <a class="btn {{ $featured ? 'btn-primary' : 'btn-soft' }} h-plan-cta" href="{{ route('forfait', $plan['slug']) }}" aria-label="S’abonner au forfait {{ $plan['name'] }}">S’abonner</a>
                                </article>
                            @endforeach
                        </div>
                    @endif
                    @if ($groupId === 'entrainement')
                        <div class="centered h-after-plans"><a class="text-link" href="{{ route('simulator') }}">Accéder à mon espace Simulateur TCF Canada <span class="icon icon-arrow-right" aria-hidden="true"></span></a></div>
                    @endif
                </div>
            @endforeach
        </div>
        <p class="h-secure"><span class="icon icon-shield-check" aria-hidden="true"></span>Paiement sécurisé · Vos tests disponibles dans votre espace</p>
    </div>
</section>

{{-- ================= REVIEWS ================= --}}
<section class="h-section h-section-tint" aria-labelledby="reviews-title">
    <div class="container">
        <div class="h-head" data-reveal>
            <span class="eyebrow">Témoignages</span>
            <h2 id="reviews-title">Avis de nos <em>candidats</em></h2>
        </div>
        <div class="h-reviews">
            @foreach ($reviews as [$name, $score, $review])
                <article class="h-review" data-reveal>
                    <div class="h-review-top">
                        <span class="h-stars" aria-label="5 étoiles sur 5">★★★★★</span>
                        @if ($score)<span class="h-review-score">{{ $score }}</span>@endif
                    </div>
                    <p>{{ $review }}</p>
                    <footer>
                        <span class="h-avatar" aria-hidden="true">{{ mb_substr($name, 0, 1) }}{{ mb_substr(\Illuminate\Support\Str::afterLast($name, ' '), 0, 1) }}</span>
                        <strong>{{ $name }}</strong>
                    </footer>
                </article>
            @endforeach
        </div>
        <div class="centered h-after-plans"><a class="btn btn-soft" href="{{ route('page', 'contactez-nous') }}">Laissez-nous votre avis</a></div>
    </div>
</section>

{{-- ================= FAQ ================= --}}
<section class="h-section" aria-labelledby="faq-title">
    <div class="container h-faq">
        <div class="h-faq-intro" data-reveal>
            <span class="eyebrow">Questions fréquentes</span>
            <h2 id="faq-title">Tout savoir avant de <em>commencer</em></h2>
            <p>Vous ne trouvez pas votre réponse ? Notre équipe vous répond par WhatsApp, téléphone ou e-mail.</p>
            <div class="h-actions-row">
                <a class="btn btn-soft" href="{{ route('page', 'faq') }}">Toutes les questions</a>
                <a class="btn btn-ghost" href="{{ route('page', 'contactez-nous') }}">Nous contacter <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
            </div>
        </div>
        <div class="h-faq-list">
            @foreach ($faqs as [$q, $a])
                <details class="h-faq-item" @if($loop->first) open @endif>
                    <summary>{{ $q }}<span class="icon icon-chevron-down" aria-hidden="true"></span></summary>
                    <p>{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>

{{-- ================= CTA + CONTACT ================= --}}
<section class="h-cta" aria-labelledby="cta-title">
    <img class="h-cta-photo" src="{{ asset('media/study-group.jpg') }}" alt="" width="1800" height="1200" loading="lazy">
    <div class="container">
        <div class="h-cta-box" data-reveal>
            <div>
                <h2 id="cta-title">Prêt à décrocher votre <em>NCLC</em> ?</h2>
                <p>N’hésitez pas à nous contacter où que vous soyez, nous vous répondrons.</p>
            </div>
            <div class="h-actions-row">
                <a class="btn btn-primary btn-lg" href="#tarifs">Commencer maintenant</a>
                <a class="btn btn-glass btn-lg" href="https://wa.me/{{ preg_replace('/\D/', '', config('tcf.phone')) }}" target="_blank" rel="noopener"><span class="icon icon-message-circle" aria-hidden="true"></span>WhatsApp</a>
            </div>
        </div>
        <div class="h-contact">
            <article>
                <span class="icon icon-clock" aria-hidden="true"></span>
                <div>
                    <h3>Disponibilité</h3>
                    <p>Satisfaction · Intégrité · Confidentialité des apprenants</p>
                </div>
            </article>
            <article>
                <span class="icon icon-phone-call" aria-hidden="true"></span>
                <div>
                    <h3>Appel ou WhatsApp</h3>
                    <a href="{{ route('page', 'contactez-nous') }}#coordonnees">{{ config('tcf.phone') }}</a>
                </div>
            </article>
            <article>
                <span class="icon icon-mail" aria-hidden="true"></span>
                <div>
                    <h3>E-mail</h3>
                    <a href="mailto:{{ config('tcf.email') }}">{{ config('tcf.email') }}</a>
                </div>
            </article>
        </div>
    </div>
</section>
@endsection
