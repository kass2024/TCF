<?php

return [
    'lecture' => [
        'title' => 'Se préparer au TCF (Compréhension écrite)',
        'intro' => "Plus de 1000 questions pour s'entraîner en compréhension écrite avant de passer le TCF, grâce à notre simulateur pratique disponible sur ordinateur, tablette ou téléphone",
        'series_intro' => 'Choisissez une série et répondez aux questions dans le délai prescrit, chaque question ne comportant qu’une seule réponse correcte parmi les quatre réponses proposées.',
        'instructions_label' => 'Consignes générales de compréhension écrite',
        'series' => [
            ['label' => "Série d'entrainement n° 1", 'route' => '1'],
            ['label' => "Série d'entrainement n° 2", 'route' => '2'],
            ['label' => "Série d'entrainement n° 3", 'route' => '3'],
        ],
        'series_route' => 'reading.test',
        'adapted_title' => 'Tests adaptés pour une préparation optimale (Compréhension écrite)',
        'image' => 'media/reading-practice.jpg',
        'image_alt' => 'Candidate préparant le test de compréhension écrite du TCF Canada sur un ordinateur',
        'instructions_title' => 'Compréhension écrite : Consignes générales',
        'instructions' => [
            'Lisez bien chaque question. Choisissez la bonne réponse et cochez une case sur la feuille de réponses.',
            'Gérez bien votre temps. Cette partie dure 60 minutes.',
            'N’oubliez pas ! Si vous vous êtes trompé et avez, par exemple, coché la case B, cochez une nouvelle case et entourez cette case.',
            'Si vous hésitez trop longtemps, passez à la question suivante.',
            'Cette épreuve est constituée de questions à choix multiples (QCM). Pour chaque question, il y a 4 choix de réponse (A, B, C, D) mais une seule réponse est exacte.',
            'Les épreuves se présentent selon un principe de difficulté progressive.',
        ],
    ],
    'ecoute' => [
        'title' => 'Se préparer au TCF (Compréhension Orale)',
        'intro' => 'Plus de 1000 questions pour s’entraîner en compréhension orale avant de passer le TCF, grâce à notre simulateur pratique disponible sur ordinateur, tablette ou téléphone',
        'series_intro' => 'Choisissez une série et répondez aux questions dans le délai prescrit, chaque question ne comportant qu’une seule réponse correcte parmi les quatre réponses proposées.',
        'instructions_label' => 'Consignes générales de la compréhension orale',
        'series' => [
            ['label' => 'Série d’entraînement n° 1', 'route' => '1'],
            ['label' => 'Série d’entraînement n° 2', 'route' => '2'],
            ['label' => 'Série d’entraînement n° 3', 'route' => '3'],
        ],
        'series_route' => 'listening.test',
        'adapted_title' => 'Tests adaptés pour une préparation optimale (Compréhension orale)',
        'image' => 'media/listening-practice.jpg',
        'image_alt' => 'Deux candidates préparent leur test de compréhension orale sur un ordinateur portable',
        'instructions_title' => 'Compréhension Orale : Consignes générales',
        'instructions' => [
            'Lisez attentivement les consignes écrites.',
            'Avant chaque document sonore, vous entendrez le signal sonore.',
            'Attention, vous n’entendrez ces documents sonores et les questions qu’une seule fois, alors, écoutez bien !',
            'Gérez bien votre temps. Cette partie dure 35 minutes.',
            'Cette épreuve est constituée de questions à choix multiples (QCM). Pour chaque question, il y a 4 choix de réponse (A, B, C, D) mais une seule réponse est exacte.',
            'Les épreuves se présentent selon un principe de difficulté progressive.',
        ],
        'warning' => [
            'Chaque enregistrement n’est diffusé qu’une seule fois.',
            'La question est posée après l’écoute du document sonore.',
        ],
    ],
];
