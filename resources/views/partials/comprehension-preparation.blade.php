@php
    $data = config('comprehension.'.$mode);
    $listening = $mode === 'ecoute';
    $skillName = $listening ? 'Compréhension orale' : 'Compréhension écrite';
    $minutes = $listening ? 35 : 60;
    $instructionTitles = $listening
        ? ['Lisez les consignes', 'Attendez le signal', 'Une seule écoute', 'Gérez votre temps', 'Une seule bonne réponse', 'Une difficulté progressive']
        : ['Lisez bien chaque question', 'Gérez votre temps', 'Corrigez proprement', 'Ne restez pas bloqué', 'Une seule bonne réponse', 'Une difficulté progressive'];
    $exampleAnswers = $listening
        ? ['Il veut changer de service.', 'Il n’a pas reçu sa commande.', 'Il demande un remboursement.', 'Il souhaite parler au directeur.']
        : ['La décoration de ses salles.', 'La lecture d’un roman jeunesse.', 'Une activité à faire en famille.', 'Une rencontre avec un auteur.'];
@endphp
<section class="figma-public-intro">
    <div class="container prep-hero">
        <div>
            @include('partials.figma-page-trail', ['label' => $skillName])
            <h1>Se préparer à la {{ mb_strtolower($skillName) }} du TCF Canada</h1>
            <p>Plus de 1000 questions pour vous entraîner avant l’examen, sur ordinateur, tablette ou téléphone.</p>
            <div class="design-actions">
                <a class="design-button" href="#one12">S’entraîner gratuitement</a>
                <a class="design-button is-outline" href="#pispis">Voir les tests complets</a>
            </div>
            <dl class="prep-metrics">
                <div><dt>questions gratuites</dt><dd>{{ \App\Support\FreeTrial::QUESTION_LIMIT }}</dd></div>
                <div><dt>minutes</dt><dd>{{ $minutes }}</dd></div>
                <div><dt>{{ $listening ? 'seule écoute à l’examen' : 'choix par question' }}</dt><dd>{{ $listening ? 1 : 4 }}</dd></div>
            </dl>
        </div>
        <aside class="prep-example" aria-labelledby="prep-example-title">
            <h2 id="prep-example-title">Exemple de question</h2>
            @if ($listening)
                <div class="test-player">
                    <button type="button" class="test-play" data-prep-example="Bonjour, je vous appelle au sujet de ma commande. Elle devait arriver hier, mais je n’ai encore rien reçu. Pourriez-vous vérifier où en est la livraison ?" aria-pressed="false">
                        <span class="test-play-icon" aria-hidden="true"></span>
                        <span><strong data-preview-label>Écouter l’extrait</strong><small>Vous pouvez le mettre en pause et le réécouter.</small></span>
                    </button>
                    @include('tests.waveform')
                </div>
                <p class="prep-example-prompt">Pourquoi cet homme appelle-t-il ?</p>
            @else
                @include('tests.reading-passage', ['passage' => "La bibliothèque de Chatou vous invite à passer un moment parent-enfant mercredi prochain.\n\nVenez avec votre enfant écrire une histoire avec des dessins. À la fin de la journée, nous imprimerons ces histoires et vous pourrez repartir avec un petit livre !"])
                <p class="prep-example-prompt">Qu’est-ce que la bibliothèque organise ?</p>
            @endif
            <ol class="prep-example-answers" aria-label="Exemple de réponses">
                @foreach ($exampleAnswers as $answer)
                    <li @class(['is-example-answer' => $loop->index === ($listening ? 1 : 2)])><span aria-hidden="true">{{ chr(65 + $loop->index) }}</span>{{ $answer }}</li>
                @endforeach
            </ol>
        </aside>
    </div>
</section>
<section class="design-section design-tinted" id="one12" aria-labelledby="prep-series-title">
    <div class="container">
        <h2 id="prep-series-title">S’entraîner au TCF</h2>
        <p class="design-lead">{{ $data['series_intro'] }}</p>
        <div class="prep-series">
            @foreach ($data['series'] as $series)
                <article>
                    <header><h3>Série d’entraînement n° {{ $loop->iteration }}</h3><small>Gratuit</small></header>
                    <p>{{ \App\Support\FreeTrial::QUESTION_LIMIT }} questions · {{ $minutes }} min</p>
                    <a class="design-link" href="{{ route($data['series_route'], ['series' => $series['route']]) }}" aria-label="Commencer la série d’entraînement n° {{ $loop->iteration }}">Commencer <span class="icon icon-arrow-right" aria-hidden="true"></span></a>
                </article>
            @endforeach
        </div>
    </div>
</section>
<section class="design-section" id="pispis">
    <div class="container prep-benefits">
        <div>
            <h2>Des tests dans les conditions de l’examen</h2>
            <p class="design-lead">Abonnez-vous et passez des tests complets, avec la même durée et le même nombre de questions que le jour de la session officielle.</p>
            <a class="design-button" href="#forfaits-comparaison">Je suis prêt</a>
        </div>
        <ul>
            <li><h3>Suivez vos résultats</h3><p>Vos scores sont enregistrés et vous voyez votre progression d’un test à l’autre.</p></li>
            <li><h3>Recommencez quand vous voulez</h3><p>Refaites chaque test autant de fois que nécessaire.</p></li>
            <li><h3>Gardez le rythme</h3><p>Le temps restant est affiché pendant toute l’épreuve.</p></li>
        </ul>
    </div>
</section>
<section class="design-section design-tinted" id="cons">
    <div class="container">
        <h2>Consignes générales</h2>
        <p class="design-lead">Ce qu’il faut savoir avant le jour de l’examen.</p>
        <ol class="figma-step-grid">
            @foreach ($data['instructions'] as $instruction)
                <li><span aria-hidden="true">{{ $loop->iteration }}</span><h3>{{ $instructionTitles[$loop->index] }}</h3><p>{{ $instruction }}</p></li>
            @endforeach
        </ol>
    </div>
</section>
@include('partials.figma-plan-tabs', ['defaultGroup' => 'entrainement'])
@include('partials.figma-public-cta')
