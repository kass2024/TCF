<?php

namespace App\Support;

class CheckoutPaymentMethods
{
    private const CATALOG = [
        'credit' => ['label' => 'Cartes bancaires', 'hint' => 'Visa, Mastercard, Amex et autres cartes', 'mark' => 'VISA', 'accent' => '#1a1f71'],
        'debit' => ['label' => 'Cartes de débit', 'hint' => 'Cartes de débit internationales', 'mark' => 'DEBIT', 'accent' => '#0f766e'],
        'apple_pay' => ['label' => 'Apple Pay', 'hint' => 'Sur iPhone, iPad et Mac', 'mark' => 'Apple Pay', 'accent' => '#111827'],
        'google_pay' => ['label' => 'Google Pay', 'hint' => 'Sur Android et Chrome', 'mark' => 'G Pay', 'accent' => '#1a73e8'],
        'amazon_pay' => ['label' => 'Amazon Pay', 'hint' => 'Avec votre compte Amazon', 'mark' => 'amazon pay', 'accent' => '#c45500'],
        'cashapp' => ['label' => 'Cash App Pay', 'hint' => 'États-Unis (USD)', 'mark' => '$ Cash App', 'accent' => '#00a343'],
        'upi_intent' => ['label' => 'UPI', 'hint' => 'Paiement UPI (Inde)', 'mark' => 'UPI', 'accent' => '#ea580c'],
        'ideal' => ['label' => 'iDEAL | Wero', 'hint' => 'Pays-Bas', 'mark' => 'iDEAL', 'accent' => '#cc0066'],
        'bancontact_card' => ['label' => 'Bancontact', 'hint' => 'Belgique', 'mark' => 'Bancontact', 'accent' => '#2563eb'],
        'eps' => ['label' => 'EPS', 'hint' => 'Autriche', 'mark' => 'EPS', 'accent' => '#dc2626'],
        'multibanco' => ['label' => 'Multibanco', 'hint' => 'Portugal', 'mark' => 'Multibanco', 'accent' => '#0f766e'],
        'blik' => ['label' => 'BLIK', 'hint' => 'Pologne', 'mark' => 'BLIK', 'accent' => '#6d28d9'],
        'przelewy24' => ['label' => 'Przelewy24', 'hint' => 'Pologne', 'mark' => 'P24', 'accent' => '#dc2626'],
        'mb_way' => ['label' => 'MB WAY', 'hint' => 'Portugal', 'mark' => 'MB WAY', 'accent' => '#dc2626'],
        'oxxo' => ['label' => 'OXXO', 'hint' => 'Mexique (paiement en espèces)', 'mark' => 'OXXO', 'accent' => '#dc2626'],
        'samsung_pay' => ['label' => 'Samsung Pay', 'hint' => 'Corée du Sud', 'mark' => 'Samsung Pay', 'accent' => '#1428a0'],
        'satispay' => ['label' => 'Satispay', 'hint' => 'Europe', 'mark' => 'Satispay', 'accent' => '#dc2626'],
        'payco' => ['label' => 'PAYCO', 'hint' => 'Corée du Sud', 'mark' => 'PAYCO', 'accent' => '#dc2626'],
        'naver_pay' => ['label' => 'Naver Pay', 'hint' => 'Corée du Sud', 'mark' => 'Naver Pay', 'accent' => '#03a94d'],
        'kakao_pay' => ['label' => 'Kakao Pay', 'hint' => 'Corée du Sud', 'mark' => 'Kakao Pay', 'accent' => '#b45309'],
        'revolut_pay' => ['label' => 'RevolutPay', 'hint' => 'Paiement en GBP', 'mark' => 'Revolut', 'accent' => '#111827'],
        'pix' => ['label' => 'Pix', 'hint' => 'Brésil', 'mark' => 'Pix', 'accent' => '#0f766e'],
        'we_chat_pay' => ['label' => 'WeChat Pay', 'hint' => 'Paiement en CNY', 'mark' => 'WeChat Pay', 'accent' => '#07a852'],
        'gcash' => ['label' => 'GCash', 'hint' => 'Philippines', 'mark' => 'GCash', 'accent' => '#1e40af'],
        'ali_pay_hk' => ['label' => 'Alipay HK', 'hint' => 'Hong Kong', 'mark' => 'Alipay HK', 'accent' => '#2563eb'],
        'fps' => ['label' => 'FPS', 'hint' => 'Hong Kong', 'mark' => 'FPS', 'accent' => '#0f766e'],
        'touch_n_go' => ['label' => "Touch 'n Go", 'hint' => 'Malaisie', 'mark' => "Touch 'n Go", 'accent' => '#2563eb'],
    ];

    private const GLOBAL_METHODS = [
        'credit', 'debit', 'apple_pay', 'google_pay', 'amazon_pay',
    ];

    private const US_METHODS = [
        'credit', 'debit', 'apple_pay', 'google_pay', 'cashapp', 'amazon_pay',
    ];

    private const CANADA_METHODS = [
        'credit', 'debit', 'apple_pay', 'google_pay', 'amazon_pay',
    ];

    private const AFRICA_METHODS = [
        'credit', 'debit', 'apple_pay', 'google_pay', 'amazon_pay',
    ];

    private const RWANDA_METHODS = [
        'credit', 'debit', 'apple_pay', 'google_pay', 'amazon_pay',
    ];

    private const EUROPE_METHODS = [
        'credit', 'debit', 'apple_pay', 'google_pay', 'ideal',
        'bancontact_card', 'eps', 'multibanco', 'mb_way',
        'blik', 'przelewy24', 'satispay', 'revolut_pay',
    ];

    private const INDIA_METHODS = [
        'credit', 'debit', 'upi_intent', 'apple_pay',
    ];

    private const LATAM_METHODS = [
        'credit', 'debit', 'pix', 'oxxo', 'apple_pay', 'google_pay',
    ];

    private const APAC_METHODS = [
        'credit', 'debit', 'apple_pay', 'google_pay', 'gcash',
        'ali_pay_hk', 'fps', 'touch_n_go', 'we_chat_pay',
    ];

    private const KOREA_METHODS = [
        'credit', 'debit', 'apple_pay', 'google_pay', 'samsung_pay',
        'kakao_pay', 'naver_pay', 'payco',
    ];

    /** Local methods that should appear among the three visible choices. */
    private const COUNTRY_PRIORITY = [
        'US' => ['credit', 'apple_pay', 'cashapp'],
        'CA' => ['credit', 'debit', 'apple_pay'],
        'IN' => ['upi_intent', 'credit', 'debit'],
        'NL' => ['ideal', 'credit', 'debit'],
        'BE' => ['bancontact_card', 'credit', 'debit'],
        'AT' => ['eps', 'credit', 'debit'],
        'PT' => ['mb_way', 'multibanco', 'credit'],
        'PL' => ['blik', 'przelewy24', 'credit'],
        'IT' => ['satispay', 'credit', 'debit'],
        'GB' => ['credit', 'debit', 'revolut_pay'],
        'BR' => ['pix', 'credit', 'debit'],
        'MX' => ['oxxo', 'credit', 'debit'],
        'KR' => ['samsung_pay', 'kakao_pay', 'credit'],
        'CN' => ['we_chat_pay', 'credit', 'apple_pay'],
        'PH' => ['gcash', 'credit', 'debit'],
        'HK' => ['ali_pay_hk', 'fps', 'credit'],
        'MY' => ['touch_n_go', 'credit', 'debit'],
    ];

    private const AFRICA_COUNTRIES = [
        'AO', 'BF', 'BI', 'BJ', 'BW', 'CD', 'CF', 'CG', 'CI', 'CM', 'CV', 'DJ',
        'DZ', 'EG', 'EH', 'ER', 'ET', 'GA', 'GH', 'GM', 'GN', 'GQ', 'GW', 'KE',
        'KM', 'LR', 'LS', 'LY', 'MA', 'MG', 'ML', 'MR', 'MU', 'MW', 'MZ', 'NA',
        'NE', 'NG', 'RE', 'SC', 'SD', 'SL', 'SN', 'SO', 'SS', 'ST', 'SZ', 'TD',
        'TG', 'TN', 'TZ', 'UG', 'ZA', 'ZM', 'ZW',
    ];

    private const EUROPE_COUNTRIES = [
        'AD', 'AL', 'AT', 'BA', 'BE', 'BG', 'CH', 'CY', 'CZ', 'DE', 'DK', 'EE',
        'ES', 'FI', 'FR', 'GB', 'GR', 'HR', 'HU', 'IE', 'IS', 'IT', 'LI', 'LT',
        'LU', 'LV', 'MC', 'MD', 'ME', 'MK', 'MT', 'NL', 'NO', 'PL', 'PT', 'RO',
        'RS', 'SE', 'SI', 'SK', 'SM', 'UA', 'VA',
    ];

    private const LATAM_COUNTRIES = [
        'AR', 'BO', 'BR', 'CL', 'CO', 'CR', 'DO', 'EC', 'GT', 'HN', 'MX', 'NI',
        'PA', 'PE', 'PY', 'SV', 'UY', 'VE',
    ];

    private const APAC_COUNTRIES = [
        'AU', 'BN', 'CN', 'HK', 'ID', 'JP', 'KH', 'LA', 'MM', 'MY', 'NZ', 'PH',
        'SG', 'TH', 'TW', 'VN',
    ];

    public static function isRwandaOnly(string $method): bool
    {
        return false;
    }

    public static function keys(): array
    {
        return array_keys(self::CATALOG);
    }

    public static function all(): array
    {
        return array_map(
            fn (string $key, array $method): array => ['key' => $key, ...$method],
            array_keys(self::CATALOG),
            array_values(self::CATALOG),
        );
    }

    public static function forGeo(array $geo): array
    {
        $code = strtoupper(trim((string) ($geo['country_code'] ?? '')));
        $country = trim((string) ($geo['country'] ?? ''));
        if (strcasecmp($country, 'Local') === 0) {
            $country = '';
        }

        [$group, $regionLabel, $methods] = self::regionFor($code);

        if ($country !== '' && ! in_array($code, ['US', 'CA', 'RW'], true)) {
            $label = $group === 'international' ? $country : $country.' · '.$regionLabel;
        } else {
            $label = $regionLabel;
        }

        $availableKeys = self::keys();
        $ranked = array_values(array_unique([
            ...(self::COUNTRY_PRIORITY[$code] ?? []),
            ...$methods,
        ]));
        $primaryKeys = array_slice(array_values(array_intersect($ranked, $availableKeys)), 0, 3);
        $otherKeys = array_values(array_diff($availableKeys, $primaryKeys));

        return [
            'code' => $code,
            'country' => $country !== '' ? $country : null,
            'group' => $group,
            'label' => $label,
            'primary' => self::entries($primaryKeys),
            'others' => self::entries($otherKeys),
            'total' => count($availableKeys),
        ];
    }

    private static function entries(array $keys): array
    {
        return array_map(
            fn (string $key): array => ['key' => $key, ...self::CATALOG[$key]],
            $keys,
        );
    }

    private static function regionFor(string $code): array
    {
        return match (true) {
            $code === 'US' => ['usa', 'États-Unis', self::US_METHODS],
            $code === 'CA' => ['canada', 'Canada', self::CANADA_METHODS],
            $code === 'RW' => ['rwanda', 'Rwanda', self::RWANDA_METHODS],
            in_array($code, self::AFRICA_COUNTRIES, true) => ['africa', 'Afrique', self::AFRICA_METHODS],
            in_array($code, self::EUROPE_COUNTRIES, true) => ['europe', 'Europe', self::EUROPE_METHODS],
            $code === 'IN' => ['india', 'Inde', self::INDIA_METHODS],
            in_array($code, self::LATAM_COUNTRIES, true) => ['latam', 'Amérique latine', self::LATAM_METHODS],
            $code === 'KR' => ['korea', 'Corée du Sud', self::KOREA_METHODS],
            in_array($code, self::APAC_COUNTRIES, true) => ['apac', 'Asie-Pacifique', self::APAC_METHODS],
            default => ['international', 'International', self::GLOBAL_METHODS],
        };
    }
}
