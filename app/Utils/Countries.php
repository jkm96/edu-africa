<?php

namespace App\Utils;

/**
 * ISO 3166-1 alpha-2 codes of the African Union member states.
 */
class Countries
{
    public const NAMES = [
        'DZ' => 'Algeria', 'AO' => 'Angola', 'BJ' => 'Benin', 'BW' => 'Botswana', 'BF' => 'Burkina Faso',
        'BI' => 'Burundi', 'CV' => 'Cabo Verde', 'CM' => 'Cameroon', 'CF' => 'Central African Republic',
        'TD' => 'Chad', 'KM' => 'Comoros', 'CG' => 'Congo', 'CD' => 'Democratic Republic of the Congo',
        'CI' => "Côte d'Ivoire", 'DJ' => 'Djibouti', 'EG' => 'Egypt', 'GQ' => 'Equatorial Guinea',
        'ER' => 'Eritrea', 'SZ' => 'Eswatini', 'ET' => 'Ethiopia', 'GA' => 'Gabon', 'GM' => 'Gambia',
        'GH' => 'Ghana', 'GN' => 'Guinea', 'GW' => 'Guinea-Bissau', 'KE' => 'Kenya', 'LS' => 'Lesotho',
        'LR' => 'Liberia', 'LY' => 'Libya', 'MG' => 'Madagascar', 'MW' => 'Malawi', 'ML' => 'Mali',
        'MR' => 'Mauritania', 'MU' => 'Mauritius', 'MA' => 'Morocco', 'MZ' => 'Mozambique', 'NA' => 'Namibia',
        'NE' => 'Niger', 'NG' => 'Nigeria', 'RW' => 'Rwanda', 'ST' => 'Sao Tome and Principe', 'SN' => 'Senegal',
        'SC' => 'Seychelles', 'SL' => 'Sierra Leone', 'SO' => 'Somalia', 'ZA' => 'South Africa',
        'SS' => 'South Sudan', 'SD' => 'Sudan', 'TZ' => 'Tanzania', 'TG' => 'Togo', 'TN' => 'Tunisia',
        'UG' => 'Uganda', 'EH' => 'Western Sahara', 'ZM' => 'Zambia', 'ZW' => 'Zimbabwe',
    ];

    /** Other spellings to recognise when converting old records. */
    private const ALIASES = [
        'cape verde' => 'CV', 'ivory coast' => 'CI', "cote d'ivoire" => 'CI', 'swaziland' => 'SZ',
        'the gambia' => 'GM', 'dr congo' => 'CD', 'drc' => 'CD', 'republic of the congo' => 'CG',
        'são tomé and príncipe' => 'ST', 'united republic of tanzania' => 'TZ',
    ];

    public static function codes(): array
    {
        return array_keys(self::NAMES);
    }

    public static function name(?string $code): ?string
    {
        return self::NAMES[$code] ?? null;
    }

    public static function codeFor(string $value): ?string
    {
        $value = mb_strtolower(trim($value));

        if (isset(self::NAMES[strtoupper($value)])) {
            return strtoupper($value);
        }

        return array_search($value, array_map('mb_strtolower', self::NAMES), true) ?: (self::ALIASES[$value] ?? null);
    }

    /**
     * Codes of the countries whose name contains the text.
     */
    public static function matching(string $text): array
    {
        return array_keys(array_filter(self::NAMES, fn ($name) => mb_stripos($name, $text) !== false));
    }
}
