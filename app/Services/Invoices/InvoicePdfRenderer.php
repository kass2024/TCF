<?php

namespace App\Services\Invoices;

use App\Models\Enrollment;

class InvoicePdfRenderer
{
    private const PAGE_WIDTH = 595;

    private const PAGE_HEIGHT = 842;

    private const BRAND_DARK = [0.039, 0.247, 0.216];

    private const BRAND_MINT = [0.557, 0.875, 0.749];

    private const BRAND_SOFT = [0.933, 0.965, 0.945];

    private ?array $logo = null;

    private bool $logoLoaded = false;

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
        $logo = $this->logo();

        $stream = '';

        // Header band with logo and invoice title.
        $stream .= $this->rect(0, 752, self::PAGE_WIDTH, 90, self::BRAND_DARK);
        $stream .= $this->rect(0, 748, self::PAGE_WIDTH, 4, self::BRAND_MINT);
        if ($logo !== null) {
            $stream .= $this->image('Logo', 44, 778, 150, 50);
        } else {
            $stream .= $this->text(44, 808, 'Réussir TCF-TEF Canada', 20, true, [1, 1, 1]);
            $stream .= $this->text(44, 790, 'Préparation au TCF & TEF Canada', 10, false, self::BRAND_MINT);
        }
        $stream .= $this->textRight(551, 812, 'FACTURE / REÇU', 17, true, [1, 1, 1]);
        $stream .= $this->textRight(551, 792, 'N° '.$invoiceNumber, 10, false, self::BRAND_MINT);

        // Billed-to and payment details.
        $stream .= $this->text(44, 712, 'FACTURÉ À', 8, true, [0.35, 0.45, 0.42]);
        $stream .= $this->text(44, 694, (string) ($user?->name ?? 'Client'), 12, true, [0.07, 0.17, 0.16]);
        $stream .= $this->text(44, 678, $this->limit((string) ($user?->email ?? '—'), 44), 10, false, [0.25, 0.33, 0.32]);
        if ($user?->phone) {
            $stream .= $this->text(44, 664, $this->limit((string) $user->phone, 30), 10, false, [0.25, 0.33, 0.32]);
        }

        $rightX = 350;
        $stream .= $this->text($rightX, 712, 'DATE DE PAIEMENT', 8, true, [0.35, 0.45, 0.42]);
        $stream .= $this->text($rightX, 696, $paidAt?->translatedFormat('j F Y') ?? '—', 10, false, [0.07, 0.17, 0.16]);
        $stream .= $this->text($rightX, 674, 'MOYEN DE PAIEMENT', 8, true, [0.35, 0.45, 0.42]);
        $stream .= $this->text($rightX, 658, $provider, 10, false, [0.07, 0.17, 0.16]);
        $stream .= $this->text($rightX, 636, 'RÉFÉRENCE', 8, true, [0.35, 0.45, 0.42]);
        $stream .= $this->text($rightX, 620, $this->limit((string) ($reference ?? '—'), 34), 9, false, [0.07, 0.17, 0.16]);

        // Line items table.
        $stream .= $this->rect(44, 582, 507, 26, self::BRAND_SOFT);
        $stream .= $this->text(56, 591, 'DESCRIPTION', 8, true, [0.2, 0.33, 0.3]);
        $stream .= $this->text(300, 591, 'PÉRIODE D’ACCÈS', 8, true, [0.2, 0.33, 0.3]);
        $stream .= $this->textRight(551, 591, 'MONTANT', 8, true, [0.2, 0.33, 0.3]);

        $stream .= $this->text(56, 558, $this->limit((string) ($plan?->name ?? 'Forfait'), 44), 12, true, [0.07, 0.17, 0.16]);
        $groupLabel = match ($plan?->group_key) {
            'formations' => 'Forfait de formation individuelle',
            'simulateur' => 'Simulateur TCF Canada',
            default => 'Forfait d’entraînement TCF Canada',
        };
        $stream .= $this->text(56, 540, $groupLabel, 9, false, [0.35, 0.45, 0.42]);

        $period = match (true) {
            $enrollment->starts_at === null => $paidAt?->translatedFormat('j M Y') ?? '—',
            $enrollment->expires_at === null => $enrollment->starts_at->translatedFormat('j M Y').' — sans échéance',
            default => $enrollment->starts_at->translatedFormat('j M Y').' — '.$enrollment->expires_at->translatedFormat('j M Y'),
        };
        $stream .= $this->text(300, 558, $period, 9, false, [0.07, 0.17, 0.16]);

        $stream .= $this->textRight(551, 558, Enrollment::formatMoney($gross, $currency), 11, true, [0.07, 0.17, 0.16]);
        if ($refunded > 0) {
            $stream .= $this->textRight(551, 540, '- '.Enrollment::formatMoney($refunded, $currency), 9, false, [0.72, 0.15, 0.15]);
        }

        $stream .= $this->line(44, 518, 551, 518, [0.85, 0.89, 0.87]);

        // Totals and payment status.
        $summaryY = 492;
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

        $summaryY -= 30;
        $stream .= $this->text(350, $summaryY, 'Statut du paiement', 9, false, [0.35, 0.45, 0.42]);
        $stream .= $this->rect(455, $summaryY - 7, 96, 20, self::BRAND_SOFT);
        $stream .= $this->textRight(542, $summaryY, $this->limit($status, 18), 9, true, [0.02, 0.38, 0.28]);

        $stream .= $this->text(44, 430, 'Paiement unique — non récurrent. Aucun prélèvement automatique.', 9, false, [0.35, 0.45, 0.42]);
        $stream .= $this->text(44, 414, 'Cette facture est générée automatiquement et vaut reçu de paiement.', 9, false, [0.35, 0.45, 0.42]);

        // Footer band.
        $stream .= $this->rect(0, 0, self::PAGE_WIDTH, 62, self::BRAND_DARK);
        $stream .= $this->rect(0, 62, self::PAGE_WIDTH, 3, self::BRAND_MINT);
        $stream .= $this->text(44, 40, 'Réussir TCF-TEF Canada', 10, true, [1, 1, 1]);
        $stream .= $this->text(44, 24, 'Préparation au TCF & TEF Canada', 8, false, self::BRAND_MINT);
        $stream .= $this->textRight(551, 40, (string) config('tcf.email'), 8, false, [1, 1, 1]);
        $site = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'reussir-tcf-tef-canada.ca';
        $stream .= $this->textRight(551, 24, (string) config('tcf.phone').' · '.$site, 8, false, self::BRAND_MINT);

        return $this->buildPdf($stream, $logo);
    }

    private function logo(): ?array
    {
        if ($this->logoLoaded) {
            return $this->logo;
        }
        $this->logoLoaded = true;

        $path = resource_path('images/invoice-logo.jpg');
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $data = file_get_contents($path);
        $size = @getimagesize($path);
        if (! is_string($data) || ! is_array($size)) {
            return null;
        }

        return $this->logo = [
            'data' => $data,
            'width' => (int) $size[0],
            'height' => (int) $size[1],
        ];
    }

    private function image(string $name, float $x, float $y, float $width, float $height): string
    {
        return sprintf("q %.2f 0 0 %.2f %.2f %.2f cm /%s Do Q\n", $width, $height, $x, $y, $name);
    }

    private function buildPdf(string $stream, ?array $logo = null): string
    {
        $resources = '<< /Font << /F1 5 0 R /F2 6 0 R >>';
        if ($logo !== null) {
            $resources .= ' /XObject << /Logo 7 0 R >>';
        }
        $resources .= ' >>';

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::PAGE_WIDTH.' '.self::PAGE_HEIGHT.'] /Resources '.$resources.' /Contents 4 0 R >>',
            4 => '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            6 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];

        if ($logo !== null) {
            $objects[7] = '<< /Type /XObject /Subtype /Image /Width '.$logo['width'].' /Height '.$logo['height']
                .' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($logo['data'])." >>\nstream\n"
                .$logo['data']."\nendstream";
        }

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
        $width = mb_strlen($value) * $size * ($bold ? 0.56 : 0.52);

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
