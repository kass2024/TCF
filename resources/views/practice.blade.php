@extends('layouts.site')

@section('content')
    @include('partials.banner', ['intro' => 'Retrouvez les méthodes de préparation et les sujets classés par épreuve.'])
    <section class="section">
        <div class="container">
            @include('partials.skills')
            <div class="article-body section-action">
                <h2>Exercice de compréhension écrite</h2>
                <p>« La médiathèque ferme exceptionnellement à 16 h vendredi. Les livres pourront être rendus dans la boîte extérieure après la fermeture. »</p>
                <p>Comment rendre un livre vendredi à 17 h ?</p>
                <details class="faq-item section-action">
                    <summary>Afficher la réponse <span class="icon icon-chevron-down" aria-hidden="true"></span></summary>
                    <p>Déposez le livre dans la boîte extérieure. La médiathèque sera déjà fermée.</p>
                </details>
                <p>La banque de tests complète reste à importer dans l’aperçu local.</p>
            </div>
        </div>
    </section>
@endsection
