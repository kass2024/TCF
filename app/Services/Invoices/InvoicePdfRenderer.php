<?php

namespace App\Services\Invoices;

use App\Models\Enrollment;

class InvoicePdfRenderer
{
    private const PAGE_WIDTH = 595;

    private const PAGE_HEIGHT = 842;

    public function render(Enrollment $enrollment): string
    {
        $enrollment->loadMissing(['user', 'plan']);

        $user = $enrollment->user;
        $plan = $enrollment->plan;
        $paidAt = $enrollment->paid_at ?? $enrollment->starts_at ?? $enrollment->created_at;
        $currency = strtoupper((string) ($enrollment->payment_currency ?? $enrollment->currency));
        $gross = (int) ($enrollment->payment_amount_minor ?? $enrollment->amount_cents);
        $refunded = (int) ($enrollment->refunded_amount_minor ?? 0);
        $net = max(0, $gross - $refunded);
        $invoiceNumber = $enrollment->invoiceNumber();
        $status = Enrollment::PAYMENT_STATUSES[$enrollment->payment_status] ?? (string) $enrollment->payment_status;
        $provider = $enrollment->paymentProviderLabel();
        $reference = $enrollment->paymentReference();

        $stream = '';
        $stream .= $this->rect(0, 770, self::PAGE_WIDTH, 72, [0.02, 0.25, 0.22]);
        $stream .= $this->text(44, 810, 'Réussir TCF-TEF Canada', 20, true, [1, 1, 1]);
        $stream .= $this->text(44, 792, 'Préparation au TCF & TEF Canada', 10, false, [0.8, 0.9, 0.87]);
        $stream .= $this->textRight(551, 810, 'FACTURE / REÇU', 15, true, [1, 1, 1]);
        $stream .= $this->textRight(551, 792, 'N° '.$invoiceNumber, 10, false, [0.8, 0.9, 0.87]);

        $stream .= $this->text(44, 724, 'FACTURÉ À', 8, true, [0.35, 0.45, 0.42]);
        $stream .= $this->text(44, 706, (string) ($user?->name ?? 'Client'), 12, true, [0.07, 0.17, 0.16]);
        $stream .= $this->text(44, 690, (string) ($user?->email ?? '—'), 10, false, [0.25, 0.33, 0.32]);
        if ($user?->phone) {
            $stream .= $this->text(44, 676, (string) $user->phone, 10, false, [0.25, 0.33, 0.32]);
        }

        $rightX = 350;
        $stream .= $this->text($rightX, 724, 'DATE DE PAIEMENT', 8, true, [0.35, 0.45, 0.42]);
        $stream .= $this->text($rightX, 708, $paidAt?->translatedFormat('j F Y') ?? '—', 10, false, [0.07, 0.17, 0.16]);
        $stream .= $this->text($rightX, 686, 'MOYEN DE PAIEMENT', 8, true, [0.35, 0.45, 0.42]);
        $stream .= $this->text($rightX, 670, $provider, 10, false, [0.07, 0.17, 0.16]);
        $stream .= $this->text($rightX, 648, 'RÉFÉRENCE', 8, true, [0.35, 0.45, 0.42]);
        $stream .= $this->text($rightX, 632, $this->limit((string) ($reference ?? '—'), 34), 9, false, [0.07, 0.17, 0.16]);

        $stream .= $this->rect(44, 590, 507, 26, [0.93, 0.96, 0.94]);
        $stream .= $this->text(56, 599, 'DESCRIPTION', 8, true, [0.2, 0.33, 0.3]);
        $stream .= $this->text(300, 599, 'PÉRIODE D’ACCÈS', 8, true, [0.2, 0.33, 0.3]);
        $stream .= $this->textRight(551, 599, 'MONTANT', 8, true, [0.2, 0.33, 0.3]);

        $stream .= $this->text(56, 566, $this->limit((string) ($plan?->name ?? 'Forfait'), 44), 12, true, [0.07, 0.17, 0.16]);
        $groupLabel = match ($plan?->group_key) {
            'formations' => 'Forfait de formation individuelle',
            'simulateur' => 'Simulateur TCF Canada',
            default => 'Forfait d’entraînement TCF Canada',
        };
        $stream .= $this->text(56, 548, $groupLabel, 9, false, [0.35, 0.45, 0.42]);

        $period = match (true) {
            $enrollment->starts_at === null => $paidAt?->translatedFormat('j M Y') ?? '—',
            $enrollment->expires_at === null => $enrollment->starts_at->translatedFormat('j M Y').' — sans échéance',
            default => $enrollment->starts_at->translatedFormat('j M Y').' — '.$enrollment->expires_at->translatedFormat('j M Y'),
        };
        $stream .= $this->text(300, 566, $period, 9, false, [0.07, 0.17, 0.16]);

        $stream .= $this->textRight(551, 566, Enrollment::formatMoney($gross, $currency), 11, true, [0.07, 0.17, 0.16]);
        if ($refunded > 0) {
            $stream .= $this->textRight(551, 548, '- '.Enrollment::formatMoney($refunded, $currency), 9, false, [0.72, 0.15, 0.15]);
        }

        $stream .= $this->line(44, 526, 551, 526, [0.85, 0.89, 0.87]);

        $summaryY = 500;
        if ($refunded > 0) {
            $stream .= $this->text(350, $summaryY, 'Montant remboursé', 9, false, [0.35, 0.45, 0.42]);
            $stream .= $this->textRight(551, $summaryY, '- '.Enrollment::formatMoney($refunded, $currency), 9, false, [0.72, 0.15, 0.15]);
            $summaryY -= 20;
            $stream .= $this->text(350, $summaryY, 'Net encaissé', 11, true, [0.07, 0.17, 0.16]);
            $stream .= $this->textRight(551, $summaryY, Enrollment::formatMoney($net, $currency), 12, true, [0.07, 0.17, 0.16]);
        } else {
            $stream .= $this->text(350, $summaryY, 'Total payé', 11, true, [0.07, 0.17, 0.16]);
            $stream .= $this->textRight(551, $summaryY, Enrollment::formatMoney($gross, $currency), 12, true, [0.07, 0.17, 0.16]);
        }

        $summaryY -= 26;
        $stream .= $this->text(350, $summaryY, 'Statut du paiement', 9, false, [0.35, 0.45, 0.42]);
        $stream .= $this->textRight(551, $summaryY, $status, 9, true, [0.02, 0.38, 0.28]);

        $stream .= $this->text(44, 444, 'Paiement unique — non récurrent. Aucun prélèvement automatique.', 9, false, [0.35, 0.45, 0.42]);
        $stream .= $this->text(44, 430, 'Cette facture est générée automatiquement et vaut reçu de paiement.', 9, false, [0.35, 0.45, 0.42]);

        $stream .= $this->line(44, 92, 551, 92, [0.85, 0.89, 0.87]);
        $stream .= $this->text(44, 76, 'Réussir TCF-TEF Canada · '.config('tcf.email').' · '.config('tcf.phone'), 8, false, [0.4, 0.48, 0.46]);
        $stream .= $this->textRight(551, 76, 'Merci pour votre confiance.', 8, false, [0.4, 0.48, 0.46]);

        return $this->buildPdf($stream);
    }

    private function buildPdf(string $stream): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::PAGE_WIDTH.' '.self::PAGE_HEIGHT.'] /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> /Contents 4 0 R >>',
            4 => '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            6 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number." 0 obj\n".$body."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= 'trailer'."\n<< /Size ".(count($objects) + 1).' /Root 1 0 R >>'."\n";
        $pdf .= "startxref\n".$xrefOffset."\n%%EOF\n";

        return $pdf;
    }

    private function text(float $x, float $y, string $value, float $size, bool $bold = false, array $color = [0, 0, 0]): string
    {
        $font = $bold ? 'F2' : 'F1';

        return sprintf(
            "BT /%s %.2f Tf %.3f %.3f %.3f rg 1 0 0 1 %.2f %.2f Tm (%s) Tj ET\n",
            $font,
            $size,
            $color[0],
            $color[1],
            $color[2],
            $x,
            $y,
            $this->escape($value),
        );
    }

    private function textRight(float $rightX, float $y, string $value, float $size, bool $bold = false, array $color = [0, 0, 0]): string
    {
        $width = strlen($value) * $size * ($bold ? 0.56 : 0.52);

        return $this->text(max(0, $rightX - $width), $y, $value, $size, $bold, $color);
    }

    private function rect(float $x, float $y, float $width, float $height, array $color): string
    {
        return sprintf(
            "q %.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f Q\n",
            $color[0],
            $color[1],
            $color[2],
            $x,
            $y,
            $width,
            $height,
        );
    }

    private function line(float $x1, float $y1, float $x2, float $y2, array $color): string
    {
        return sprintf(
            "q %.3f %.3f %.3f RG 0.8 w %.2f %.2f m %.2f %.2f l S Q\n",
            $color[0],
            $color[1],
            $color[2],
            $x1,
            $y1,
            $x2,
            $y2,
        );
    }

    private function escape(string $value): string
    {
        $value = preg_replace('/[\r\n\t]+/', ' ', $value) ?? $value;
        $encoded = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);
        $value = $encoded !== false ? $encoded : $value;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
    }

    private function limit(string $value, int $length): string
    {
        $value = trim($value);
        if (mb_strlen($value) <= $length) {
            return $value;
        }

        return mb_substr($value, 0, $length - 3).'...';
    }
}
