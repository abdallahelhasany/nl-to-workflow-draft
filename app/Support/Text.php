<?php

namespace App\Support;

/**
 * Small, dependency-free text helpers shared by the rule-based drafter.
 *
 * Arabic is normalised before matching (hamza forms, taa marbuta, alef maqsura,
 * diacritics and Arabic-Indic digits) so that the lexicon only has to list one
 * spelling of each word.
 */
final class Text
{
    private const ARABIC_DIACRITICS = '/[\x{064B}-\x{0652}\x{0670}\x{06D6}-\x{06ED}]/u';

    private const DIGIT_MAP = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ];

    private const LETTER_MAP = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ٲ' => 'ا',
        'ة' => 'ه', 'ى' => 'ي', 'ئ' => 'ي', 'ؤ' => 'و', 'ـ' => '',
    ];

    public static function normalise(string $value): string
    {
        $value = preg_replace(self::ARABIC_DIACRITICS, '', $value) ?? $value;
        $value = strtr($value, self::DIGIT_MAP);
        $value = strtr($value, self::LETTER_MAP);
        $value = mb_strtolower($value, 'UTF-8');

        return trim($value);
    }

    /**
     * Split a clause into words with their byte offset in the original string,
     * so reported spans keep the user's exact text.
     *
     * @return array<int, array{raw:string,norm:string,offset:int,length:int}>
     */
    public static function tokens(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}_]+(?:[.,]\p{N}+)*/u', $text, $matches, PREG_OFFSET_CAPTURE);

        $tokens = [];
        foreach ($matches[0] as [$raw, $offset]) {
            $tokens[] = [
                'raw' => $raw,
                'norm' => self::normalise($raw),
                'offset' => $offset,
                'length' => strlen($raw),
            ];
        }

        return $tokens;
    }

    public static function detectLanguage(string $text): string
    {
        $arabic = preg_match_all('/[\x{0600}-\x{06FF}]/u', $text);
        $latin = preg_match_all('/[A-Za-z]/', $text);

        if ($arabic === 0 && $latin === 0) {
            return 'en';
        }

        if ($arabic > 0 && $latin > 0) {
            return $arabic >= $latin ? 'ar' : 'en';
        }

        return $arabic > 0 ? 'ar' : 'en';
    }

    /**
     * Turn a token such as "5,000", "٥٠٠٠", "12.5" or "5k" into a number.
     */
    public static function toNumber(string $token): ?float
    {
        $token = str_replace(',', '', self::normalise($token));

        if (preg_match('/^(\d+(?:\.\d+)?)(k|m|thousand|million|الف|مليون)?$/u', $token, $m) === 1) {
            $value = (float) $m[1];
            $suffix = $m[2] ?? '';

            return match ($suffix) {
                'k', 'thousand', 'الف' => $value * 1000,
                'm', 'million', 'مليون' => $value * 1_000_000,
                default => $value,
            };
        }

        return null;
    }

    /**
     * Match a normalised token against a lexicon keyword. Arabic attaches
     * prepositions and pronouns to words ("ابعتله", "وبعد"), so longer
     * keywords also match as a prefix or an infix.
     */
    public static function matches(string $token, string $keyword): bool
    {
        if ($token === $keyword) {
            return true;
        }

        $bare = preg_replace('/^ال/u', '', $keyword) ?? $keyword;

        if (mb_strlen($keyword) >= 3 && str_starts_with($token, $keyword)) {
            return true;
        }

        foreach (self::stems($token) as $stem) {
            foreach ([$keyword, $bare] as $candidate) {
                if ($stem === $candidate) {
                    return true;
                }

                if (mb_strlen($candidate) >= 3 && str_starts_with($stem, $candidate)) {
                    return true;
                }
            }
        }

        return mb_strlen($keyword) >= 4 && str_contains($token, $keyword);
    }

    /**
     * Arabic glues conjunctions and prepositions to the front of a word:
     * "وبعد" = و + بعد, "بالفاتورة" = ب + ال + فاتورة, "للعميل" = ل + ال + عميل.
     * This returns the token with those prefixes peeled off.
     *
     * @return array<int, string>
     */
    private static function stems(string $token): array
    {
        $stems = [];

        if (preg_match('/^لل(.+)$/u', $token, $m) === 1) {
            $stems[] = $m[1];
        }

        $stripped = $token;
        if (preg_match('/^[وبلكف](.+)$/u', $stripped, $m) === 1) {
            $stripped = $m[1];
            $stems[] = $stripped;
        }

        if (preg_match('/^ال(.+)$/u', $stripped, $m) === 1) {
            $stems[] = $m[1];
        }

        return $stems;
    }
}
