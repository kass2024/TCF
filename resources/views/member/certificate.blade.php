<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }}</title>
    <style>
        @page { size: A4 landscape; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9efeb; color: #173128; font-family: Georgia, "Times New Roman", serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .print-bar { display: flex; justify-content: center; gap: .6rem; padding: 1rem; font-family: Arial, sans-serif; }
        .print-bar button, .print-bar a { padding: .6rem 1rem; border: 1px solid #0f7a4f; border-radius: 6px; background: #0f7a4f; color: #fff; cursor: pointer; text-decoration: none; font-size: .85rem; }
        .print-bar a { background: #fff; color: #0f7a4f; }
        .certificate {
            position: relative;
            width: min(1120px, calc(100% - 2rem));
            min-height: 760px;
            margin: 0 auto 2rem;
            padding: 42px 54px;
            overflow: hidden;
            background: #fffdf7;
            border: 14px solid #0f5d3f;
            box-shadow: 0 18px 45px rgb(0 0 0 / 16%);
        }
        .certificate::before { content: ""; position: absolute; inset: 10px; border: 2px solid #c8a65a; pointer-events: none; }
        .certificate::after { content: ""; position: absolute; inset: 18px; border: 1px solid #d8c28a; pointer-events: none; }
        .watermark-grid { position: absolute; inset: 0; z-index: 0; display: grid; grid-template-columns: repeat(4, 1fr); grid-template-rows: repeat(5, 1fr); align-items: center; justify-items: center; pointer-events: none; opacity: .12; }
        .watermark-grid span { transform: rotate(-28deg); color: #0f5d3f; font-family: Arial, sans-serif; font-size: 30px; font-weight: 900; letter-spacing: .18em; }
        .cert-content { position: relative; z-index: 1; text-align: center; }
        .cert-top { display: flex; align-items: center; justify-content: space-between; text-align: left; margin-bottom: 14px; }
        .cert-brand img { height: 52px; width: auto; display: block; }
        .cert-ref { font-family: Arial, sans-serif; font-size: 11px; letter-spacing: .08em; text-transform: uppercase; color: #5b6d63; }
        .cert-test-ribbon { display: inline-block; margin: 4px auto 10px; padding: 7px 22px; border: 2px solid #b42318; border-radius: 999px; color: #b42318; font-family: Arial, sans-serif; font-size: 13px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
        .cert-title { margin: 2px 0 0; color: #0f5d3f; font-size: 34px; line-height: 1.1; }
        .cert-subtitle { margin: 7px 0 0; color: #51655b; font-size: 15px; font-style: italic; }
        .cert-name { margin: 22px 0 2px; color: #173128; font-size: 30px; font-weight: 700; }
        .cert-name-label { color: #687c71; font-family: Arial, sans-serif; font-size: 11px; letter-spacing: .12em; text-transform: uppercase; }
        .cert-score { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin: 20px auto 10px; max-width: 820px; }
        .cert-box { padding: 12px 10px; border: 1px solid #d9e4dc; border-radius: 9px; background: rgb(255 255 255 / 78%); }
        .cert-box span { display: block; color: #687c71; font-family: Arial, sans-serif; font-size: 10px; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; }
        .cert-box strong { display: block; margin-top: 4px; color: #0f5d3f; font-family: Arial, sans-serif; font-size: 21px; }
        .cert-details { display: grid; grid-template-columns: repeat(2, 1fr); gap: 6px 28px; max-width: 740px; margin: 12px auto 0; text-align: left; font-size: 14px; }
        .cert-details div { display: flex; justify-content: space-between; gap: 12px; padding: 6px 0; border-bottom: 1px dotted #cfdad3; }
        .cert-details dt { color: #687c71; font-family: Arial, sans-serif; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; }
        .cert-details dd { margin: 0; font-weight: 700; }
        .cert-bottom { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; margin-top: 24px; text-align: left; }
        .cert-sign { width: 230px; font-size: 13px; text-align: center; }
        .cert-sign-line { height: 28px; border-bottom: 1px solid #6f8177; margin-bottom: 5px; font-style: italic; color: #0f5d3f; font-size: 18px; }
        .cert-disclaimer { flex: 1; padding: 9px 12px; border-left: 3px solid #b42318; background: #fff5f3; color: #74423c; font-family: Arial, sans-serif; font-size: 10.5px; line-height: 1.5; text-align: left; }
        .cert-footer { margin-top: 14px; color: #7b8d83; font-family: Arial, sans-serif; font-size: 9.5px; text-align: center; }
        @media print {
            body { background: #fff; }
            .print-bar { display: none; }
            .certificate { width: 297mm; height: 209mm; min-height: 0; margin: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="print-bar">
        <button type="button" onclick="window.print()">Imprimer / Enregistrer en PDF</button>
        <a href="{{ route('member.result', $attempt) }}">Retour aux résultats</a>
    </div>

    <main class="certificate" aria-label="Attestation de test avec filigrane">
        <div class="watermark-grid" aria-hidden="true">
            @for ($i = 0; $i < 20; $i++)
                <span>TEST</span>
            @endfor
        </div>
        <div class="cert-content">
            <div class="cert-top">
                <div class="cert-brand"><img src="{{ asset('media/logo-reussir.png') }}" alt="Réussir TCF-TEF Canada"></div>
                <div class="cert-ref">Référence : {{ $reference }}</div>
            </div>
            <div class="cert-test-ribbon">Test d’entraînement — non officiel</div>
            <h1 class="cert-title">Attestation de niveau</h1>
            <p class="cert-subtitle">Simulation de l’attestation TCF Canada — résultat d’entraînement</p>

            <p class="cert-name-label">Décernée à</p>
            <p class="cert-name">{{ $user->name }}</p>

            <div class="cert-score">
                <div class="cert-box"><span>Score {{ $result['section'] }}</span><strong>{{ $result['score'] }} / {{ $result['total'] }}</strong></div>
                <div class="cert-box"><span>Niveau CECR</span><strong>{{ $result['cefr'] }}</strong></div>
                <div class="cert-box"><span>Équivalence NCLC</span><strong>{{ $result['nclc'] }}</strong></div>
            </div>

            <dl class="cert-details">
                <div><dt>Épreuve</dt><dd>{{ $result['section_label'] }}</dd></div>
                <div><dt>Série</dt><dd>{{ $result['test']['title'] ?? '' }}</dd></div>
                <div><dt>Date</dt><dd>{{ $attempt->completedAt()?->translatedFormat('j F Y') }}</dd></div>
                <div><dt>Temps utilisé</dt><dd>{{ gmdate('i:s', (int) ($result['duration_seconds'] ?? 0)) }} / {{ gmdate('i:s', (int) ($result['time_allowed_seconds'] ?? 0)) }}</dd></div>
                @unless ($result['is_expression'])
                    <div><dt>Bonnes réponses</dt><dd>{{ $result['correct_count'] ?? 0 }} / {{ count($result['questions']) }}</dd></div>
                @endunless
                <div><dt>Objectif NCLC {{ $result['target_nclc'] }}</dt><dd>{{ $result['target_nclc_met'] ? 'Atteint' : 'Non atteint' }}</dd></div>
            </dl>

            <div class="cert-bottom">
                <div class="cert-disclaimer">
                    <strong>ATTESTATION DE TEST :</strong> ce document est généré automatiquement par Réussir TCF-TEF Canada à partir d’une pondération d’entraînement. Il ne remplace pas l’attestation officielle de France Éducation international, seule valable pour vos démarches officielles.
                    {{ $result['disclaimer'] }}
                </div>
                <div class="cert-sign">
                    <div class="cert-sign-line">Réussir TCF-TEF Canada</div>
                    <span>Établissement de préparation — document de test</span>
                </div>
            </div>
            <p class="cert-footer">Document généré le {{ now()->translatedFormat('j F Y à H:i') }} · {{ $reference }} · Filigrane TEST obligatoire</p>
        </div>
    </main>
</body>
</html>
