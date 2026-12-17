@extends('layouts.site')

@section('content')
    @include('partials.banner', ['intro' => 'Essayez un exercice d’expression et préparez votre réponse dans les conditions de l’examen.'])
    <section class="section">
        <div class="container article-body">
            <h2>Exercice d’expression écrite</h2>
            <p>Vous cherchez un partenaire pour pratiquer votre français. Rédigez un message dans lequel vous vous présentez, précisez vos disponibilités et proposez un lieu de rendez-vous.</p>
            <p class="task-limit">Objectif : 60 à 120 mots</p>
            <div class="contact-form">
                <label class="full-width">Votre réponse <textarea rows="9" maxlength="4000" data-simulator-answer></textarea></label>
                <p class="full-width">Nombre de mots : <output data-simulator-count>0</output></p>
            </div>
            <h2>Critères de correction</h2>
            <div class="guide-grid">
                <article class="guide-card">
                    <span class="skill-icon"><span class="icon icon-check" aria-hidden="true"></span></span>
                    <h3>Cohérence</h3>
                    <p>Le message répond à la consigne et toutes les informations demandées sont présentes.</p>
                </article>
                <article class="guide-card">
                    <span class="skill-icon"><span class="icon icon-pen-line" aria-hidden="true"></span></span>
                    <h3>Structure</h3>
                    <p>Salutation, objectif, détails et formule de clôture s’enchaînent logiquement.</p>
                </article>
                <article class="guide-card">
                    <span class="skill-icon"><span class="icon icon-book-open" aria-hidden="true"></span></span>
                    <h3>Langue</h3>
                    <p>Vocabulaire adapté, phrases correctes et registre approprié au destinataire.</p>
                </article>
            </div>
            <p class="section-action">Le compteur de mots fonctionne directement dans votre navigateur. Pour une correction détaillée de votre texte, choisissez un forfait simulateur ou contactez un formateur.</p>
            <div class="button-row section-action">
                <a class="button" href="{{ route('page', 'expression-ecrite') }}">Sujets d’expression écrite</a>
                <a class="button button-outline" href="{{ route('page', 'expression-orale') }}">Sujets d’expression orale</a>
            </div>
        </div>
    </section>
    @include('partials.plans', ['groupId' => 'simulateur', 'group' => config('tcf.groups.simulateur')])
@endsection
