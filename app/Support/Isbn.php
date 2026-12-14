<?php

namespace App\Support;

/**
 * ISBN helpers: normalization, check-digit validation and the registration
 * group that tells us which national ISBN agency issued the number.
 *
 * ISBNs are assigned by national agencies (in the Philippines, the National
 * Library), so the prefix is meaningful: 978-971-… is a Philippine ISBN.
 * The group table below maps the well-known registration groups; unknown
 * groups fall back to the International ISBN Agency.
 */
class Isbn
{
    /**
     * Registration group => [country or language area, issuing agency].
     * Longest prefix wins, which is how the official range tables work.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const GROUPS = [
        '0' => ['English-language group', 'ISBN International / national agencies'],
        '1' => ['English-language group', 'ISBN International / national agencies'],
        '2' => ['French-language group', 'ISBN International / national agencies'],
        '3' => ['German-language group', 'ISBN International / national agencies'],
        '4' => ['Japan', 'Japan ISBN Agency'],
        '5' => ['Russian-language group', 'ISBN International / national agencies'],
        '7' => ['China', 'China ISBN Agency'],
        '80' => ['Czechia / Slovakia', 'Czech and Slovak ISBN agencies'],
        '81' => ['India', 'National Library of India'],
        '82' => ['Norway', 'National Library of Norway'],
        '83' => ['Poland', 'National Library of Poland'],
        '84' => ['Spain', 'Spanish ISBN Agency'],
        '85' => ['Brazil', 'Brazilian ISBN Agency'],
        '86' => ['Serbia', 'National Library of Serbia'],
        '87' => ['Denmark', 'Danish ISBN Agency'],
        '88' => ['Italy', 'Italian ISBN Agency'],
        '89' => ['Korea', 'Korean ISBN Agency'],
        '90' => ['Netherlands / Belgium', 'Dutch ISBN Agency'],
        '91' => ['Sweden', 'National Library of Sweden'],
        '92' => ['International organisations', 'ISBN International'],
        '93' => ['India', 'National Library of India'],
        '94' => ['Netherlands', 'Dutch ISBN Agency'],
        '95' => ['Argentina', 'Argentine ISBN Agency'],
        '950' => ['Argentina', 'Argentine ISBN Agency'],
        '951' => ['Finland', 'National Library of Finland'],
        '952' => ['Finland', 'National Library of Finland'],
        '953' => ['Croatia', 'National and University Library in Zagreb'],
        '954' => ['Bulgaria', 'National Library of Bulgaria'],
        '955' => ['Sri Lanka', 'National Library of Sri Lanka'],
        '956' => ['Chile', 'Chilean ISBN Agency'],
        '957' => ['Taiwan', 'National Central Library of Taiwan'],
        '958' => ['Colombia', 'Colombian ISBN Agency'],
        '959' => ['Cuba', 'Cuban ISBN Agency'],
        '960' => ['Greece', 'Greek ISBN Agency'],
        '961' => ['Slovenia', 'National and University Library of Slovenia'],
        '962' => ['Hong Kong', 'Hong Kong ISBN Agency'],
        '963' => ['Hungary', 'National Széchényi Library'],
        '964' => ['Iran', 'National Library of Iran'],
        '965' => ['Israel', 'National Library of Israel'],
        '966' => ['Ukraine', 'Ukrainian ISBN Agency'],
        '967' => ['Malaysia', 'National Library of Malaysia'],
        '968' => ['Mexico', 'Mexican ISBN Agency'],
        '969' => ['Pakistan', 'National Library of Pakistan'],
        '970' => ['Mexico', 'Mexican ISBN Agency'],
        '971' => ['Philippines', 'National Library of the Philippines'],
        '972' => ['Portugal', 'Portuguese ISBN Agency'],
        '973' => ['Romania', 'National Library of Romania'],
        '974' => ['Thailand', 'National Library of Thailand'],
        '975' => ['Turkey', 'Turkish ISBN Agency'],
        '976' => ['Caribbean Community', 'CARICOM ISBN Agency'],
        '977' => ['Egypt', 'Egyptian ISBN Agency'],
        '978' => ['Nigeria', 'National Library of Nigeria'],
        '979' => ['Indonesia', 'National Library of Indonesia'],
        '980' => ['Venezuela', 'Venezuelan ISBN Agency'],
        '981' => ['Singapore', 'National Library Board of Singapore'],
        '982' => ['South Pacific', 'South Pacific ISBN Agency'],
        '983' => ['Malaysia', 'National Library of Malaysia'],
        '984' => ['Bangladesh', 'National Library of Bangladesh'],
        '985' => ['Belarus', 'National Library of Belarus'],
        '986' => ['Taiwan', 'National Central Library of Taiwan'],
        '987' => ['Argentina', 'Argentine ISBN Agency'],
        '988' => ['Hong Kong', 'Hong Kong ISBN Agency'],
        '989' => ['Portugal', 'Portuguese ISBN Agency'],
    ];

    /** Strip the punctuation people type, keeping digits and a trailing X. */
    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $clean = preg_replace('/[^0-9Xx]/', '', $value);

        return $clean === '' ? null : strtoupper($clean);
    }

    /**
     * Normalize only values that really are ISBNs, so existing local catalog
     * codes (e.g. "ISBN-3DTIME01") are stored exactly as the librarian typed
     * them instead of being mangled into digits.
     */
    public static function sanitize(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        if ($trimmed === '') {
            return null;
        }

        $stripped = preg_replace('/[\s-]/', '', $trimmed);

        return self::looksLikeIsbn($stripped) ? strtoupper($stripped) : $trimmed;
    }

    /** True when the value is shaped like an ISBN-10 or ISBN-13. */
    public static function looksLikeIsbn(?string $value): bool
    {
        $value = self::normalize($value);

        return $value !== null
            && preg_match('/^(\d{13}|\d{9}[\dX])$/', $value) === 1;
    }

    public static function isValid(?string $value): bool
    {
        $value = self::normalize($value);

        if ($value === null) {
            return false;
        }

        return strlen($value) === 13
            ? self::isValidIsbn13($value)
            : (strlen($value) === 10 && self::isValidIsbn10($value));
    }

    private static function isValidIsbn13(string $value): bool
    {
        if (! ctype_digit($value)) {
            return false;
        }

        $sum = 0;

        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $value[$i] * ($i % 2 === 0 ? 1 : 3);
        }

        return (10 - ($sum % 10)) % 10 === (int) $value[12];
    }

    private static function isValidIsbn10(string $value): bool
    {
        $sum = 0;

        for ($i = 0; $i < 10; $i++) {
            $char = $value[$i];
            $digit = $char === 'X' ? 10 : (int) $char;

            if ($char !== 'X' && ! ctype_digit($char)) {
                return false;
            }

            $sum += $digit * (10 - $i);
        }

        return $sum % 11 === 0;
    }

    /** Convert an ISBN-10 to its 978-prefixed ISBN-13 form. */
    public static function toIsbn13(?string $value): ?string
    {
        $value = self::normalize($value);

        if ($value === null || strlen($value) !== 10 || ! self::isValidIsbn10($value)) {
            return null;
        }

        $body = '978'.substr($value, 0, 9);
        $sum = 0;

        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $body[$i] * ($i % 2 === 0 ? 1 : 3);
        }

        return $body.((10 - ($sum % 10)) % 10);
    }

    /**
     * Registration group details for a valid ISBN, or null when the number
     * is not shaped like an ISBN.
     *
     * @return array{group: string, prefix: string, country: string, agency: string}|null
     */
    public static function registration(?string $value): ?array
    {
        $value = self::normalize($value);

        if ($value === null) {
            return null;
        }

        if (strlen($value) === 10) {
            $value = self::toIsbn13($value);
        }

        if ($value === null || strlen($value) !== 13) {
            return null;
        }

        $prefix = substr($value, 0, 3);
        $rest = substr($value, 3, 5);
        $group = null;

        for ($length = 5; $length >= 1; $length--) {
            $candidate = substr($rest, 0, $length);

            if (isset(self::GROUPS[$candidate])) {
                $group = $candidate;

                break;
            }
        }

        if ($group === null) {
            return [
                'group' => substr($rest, 0, 2),
                'prefix' => $prefix,
                'country' => 'Unassigned or unknown group',
                'agency' => 'International ISBN Agency',
            ];
        }

        [$country, $agency] = self::GROUPS[$group];

        return [
            'group' => $group,
            'prefix' => $prefix,
            'country' => $country,
            'agency' => $agency,
        ];
    }

    /** Country/area of registration, e.g. "Philippines". */
    public static function country(?string $value): ?string
    {
        return self::registration($value)['country'] ?? null;
    }
}
