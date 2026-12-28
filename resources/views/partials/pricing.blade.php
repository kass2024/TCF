<section class="design-section figma-pricing-intro">
    <div class="container">
        <h1>Choisissez votre forfait</h1>
        <p class="design-lead">Suivez des cours particuliers avec un professeur, ou entraînez-vous seul avec les tests et le simulateur. Comparez le nombre de cours et la durée d’accès.</p>
        <nav class="figma-price-jumps" aria-label="Types de forfaits">
            @foreach (['formations' => ['Formations', 'Cours avec un professeur'], 'entrainement' => ['Entraînement et simulateur', 'Tests et simulateur d’expression']] as $key => [$label, $description])
                <a href="#{{ $key }}"><strong>{{ $label }}</strong><span>{{ $description }}</span><span class="icon icon-chevron-down" aria-hidden="true"></span></a>
            @endforeach
        </nav>
    </div>
</section>
@foreach (['formations' => 'Formations avec un professeur', 'entrainement' => 'Entraînement et simulateur'] as $key => $label)
    <section class="design-section {{ $key === 'entrainement' ? 'design-tinted' : '' }}" id="{{ $key }}">
        <div class="container">
            <h2>{{ $label }}</h2>
            <p class="design-lead">{{ $key === 'formations' ? 'Des cours particuliers en ligne avec un professeur pour préparer l’expression orale et écrite du TCF Canada. Les séances ont lieu par visioconférence (Google Meet ou Zoom) pendant la durée d’accès du forfait.' : 'Entraînez-vous en compréhension orale et écrite et préparez vos productions dans votre espace membre.' }}</p>
            @include('partials.formation-plans', ['plans' => $planGroups[$key]['plans'] ?? [], 'isFormation' => $key === 'formations'])
            <p class="design-payment-note">Prix en dollars américains (USD). Paiement unique et non récurrent : aucun renouvellement automatique. L’accès est ouvert dans votre espace membre dès confirmation du paiement, pour la durée indiquée.</p>
        </div>
    </section>
@endforeach
<section class="design-section">
    <div class="container">
        <h2>Paiement et annulation</h2>
        <div class="figma-price-policies">
            @foreach ([
                ['Produits numériques et cours', 'Forfaits d’entraînement en ligne et cours particuliers par visioconférence. Aucun produit physique n’est expédié.'],
                ['Paiement unique', 'Prix en dollars américains (USD), payés une seule fois. Aucun renouvellement automatique.'],
                ['Paiement sécurisé', 'Carte bancaire, portefeuilles électroniques et moyens locaux via Dodo Payments, ou Mobile Money via MoPay selon votre région.'],
                ['Accès', 'Votre accès s’ouvre dans votre espace membre après confirmation du paiement, pour la durée du forfait.'],
                ['Annulation', 'Consultez notre politique de remboursement et d’annulation pour les conditions applicables.'],
                ['Assistance', 'Écrivez-nous à '.config('tcf.email').' ou via le formulaire de contact.'],
            ] as [$label, $description])
                <article><h3>{{ $label }}</h3><p>{{ $description }}</p></article>
            @endforeach
        </div>
    </div>
</section>
<section class="design-section">
    <div class="container design-faq">
        <div><h2>Besoin d’aide pour choisir ?</h2><p>Décrivez votre date d’examen et votre objectif.</p><a class="design-button is-outline" href="{{ route('page', 'contactez-nous') }}">Poser une question</a></div>
        <div>
            @foreach (array_slice($faqs, 0, 5) as [$question, $answer])
                <details @if ($loop->first) open @endif><summary>{{ $question }} <span aria-hidden="true"></span></summary><p>{{ $answer }}</p></details>
            @endforeach
        </div>
    </div>
</section>
<section class="design-end">
    <div class="container"><div><h2>Prêt à décrocher votre NCLC ?</h2><p>Contactez-nous où que vous soyez, nous vous répondrons.</p></div><div class="design-actions"><a class="design-button is-white" href="{{ $startUrl }}">Commencer maintenant</a></div></div>
</section>
