@extends('layouts.site')

@section('content')
    @include('partials.banner', ['intro' => 'Vérifiez le détail de votre forfait avant de finaliser votre inscription.'])
    <section class="section">
        <div class="container article-body">
            <div class="info-card">
                <h2>Récapitulatif du forfait</h2>
                <dl>
                    <dt>Forfait</dt><dd>{{ $plan['name'] }}</dd>
                    <dt>Prix</dt><dd>{{ $plan['price'] }} $</dd>
                    <dt>Accès</dt><dd>{{ $plan['duration'] }}</dd>
                    @isset($plan['sessions'])
                        <dt>Séances</dt><dd>{{ $plan['sessions'] }}</dd>
                    @endisset
                </dl>
            </div>

            <h2>Ce forfait comprend</h2>
            <ul>
                @isset($plan['sessions'])
                    <li>{{ $plan['sessions'] }} séances d’expression orale et d’expression écrite.</li>
                    <li>Durée de la formation : {{ $plan['duration'] }} (extensive), du lundi au samedi.</li>
                    <li>Entraînement sur des sujets adaptés au TCF Canada, niveau C1/C2.</li>
                    <li>Cours théoriques, exercices et correction approfondie des rédactions.</li>
                @endisset
                @if ($plan['practice'] ?? false)
                    <li>Compréhension écrite : 44 tests d’entraînement et plus de 1000 textes.</li>
                    <li>Compréhension orale : 44 tests d’entraînement et plus de 1000 extraits sonores.</li>
                    <li>Corrections des tâches 2 et 3 d’expression orale des actualités.</li>
                @endif
                @if ($plan['simulator'] ?? false)
                    <li>{{ $plan['duration'] }} au choix : expression écrite ou expression orale.</li>
                    <li>Simulations basées sur le format officiel et des sujets récents.</li>
                    <li>Corrections détaillées : cohérence, structure et fluidité.</li>
                    <li>Deux passages inclus par test.</li>
                @endif
                @unless (isset($plan['sessions']))
                    <li>Accès : {{ $plan['duration'] }}.</li>
                @endunless
            </ul>

            <h2>Finaliser votre inscription</h2>
            <p>Un conseiller confirme votre forfait, vérifie votre niveau et vous transmet le lien de paiement sécurisé ainsi que vos accès.</p>
            <div class="button-row section-action">
                <a class="button" href="{{ route('page', 'contactez-nous', ['forfait' => $plan['name']]) }}">Réserver ce forfait</a>
                <a class="button button-outline" href="https://wa.me/+212647908046" target="_blank" rel="noopener">Écrire sur WhatsApp</a>
            </div>
            <p class="section-action">Paiement sécurisé. Les conditions d’annulation sont précisées dans la <a class="text-link" href="{{ route('page', 'politique-de-retour') }}">politique de retour</a>.</p>
        </div>
    </section>
@endsection
