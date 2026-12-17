@extends('layouts.site')

@php($legal = config('content.legal.'.$slug))

@section('content')
    @include('partials.banner')
    <section class="section">
        <div class="container article-body">
            @if ($legal)
                <p class="updated">Dernière mise à jour : {{ $legal['updated'] }}</p>
                <p class="lead">{{ $legal['intro'] }}</p>
                @include('partials.content-sections', ['sections' => $legal['sections']])
                <div class="button-row section-action">
                    <a class="button button-outline" href="{{ route('page', 'contactez-nous') }}">Poser une question</a>
                </div>
            @elseif ($slug === 'centres-dexamen')
                <h2>Trouver un centre d’examen</h2>
                <p>Vérifiez que le centre organise bien le TCF Canada et renseignez-vous sur les dates, les horaires et les modalités d’inscription avant de réserver.</p>
                <h2>Préparer votre inscription</h2>
                <p>Demandez au centre quels documents présenter, comment régler les frais et quand les résultats seront disponibles. Les dates peuvent varier selon le pays et la période.</p>
                <div class="button-row section-action">
                    <a class="button" href="{{ route('page', 'consultation-tcf-canada') }}">Demander de l’aide</a>
                    <a class="button button-outline" href="{{ route('page', 'page-formation') }}">Préparer le TCF Canada</a>
                </div>
            @elseif ($slug === 'a-propos-packs-nabil')
                <img class="editorial-image article-image" src="{{ asset('media/nabil-mroussi-green.jpg') }}" alt="Nabil Mroussi, formateur" width="1024" height="652">
                <h2>Les Packs Nabil</h2>
                <p>Réussir TCF Canada propose des tests de compréhension, des sujets d’expression et des formations à distance. Les forfaits se distinguent par la durée d’accès, le nombre de séances et les ressources incluses.</p>
                <div class="button-row section-action">
                    <a class="button" href="{{ route('page', 'page-formation') }}#formations">Découvrir les forfaits</a>
                    <a class="button button-outline" href="{{ route('page', 'faq') }}">Consulter la FAQ</a>
                </div>
            @else
                <p>Ce contenu est en cours de mise à jour. Contactez notre équipe pour obtenir l’information souhaitée.</p>
                <a class="button button-outline" href="{{ route('page', 'contactez-nous') }}">Contacter l’équipe</a>
            @endif
        </div>
    </section>
@endsection
