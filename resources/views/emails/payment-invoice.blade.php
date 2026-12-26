<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Votre facture {{ $invoiceNumber }}</title>
</head>
<body style="margin:0;padding:24px;background:#f4f7f5;font-family:Arial,Helvetica,sans-serif;color:#0c2a28;">
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #d9e3df;">
        <tr>
            <td style="padding:24px 28px;background:#0a3f37;color:#ffffff;">
                <p style="margin:0 0 4px;font-size:20px;font-weight:700;">Réussir TCF-TEF Canada</p>
                <p style="margin:0;font-size:13px;color:#c3f3dc;">Votre facture de paiement</p>
            </td>
        </tr>
        <tr>
            <td style="padding:26px 28px;">
                <p style="margin:0 0 14px;font-size:15px;">Bonjour {{ $user?->name ?? 'cher client' }},</p>
                <p style="margin:0 0 16px;font-size:14px;line-height:1.55;">
                    Merci pour votre paiement. Votre facture <strong>{{ $invoiceNumber }}</strong> est jointe à cet e-mail au format PDF.
                </p>
                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:0 0 18px;border:1px solid #d9e3df;border-radius:10px;">
                    <tr>
                        <td style="padding:10px 14px;font-size:13px;color:#536c68;border-bottom:1px solid #e6efeb;">Forfait</td>
                        <td style="padding:10px 14px;font-size:13px;font-weight:700;text-align:right;border-bottom:1px solid #e6efeb;">{{ $plan?->name ?? 'Forfait' }}</td>
                    </tr>
                    <tr>
                        <td style="padding:10px 14px;font-size:13px;color:#536c68;border-bottom:1px solid #e6efeb;">Montant payé</td>
                        <td style="padding:10px 14px;font-size:13px;font-weight:700;text-align:right;border-bottom:1px solid #e6efeb;">{{ $amount }}</td>
                    </tr>
                    <tr>
                        <td style="padding:10px 14px;font-size:13px;color:#536c68;">Date de paiement</td>
                        <td style="padding:10px 14px;font-size:13px;font-weight:700;text-align:right;">{{ ($enrollment->paid_at ?? $enrollment->created_at)?->translatedFormat('j F Y') }}</td>
                    </tr>
                </table>
                <p style="margin:0 0 18px;font-size:14px;line-height:1.55;">
                    Vous pouvez également télécharger votre facture à tout moment depuis votre espace :
                    <strong>Mon compte → Facturation et paiements</strong>.
                </p>
                <p style="margin:0;font-size:13px;line-height:1.55;color:#536c68;">
                    Une question ? Écrivez-nous à <a href="mailto:{{ config('tcf.email') }}" style="color:#00735f;">{{ config('tcf.email') }}</a>.
                </p>
            </td>
        </tr>
        <tr>
            <td style="padding:16px 28px;background:#f4f7f5;font-size:12px;color:#536c68;text-align:center;">
                Réussir TCF-TEF Canada · Paiement unique, non récurrent
            </td>
        </tr>
    </table>
</body>
</html>
