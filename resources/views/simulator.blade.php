@extends('layouts.site')

@section('content')
    @include('partials.banner', ['intro' => 'Essayez un exercice d’expression dans cet aperçu local.'])
    <section class="section">
        <div class="container article-body">
            <h2>Exercice d’expression écrite</h2>
            <p>Vous cherchez un partenaire pour pratiquer votre français. Rédigez un message dans lequel vous vous présentez, précisez vos disponibilités et proposez un lieu de rendez-vous.</p>
            <div class="contact-form">
                <label class="full-width">Votre réponse <textarea rows="7" maxlength="4000" data-simulator-answer></textarea></label>
                <p class="full-width">Nombre de mots : <output data-simulator-count>0</output></p>
            </div>
            <p>Cette démonstration compte les mots dans votre navigateur. La correction et les comptes utilisateurs restent à connecter.</p>
            <div class="button-row section-action">
                <a class="button" href="{{ route('page', 'expression-ecrite') }}">Sujets d’expression écrite</a>
                <a class="button button-outline" href="{{ route('page', 'expression-orale') }}">Sujets d’expression orale</a>
            </div>
        </div>
    </section>
@endsection
