@extends('layouts.site')

@php($questions = [
    [
        'document' => "La médiathèque ferme exceptionnellement à 16 h vendredi. Les livres pourront être rendus dans la boîte extérieure après la fermeture.",
        'question' => "Comment rendre un livre vendredi à 17 h ?",
        'options' => ['a' => "Auprès d’un bibliothécaire", 'b' => "Le lendemain matin uniquement", 'c' => "Dans la boîte extérieure", 'd' => "Il est impossible de rendre un livre ce jour-là"],
        'answer' => 'c',
        'explanation' => "La médiathèque est déjà fermée à 17 h : la boîte extérieure permet de rendre les livres après la fermeture.",
    ],
    [
        'document' => "Objet : report de la réunion. La réunion prévue mardi à 14 h est reportée à jeudi 10 h, dans la même salle.",
        'question' => "Quand la réunion a-t-elle finalement lieu ?",
        'options' => ['a' => "Jeudi à 10 h", 'b' => "Mardi à 14 h", 'c' => "Jeudi à 14 h", 'd' => "Mardi à 10 h"],
        'answer' => 'a',
        'explanation' => "Le message indique clairement le nouveau créneau : jeudi à 10 h, dans la même salle.",
    ],
    [
        'document' => "En raison de travaux, l’accès au parking se fera par la rue des Lilas jusqu’au 30 juin. Le stationnement reste gratuit pour les clients.",
        'question' => "Par où faut-il entrer dans le parking ?",
        'options' => ['a' => "Par l’entrée principale", 'b' => "Par la rue du Moulin", 'c' => "Le parking est fermé", 'd' => "Par la rue des Lilas"],
        'answer' => 'd',
        'explanation' => "L’accès est dévié par la rue des Lilas pendant toute la durée des travaux.",
    ],
    [
        'document' => "Chers clients, notre magasin est ouvert de 9 h à 19 h du lundi au samedi. Le dimanche, nous fermons exceptionnellement à 13 h.",
        'question' => "À quelle heure le magasin ferme-t-il le dimanche ?",
        'options' => ['a' => "À 9 h", 'b' => "À 13 h", 'c' => "À 19 h", 'd' => "Il est fermé toute la journée"],
        'answer' => 'b',
        'explanation' => "L’horaire habituel va jusqu’à 19 h, mais le dimanche la fermeture est exceptionnellement à 13 h.",
    ],
    [
        'document' => "Le cours de français du soir est annulé ce mercredi. Il est reporté au vendredi à 18 h 30. Les inscrits recevront le lien de connexion par e-mail.",
        'question' => "Comment les inscrits obtiennent-ils le lien de connexion ?",
        'options' => ['a' => "Par courrier postal", 'b' => "Au secrétariat", 'c' => "Par e-mail", 'd' => "Sur le site de l’école"],
        'answer' => 'c',
        'explanation' => "Le message précise que le lien sera envoyé par e-mail aux personnes inscrites.",
    ],
]);

@section('content')
    @include('partials.banner', ['intro' => 'Retrouvez les méthodes de préparation et les sujets classés par épreuve.'])
    <section class="section">
        <div class="container">
            @include('partials.skills')
            <div class="article-body section-action">
                <h2>Test de compréhension écrite</h2>
                <p>Répondez aux cinq questions ci-dessous. Chaque question propose quatre choix et une seule réponse est correcte. Le corrigé s’affiche après la vérification.</p>
                <ul class="quiz-instructions">
                    <li>Lisez le document, puis la question.</li>
                    <li>Choisissez la réponse qui correspond au texte.</li>
                    <li>Vérifiez vos réponses pour afficher le score et les explications.</li>
                </ul>
                <form class="quiz" data-reading-test novalidate>
                    @foreach ($questions as $index => $question)
                        <fieldset class="quiz-question" data-answer="{{ $question['answer'] }}">
                            <legend>Question {{ $index + 1 }}</legend>
                            @include('tests.reading-passage', ['passage' => $question['document']])
                            <p class="quiz-prompt">{{ $question['question'] }}</p>
                            @foreach ($question['options'] as $key => $option)
                                <label class="quiz-option">
                                    <input type="radio" name="q{{ $index + 1 }}" value="{{ $key }}">
                                    <span>{{ $option }}</span>
                                </label>
                            @endforeach
                            <p class="quiz-explanation" hidden>{{ $question['explanation'] }}</p>
                        </fieldset>
                    @endforeach
                    <div class="quiz-actions">
                        <button class="button" type="submit">Vérifier mes réponses</button>
                        <button class="button button-outline" type="reset">Recommencer</button>
                        <p class="quiz-score" data-quiz-score role="status"></p>
                    </div>
                </form>
            </div>
        </div>
    </section>
    @include('partials.plans', ['groupId' => 'entrainement'])
@endsection
