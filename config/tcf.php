<?php

return [
    'phone' => '+1 438-703-0350',
    'email' => 'info@visaconsultantcanada.com',
    'location' => 'Montréal, Canada',
    'social' => [
        'instagram' => 'https://www.instagram.com/moveabroadwithparrot',
        'tiktok' => 'https://www.tiktok.com/@moveabroadwithparrot',
        'linkedin' => 'https://www.linkedin.com/company/parrotcanadavisa/',
        'facebook' => 'https://www.facebook.com/profile.php?id=61587384671286',
        'youtube' => 'https://www.youtube.com/channel/UCtuW2wwSbIPD4dbiS7IkaKg',
    ],
    'skills' => [
        'lecture' => ['title' => 'Compréhension écrite', 'path' => 'comprehension-ecrite-gr', 'icon' => 'book-open', 'description' => 'Lisez des textes variés et repérez les informations qui répondent à chaque question.'],
        'ecoute' => ['title' => 'Compréhension orale', 'path' => 'comprehension-orale-gr', 'icon' => 'headphones', 'description' => 'Écoutez des extraits sonores et exercez-vous à reconnaître les idées essentielles.'],
        'ecriture' => ['title' => 'Expression écrite', 'path' => 'expression-ecrite', 'method' => 'tcf-methodologie-expression-ecrite', 'icon' => 'pen-line', 'description' => 'Préparez les trois tâches à partir de sujets classés par mois.'],
        'oral' => ['title' => 'Expression orale', 'path' => 'expression-orale', 'method' => 'expression-orale-la-methodologie', 'icon' => 'mic', 'description' => 'Pratiquez l’entretien, l’interaction et l’argumentation avec les sujets récents.'],
    ],
    'pages' => [
        'page-formation' => ['title' => 'Formation TCF Canada', 'view' => 'formation'],
        'comprehension-ecrite-gr' => ['title' => 'Compréhension écrite', 'view' => 'skill', 'skill' => 'lecture'],
        'comprehension-orale-gr' => ['title' => 'Compréhension orale', 'view' => 'skill', 'skill' => 'ecoute'],
        'expression-ecrite' => ['title' => 'Expression écrite', 'view' => 'archive', 'skill' => 'ecriture'],
        'expression-orale' => ['title' => 'Expression orale', 'view' => 'archive', 'skill' => 'oral'],
        'tcf-methodologie-expression-ecrite' => ['title' => 'Méthodologie de l’expression écrite', 'view' => 'skill', 'skill' => 'ecriture'],
        'expression-orale-la-methodologie' => ['title' => 'Expression orale', 'view' => 'skill', 'skill' => 'oral'],
        'correction-des-sujets-dexpression-ecrite-v-pro' => ['title' => "Correction des sujets d’expression écrite", 'view' => 'archive', 'skill' => 'ecriture'],
        'correction-des-sujets-dexpression-orale-v-pro' => ['title' => "Correction des sujets d’expression orale", 'view' => 'archive', 'skill' => 'oral'],
        'contactez-nous' => ['title' => 'Contactez-nous', 'view' => 'contact'],
        'consultation-tcf-canada' => ['title' => 'Consultation TCF Canada', 'view' => 'contact'],
        'blog' => ['title' => 'Blog', 'view' => 'blog'],
        'centres-dexamen' => ['title' => 'Centres d’examen TCF Canada', 'view' => 'article'],
        'a-propos-packs-nabil' => ['title' => 'À propos des Packs Nabil', 'view' => 'article'],
        'faq' => ['title' => 'Foire aux questions – Pack Nabil', 'view' => 'faq'],
        'politique-de-retour' => ['title' => 'Politique de retour', 'view' => 'article'],
        'politique-de-confidentialite' => ['title' => 'Politique de confidentialité', 'view' => 'article'],
        'mentions-legales-et-cgu' => ['title' => 'Mentions légales et CGU', 'view' => 'article'],
    ],
    'groups' => [
        'formations' => [
            'title' => 'Nos forfaits pour formation chez nous',
            'description' => 'Des séances pour vous préparer à l’expression orale et à l’expression écrite.',
            'plans' => [
                ['name' => 'Essentiel', 'price' => '99,99', 'duration' => '15 jours', 'sessions' => 5, 'slug' => 'essentiel'],
                ['name' => 'Standard', 'price' => '129,99', 'duration' => '30 jours', 'sessions' => 8, 'slug' => 'standard'],
                ['name' => 'Premium', 'price' => '149,99', 'duration' => '30 jours', 'sessions' => 8, 'practice' => true, 'popular' => true, 'slug' => 'premium'],
                ['name' => 'Platinum', 'price' => '199,99', 'duration' => '60 jours', 'sessions' => 10, 'practice' => true, 'slug' => 'platinum'],
            ],
        ],
        'entrainement' => [
            'title' => 'Nos tests sont basés sur le format officiel du TCF',
            'description' => 'Entraînez-vous en compréhension écrite et orale, et révisez les corrections d’expression orale.',
            'plans' => [
                ['name' => 'Bronze', 'price' => '14,99', 'duration' => '5 jours', 'practice' => true, 'slug' => 'bronze'],
                ['name' => 'Silver', 'price' => '29,99', 'duration' => '1 mois', 'practice' => true, 'slug' => 'silver'],
                ['name' => 'Gold', 'price' => '49,99', 'duration' => '2 mois', 'practice' => true, 'slug' => 'gold'],
            ],
        ],
        'simulateur' => [
            'title' => 'Simulateur d’expression écrite et orale',
            'description' => 'Simulez une épreuve et obtenez des corrections détaillées pour travailler vos points faibles.',
            'plans' => [
                ['name' => 'Bronze Plus', 'price' => '14,99', 'duration' => '5 usages', 'simulator' => true, 'slug' => 'bronze-plus'],
                ['name' => 'Silver Plus', 'price' => '29,99', 'duration' => '15 usages', 'simulator' => true, 'slug' => 'silver-plus'],
                ['name' => 'Gold Plus', 'price' => '49,99', 'duration' => '30 usages', 'simulator' => true, 'slug' => 'gold-plus'],
            ],
        ],
    ],
];
