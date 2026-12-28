<?php

namespace App\Support;

class CheckoutPaymentMethods
{
    private const LABELS = [
        'credit' => 'Cartes bancaires (Visa, Mastercard, Amex, Discover, JCB, UnionPay, RuPay)',
        'debit' => 'Cartes de débit',
        'apple_pay' => 'Apple Pay',
        'google_pay' => 'Google Pay',
        'stripe_link' => 'Link',
        'amazon_pay' => 'Amazon Pay',
        'cashapp' => 'Cash App Pay',
        'ach' => 'ACH Direct Debit',
        'klarna' => 'Klarna',
        'afterpay_clearpay' => 'Afterpay',
        'interac' => 'Interac',
        'momo' => 'Mobile Money (MoMo)',
        'momo_atm' => 'MoMo ATM',
        'mobile_pay' => 'Mobile Pay',
        'eft' => 'EFT',
        'instant_bank_transfer' => 'Virement bancaire instantané',
        'mifinity' => 'Mifinity',
        'upi_intent' => 'UPI',
        'ideal' => 'iDEAL | Wero',
        'bancontact_card' => 'Bancontact',
        'eps' => 'EPS',
        'multibanco' => 'Multibanco',
        'blik' => 'BLIK',
        'przelewy24' => 'Przelewy24',
        'mb_way' => 'MB WAY',
        'oxxo' => 'OXXO',
        'samsung_pay' => 'Samsung Pay',
        'sepa' => 'Virements SEPA',
        'satispay' => 'Satispay',
        'payco' => 'PAYCO',
        'naver_pay' => 'Naver Pay',
        'kakao_pay' => 'Kakao Pay',
        'revolut_pay' => 'RevolutPay',
        'billie' => 'Billie',
        'pix' => 'Pix',
        'we_chat_pay' => 'WeChat Pay',
        'gcash' => 'GCash',
        'ali_pay_hk' => 'Alipay HK',
        'fps' => 'FPS',
        'touch_n_go' => "Touch 'n Go",
    ];

    private const GLOBAL_METHODS = [
        'credit', 'debit', 'apple_pay', 'google_pay', 'stripe_link', 'amazon_pay',
    ];

    private const US_METHODS = [
        'credit', 'debit', 'apple_pay', 'google_pay', 'stripe_link',
        'cashapp', 'ach', 'klarna', 'afterpay_clearpay', 'amazon_pay',
    ];

    private const CANADA_METHODS = [
        'credit', 'debit', 'interac', 'apple_pay', 'google_pay', 'stripe_link',
    ];

    private const AFRICA_METHODS = [
        'credit', 'debit', 'apple_pay', 'google_pay', 'stripe_link',
        'momo', 'momo_atm', 'mobile_pay', 'instant_bank_transfer', 'eft', 'mifinity',
    ];

    private const RWANDA_METHODS = [
        'credit', 'debit', 'apple_pay', 'google_pay', 'stripe_link',
        'momo', 'mobile_pay', 'instant_bank_transfer', 'eft',
    ];

    private const EUROPE_METHODS = [
        'credit', 'debit', 'apple_pay', 'google_pay', 'stripe_link',
        'sepa', 'ideal', 'bancontact_card', 'eps', 'multibanco', 'mb_way',
        'blik', 'przelewy24', 'satispay', 'revolut_pay', 'billie',
    ];

    private const INDIA_METHODS = [
        'credit', 'debit', 'upi_intent', 'apple_pay',
    ];

    private const LATAM_METHODS = [
        'credit', 'debit', 'pix', 'oxxo', 'apple_pay', 'google_pay',
    ];

    private const APAC_METHODS = [
        'credit', 'debit', 'apple_pay', 'google_pay', 'gcash', 'ali_pay_hk',
        'fps', 'touch_n_go', 'we_chat_pay',
    ];

    private const KOREA_METHODS = [
        'credit', 'debit', 'samsung_pay', 'kakao_pay', 'naver_pay', 'payco',
        'apple_pay', 'google_pay',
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

        $primaryKeys = array_values(array_intersect(array_unique($methods), array_keys(self::LABELS)));
        $otherKeys = array_values(array_diff(array_keys(self::LABELS), $primaryKeys));

        return [
            'code' => $code,
            'country' => $country !== '' ? $country : null,
            'group' => $group,
            'label' => $label,
            'primary' => array_map(fn (string $key): string => self::LABELS[$key], $primaryKeys),
            'others' => array_map(fn (string $key): string => self::LABELS[$key], $otherKeys),
        ];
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
