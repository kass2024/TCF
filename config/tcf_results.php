<?php

return [
    'qcm_max' => 699,

    'weights' => [
        ['from' => 1, 'to' => 4, 'level' => 'A1', 'points' => 3],
        ['from' => 5, 'to' => 10, 'level' => 'A2', 'points' => 9],
        ['from' => 11, 'to' => 19, 'level' => 'B1', 'points' => 15],
        ['from' => 20, 'to' => 29, 'level' => 'B2', 'points' => 21],
        ['from' => 30, 'to' => 35, 'level' => 'C1', 'points' => 26],
        ['from' => 36, 'to' => 39, 'level' => 'C2', 'points' => 33],
    ],

    // Optional per-test overrides, keyed by test slug. A test can also store
    // its own bands in tests.scoring_weights.
    'test_overrides' => [],

    'cefr' => [
        'qcm' => [
            ['min' => 0, 'max' => 100, 'label' => 'A1 non atteint'],
            ['min' => 101, 'max' => 199, 'label' => 'A1'],
            ['min' => 200, 'max' => 299, 'label' => 'A2'],
            ['min' => 300, 'max' => 399, 'label' => 'B1'],
            ['min' => 400, 'max' => 499, 'label' => 'B2'],
            ['min' => 500, 'max' => 599, 'label' => 'C1'],
            ['min' => 600, 'max' => 699, 'label' => 'C2'],
        ],
        'expression' => [
            ['min' => 0, 'max' => 0, 'label' => 'A1 non atteint'],
            ['min' => 1, 'max' => 1, 'label' => 'A1'],
            ['min' => 2, 'max' => 5, 'label' => 'A2'],
            ['min' => 6, 'max' => 9, 'label' => 'B1'],
            ['min' => 10, 'max' => 13, 'label' => 'B2'],
            ['min' => 14, 'max' => 17, 'label' => 'C1'],
            ['min' => 18, 'max' => 20, 'label' => 'C2'],
        ],
    ],

    'nclc' => [
        'co' => [
            ['nclc' => 10, 'min' => 549, 'max' => 699],
            ['nclc' => 9, 'min' => 523, 'max' => 548],
            ['nclc' => 8, 'min' => 503, 'max' => 522],
            ['nclc' => 7, 'min' => 458, 'max' => 502],
            ['nclc' => 6, 'min' => 398, 'max' => 457],
            ['nclc' => 5, 'min' => 369, 'max' => 397],
            ['nclc' => 4, 'min' => 331, 'max' => 368],
        ],
        'ce' => [
            ['nclc' => 10, 'min' => 549, 'max' => 699],
            ['nclc' => 9, 'min' => 524, 'max' => 548],
            ['nclc' => 8, 'min' => 499, 'max' => 523],
            ['nclc' => 7, 'min' => 453, 'max' => 498],
            ['nclc' => 6, 'min' => 406, 'max' => 452],
            ['nclc' => 5, 'min' => 375, 'max' => 405],
            ['nclc' => 4, 'min' => 342, 'max' => 374],
        ],
        'eo' => [
            ['nclc' => 10, 'min' => 16, 'max' => 20],
            ['nclc' => 9, 'min' => 14, 'max' => 15],
            ['nclc' => 8, 'min' => 12, 'max' => 13],
            ['nclc' => 7, 'min' => 10, 'max' => 11],
            ['nclc' => 6, 'min' => 7, 'max' => 9],
            ['nclc' => 5, 'min' => 6, 'max' => 6],
            ['nclc' => 4, 'min' => 4, 'max' => 5],
        ],
        'ee' => [
            ['nclc' => 10, 'min' => 16, 'max' => 20],
            ['nclc' => 9, 'min' => 14, 'max' => 15],
            ['nclc' => 8, 'min' => 12, 'max' => 13],
            ['nclc' => 7, 'min' => 10, 'max' => 11],
            ['nclc' => 6, 'min' => 7, 'max' => 9],
            ['nclc' => 5, 'min' => 6, 'max' => 6],
            ['nclc' => 4, 'min' => 4, 'max' => 5],
        ],
    ],

    'nclc_below_minimum' => '< NCLC 4',
    'target_nclc' => 7,

    'expression' => [
        'max' => 20,
        'tasks' => 3,
        'sources' => ['human', 'ai_rubric'],
        'default_source' => 'human',
    ],

    'sections' => [
        'CO' => ['skill' => 'listening', 'label' => 'Compréhension orale', 'short' => 'CO'],
        'CE' => ['skill' => 'reading', 'label' => 'Compréhension écrite', 'short' => 'CE'],
        'EE' => ['skill' => 'writing', 'label' => 'Expression écrite', 'short' => 'EE'],
        'EO' => ['skill' => 'speaking', 'label' => 'Expression orale', 'short' => 'EO'],
    ],

    'disclaimer' => "Score indicatif calculé selon une pondération d'entraînement. Seule l'attestation officielle de France Éducation international fait foi.",
];
