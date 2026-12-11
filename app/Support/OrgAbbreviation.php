<?php

namespace App\Support;

/**
 * Short display code for a department/division name, e.g. "DEPT-INFRA2"
 * instead of the raw code an employee source sends, which means nothing to a
 * human reading the user's profile.
 *
 * Display-only. Never write this back to kode_departemen/kode_divisi: those
 * columns keep whatever raw code the import gave them (or null), because the
 * Edit tab's text input reads the same value this class formats for the
 * read-only Detail tab.
 *
 * The code is derived from the name alone (see derive()), so no organisation
 * specific names are stored here.
 */
class OrgAbbreviation
{
    private const STRIP_PREFIXES = ['departemen', 'dept.', 'dept', 'divisi', 'div.', 'div', 'pt', 'kantor'];

    private const ROMAN_SUFFIX = ['III' => '3', 'II' => '2', 'I' => '1'];

    /** ":prefix-:code" (e.g. "DEPT-INFRA2"), or null when there's no name to work from. */
    public static function withPrefix(?string $name, string $prefix): ?string
    {
        $code = self::code($name);

        return $code === null ? null : "{$prefix}-{$code}";
    }

    public static function code(?string $name): ?string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }

        return self::derive($name);
    }

    /**
     * Strips a leading category word, folds a trailing roman numeral into a
     * digit suffix on the previous word ("Infrastruktur II" -> "INFRA2"), and
     * otherwise takes initials for a multi-word name or a short truncation
     * for a single word. Approximate by nature — applies to every name.
     */
    private static function derive(string $name): string
    {
        $words = preg_split('/\s+/', $name) ?: [];

        if ($words !== [] && in_array(mb_strtolower(rtrim($words[0], '.')), self::STRIP_PREFIXES, true)) {
            array_shift($words);
        }

        if ($words === []) {
            return mb_strtoupper(mb_substr($name, 0, 5));
        }

        $lastWord = end($words);
        $romanDigit = self::ROMAN_SUFFIX[mb_strtoupper($lastWord)] ?? null;

        if ($romanDigit !== null && count($words) > 1) {
            array_pop($words);

            return mb_strtoupper(mb_substr(end($words), 0, 5)).$romanDigit;
        }

        if (count($words) === 1) {
            return mb_strtoupper(mb_substr($lastWord, 0, 6));
        }

        // Multi-word, no numeral — initials read better than truncating the
        // last word alone for a name like "Energi & Industrial".
        $initials = implode('', array_map(
            fn (string $w) => mb_strtoupper(mb_substr($w, 0, 1)),
            array_filter($words, fn (string $w) => $w !== '&'),
        ));

        return $initials !== '' ? $initials : mb_strtoupper(mb_substr($lastWord, 0, 5));
    }
}
