<?php

namespace App\Support;

class CountryCurrency
{
    private const MAP = [
        'AE' => 'AED', 'AF' => 'AFN', 'AL' => 'ALL', 'AM' => 'AMD', 'AO' => 'AOA', 'AR' => 'ARS',
        'AU' => 'AUD', 'AZ' => 'AZN', 'BA' => 'BAM', 'BD' => 'BDT', 'BG' => 'BGN', 'BH' => 'BHD',
        'BI' => 'BIF', 'BN' => 'BND', 'BO' => 'BOB', 'BR' => 'BRL', 'BW' => 'BWP', 'BY' => 'BYN',
        'BZ' => 'BZD', 'CA' => 'CAD', 'CD' => 'CDF', 'CH' => 'CHF', 'CL' => 'CLP', 'CN' => 'CNY',
        'CO' => 'COP', 'CR' => 'CRC', 'CV' => 'CVE', 'CZ' => 'CZK', 'DJ' => 'DJF', 'DK' => 'DKK',
        'DO' => 'DOP', 'DZ' => 'DZD', 'EG' => 'EGP', 'ET' => 'ETB', 'GB' => 'GBP', 'GE' => 'GEL',
        'GH' => 'GHS', 'GM' => 'GMD', 'GN' => 'GNF', 'GT' => 'GTQ', 'HK' => 'HKD', 'HN' => 'HNL',
        'HT' => 'HTG', 'HU' => 'HUF', 'ID' => 'IDR', 'IL' => 'ILS', 'IN' => 'INR', 'IQ' => 'IQD',
        'IS' => 'ISK', 'JM' => 'JMD', 'JO' => 'JOD', 'JP' => 'JPY', 'KE' => 'KES', 'KG' => 'KGS',
        'KH' => 'KHR', 'KM' => 'KMF', 'KR' => 'KRW', 'KW' => 'KWD', 'KZ' => 'KZT', 'LA' => 'LAK',
        'LB' => 'LBP', 'LK' => 'LKR', 'LR' => 'LRD', 'LS' => 'LSL', 'LY' => 'LYD', 'MA' => 'MAD',
        'MD' => 'MDL', 'MG' => 'MGA', 'MK' => 'MKD', 'MM' => 'MMK', 'MN' => 'MNT', 'MO' => 'MOP',
        'MR' => 'MRU', 'MU' => 'MUR', 'MV' => 'MVR', 'MW' => 'MWK', 'MX' => 'MXN', 'MY' => 'MYR',
        'MZ' => 'MZN', 'NA' => 'NAD', 'NG' => 'NGN', 'NI' => 'NIO', 'NO' => 'NOK', 'NP' => 'NPR',
        'NZ' => 'NZD', 'OM' => 'OMR', 'PA' => 'PAB', 'PE' => 'PEN', 'PG' => 'PGK', 'PH' => 'PHP',
        'PK' => 'PKR', 'PL' => 'PLN', 'PY' => 'PYG', 'QA' => 'QAR', 'RO' => 'RON', 'RS' => 'RSD',
        'RW' => 'RWF', 'SA' => 'SAR', 'SB' => 'SBD', 'SC' => 'SCR', 'SD' => 'SDG', 'SE' => 'SEK',
        'SG' => 'SGD', 'SL' => 'SLE', 'SO' => 'SOS', 'SR' => 'SRD', 'SS' => 'SSP', 'SZ' => 'SZL',
        'TH' => 'THB', 'TJ' => 'TJS', 'TN' => 'TND', 'TR' => 'TRY', 'TT' => 'TTD', 'TW' => 'TWD',
        'TZ' => 'TZS', 'UA' => 'UAH', 'UG' => 'UGX', 'US' => 'USD', 'UY' => 'UYU', 'UZ' => 'UZS',
        'VN' => 'VND', 'YE' => 'YER', 'ZA' => 'ZAR', 'ZM' => 'ZMW',
        'AT' => 'EUR', 'BE' => 'EUR', 'CY' => 'EUR', 'DE' => 'EUR', 'EE' => 'EUR', 'ES' => 'EUR',
        'FI' => 'EUR', 'FR' => 'EUR', 'GR' => 'EUR', 'HR' => 'EUR', 'IE' => 'EUR', 'IT' => 'EUR',
        'LT' => 'EUR', 'LU' => 'EUR', 'LV' => 'EUR', 'MT' => 'EUR', 'NL' => 'EUR', 'PT' => 'EUR',
        'SI' => 'EUR', 'SK' => 'EUR', 'AD' => 'EUR', 'MC' => 'EUR', 'ME' => 'EUR', 'SM' => 'EUR',
        'VA' => 'EUR', 'XK' => 'EUR',
        'BF' => 'XOF', 'BJ' => 'XOF', 'CI' => 'XOF', 'GW' => 'XOF', 'ML' => 'XOF', 'NE' => 'XOF',
        'SN' => 'XOF', 'TG' => 'XOF',
        'CM' => 'XAF', 'CF' => 'XAF', 'CG' => 'XAF', 'GA' => 'XAF', 'GQ' => 'XAF', 'TD' => 'XAF',
    ];

    public static function forCountry(?string $countryCode): ?string
    {
        $code = strtoupper(trim((string) $countryCode));

        return self::MAP[$code] ?? null;
    }
}
