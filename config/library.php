<?php

$archiveMonths = ['12', '11', '10', '09', '08', '07', '06', '05', '04', '03', '02', '01'];

return [
    'months' => [
        '01' => 'Janvier', '02' => 'Février', '03' => 'Mars', '04' => 'Avril',
        '05' => 'Mai', '06' => 'Juin', '07' => 'Juillet', '08' => 'Août',
        '09' => 'Septembre', '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre',
    ],
    'archive_ecriture' => [
        2026 => $archiveMonths,
        2025 => $archiveMonths,
        2024 => $archiveMonths,
        2023 => ['12', '11', '10', '09', '08', '07|juil-2023-expression-ecrite', '06', '05', '04', '03', '02', '01'],
        2022 => ['12', '11|november-2022-expression-ecrite', '10', '09|september-2022-expression-ecrite', '08', '07', '06', '05', '04', '03', '02', '01|junvier_2022-tcf-canada'],
    ],
    'archive_oral' => [
        2026 => $archiveMonths,
        2025 => $archiveMonths,
        2024 => $archiveMonths,
        2023 => $archiveMonths,
        2022 => ['12', '11', '10', '09', '08', '07', '06', '05', '04', '03', '02', '01|junvier-2022-expression-orale'],
    ],
    'practice' => [
        'lecture' => [
            'format' => 'Lisez les documents et sélectionnez la réponse qui correspond au texte. Chaque question propose quatre choix.',
            'tips' => [
                ['S’entraîner au TCF', 'Alternez annonces, courriels et articles pour vous habituer aux différents types de textes.'],
                ['Tests adaptés', 'Faites une série chronométrée, puis reprenez les questions qui vous ont posé problème.'],
                ['Consignes générales', 'Repérez la question, lisez le document et vérifiez votre choix avant de passer à l’item suivant.'],
            ],
        ],
        'ecoute' => [
            'format' => 'Écoutez les enregistrements et choisissez une réponse. Chaque enregistrement est diffusé une seule fois.',
            'tips' => [
                ['S’entraîner au TCF', 'Écoutez des dialogues, des annonces et des entretiens pour vous familiariser avec plusieurs situations.'],
                ['Tests adaptés', 'Entraînez-vous avec des extraits de difficulté croissante et reprenez les thèmes les moins maîtrisés.'],
                ['Consignes générales', 'Repérez les personnes qui parlent, le but de l’échange et les détails utiles à la question.'],
            ],
        ],
        'ecriture' => [
            'format' => 'L’épreuve comporte trois tâches. Adaptez le ton à votre destinataire et relisez chaque texte avant de terminer.',
            'tips' => [
                ['Tâche 1 · Rédiger un message', 'Identifiez le destinataire et respectez la situation donnée.'],
                ['Tâche 2 · Raconter une expérience', 'Organisez votre récit, donnez des détails et justifiez votre point de vue.'],
                ['Tâche 3 · Comparer des points de vue', 'Résumez les documents et présentez votre position avec des arguments précis.'],
            ],
        ],
        'oral' => [
            'format' => 'L’épreuve comprend un entretien, une interaction avec l’examinateur et une prise de position.',
            'tips' => [
                ['Tâche 1 · Entretien dirigé', 'Présentez votre situation et ajoutez des exemples à vos réponses.'],
                ['Tâche 2 · Interaction', 'Préparez des questions ouvertes et rebondissez sur les réponses de votre interlocuteur.'],
                ['Tâche 3 · Expression d’un point de vue', 'Annoncez votre idée principale, développez vos arguments et terminez par une conclusion.'],
            ],
        ],
    ],
    'faq' => [
        ['Que comprennent les Packs Nabil ?', 'Les forfaits associent, selon la formule, des tests en ligne, des sujets d’expression, des corrections et des séances accompagnées.'],
        ['À qui s’adressent les Packs Nabil ?', 'Aux candidats qui préparent un TCF dans le cadre d’un projet d’études, de travail ou d’immigration.'],
        ['Quelle est la différence entre TCF Canada et TCF Québec ?', 'Ces tests répondent à des démarches différentes. Vérifiez l’examen demandé par l’organisme qui traite votre dossier avant de réserver.'],
        ['Comment se déroule la formation ?', 'Les exercices se font en ligne. Les séances accompagnées ont lieu sur Google Meet ou Zoom, selon les modalités de votre forfait.'],
        ['Quelles ressources sont disponibles ?', 'La plateforme propose des tests de compréhension, des sujets récents d’expression, des corrections et un simulateur.'],
        ['Comment choisir un forfait ?', 'Comparez la durée d’accès, le nombre de séances et les épreuves couvertes. Le formulaire de contact permet de demander de l’aide.'],
        ['Où puis-je trouver les sujets récents ?', 'Les pages Expression écrite et Expression orale classent les sujets par mois.'],
        ['Puis-je m’entraîner depuis un téléphone ?', 'Les pages de préparation sont accessibles depuis un ordinateur, une tablette ou un téléphone.'],
    ],
    'blog' => [
        ['2026-11-15', 'TCF Québec 2026 : guide complet pour réussir le test et préparer votre projet d’immigration', 'Format, niveaux de français et pistes de préparation au TCF Québec.', 'tcf-quebec-2026-guide-complet-pour-reussir-le-test-et-preparer-votre-projet-dimmigration'],
        ['2026-11-15', 'TCF et TEF 2026 : différences, équivalences et choix selon votre projet', 'Comparez les épreuves et les possibilités selon votre démarche.', 'tcf-et-tef-2026-differences-equivalences-et-choix-selon-votre-projet'],
        ['2026-11-15', 'TCF Canada, TCF Québec, TEF Canada : quel test choisir en 2026 ?', 'Un aperçu des trois examens pour orienter votre choix.', 'tcf-canada-tcf-quebec-tef-canada-quel-test-choisir-en-2026'],
        ['2026-10-22', 'TCF Canada vs TCF Québec 2026 : le guide complet pour bien choisir', 'Les différences à examiner avant de vous inscrire à un test.', 'tcf-canada-vs-tcf-quebec-2026-le-guide-complet-pour-bien-choisir'],
        ['2026-10-22', 'TCF Canada 2026 : guide complet pour réussir le test et atteindre votre objectif', 'Présentation des épreuves, des niveaux NCLC et des conseils de préparation.', 'tcf-canada-2026-guide-complet-pour-reussir-le-test-et-atteindre-votre-objectif'],
        ['2026-10-13', 'Immigration francophone hors Québec : pourquoi étudier en français peut devenir une stratégie vers la résidence permanente', 'Les possibilités à examiner dans un projet d’études en français.', 'immigration-francophone-hors-quebec-pourquoi-etudier-en-francais-peut-devenir-une-strategie-vers-la-residence-permanente'],
        ['2026-10-13', 'Express Entry 2027 : le français restera-t-il une catégorie prioritaire pour immigrer au Canada ?', 'Un point sur la place du français dans la sélection des candidats.', 'express-entry-2027-le-francais-restera-t-il-une-categorie-prioritaire-pour-immigrer-au-canada'],
        ['2026-10-13', 'Étudier en français au Canada : une nouvelle politique facilite la résidence permanente et le permis de travail', 'Les possibilités de travail et de résidence abordées dans l’article.', 'etudier-en-francais-au-canada-une-nouvelle-politique-facilite-la-residence-permanente-et-le-permis-de-travail'],
        ['2026-10-04', 'Colombie-Britannique : le dernier tirage du BC PNP cible plus de 400 candidats', 'Le point sur un tirage provincial en Colombie-Britannique.', 'colombie-britannique-le-dernier-tirage-du-bc-pnp-cible-plus-de-400-candidats'],
        ['2026-10-04', 'Arrima 2026 : professions réglementées, français, expérience… qui le Québec invite-t-il vraiment ?', 'Les critères étudiés dans les invitations du Québec.', 'arrima-2026-professions-reglementees-francais-experience-qui-le-quebec-invite-t-il-vraiment'],
    ],
];
