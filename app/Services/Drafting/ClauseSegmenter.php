<?php

namespace App\Services\Drafting;

/**
 * Splits a request into clauses at commas, semicolons, sentence ends and the
 * sequencing words people use in both languages ("then", "بعد كده", "ثم").
 * Offsets are kept so the original wording can be quoted back to the user.
 */
final class ClauseSegmenter
{
    private const SEPARATORS = '/(?:\s*(?<!\d)[،؛;,](?!\d)\s*(?:و\s+|and\s+)?|\s+(?:and\s+then|then|after\s+that|وبعدين|وبعد\s+كده|وبعد\s+كدا|بعد\s+كده|بعد\s+كدا|بعدها|ثم)\s+|\s*\.\s+)/iu';

    private const LEADING_CONNECTORS = '/^(?:and|then|also|و|ثم)\s+/iu';

    /**
     * @return array<int, array{text:string, offset:int}>
     */
    public function segment(string $text): array
    {
        $parts = preg_split(self::SEPARATORS, $text, -1, PREG_SPLIT_OFFSET_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];

        $segments = [];
        foreach ($parts as [$part, $offset]) {
            $trimmed = trim($part);
            if ($trimmed === '') {
                continue;
            }

            $leading = strlen($part) - strlen(ltrim($part));
            $offset += $leading;

            if (preg_match(self::LEADING_CONNECTORS, $trimmed, $match) === 1) {
                $offset += strlen($match[0]);
                $trimmed = trim(mb_substr($trimmed, mb_strlen(rtrim($match[0]))));
            }

            if ($trimmed !== '') {
                $segments[] = ['text' => $trimmed, 'offset' => $offset];
            }
        }

        return $segments === [] ? [['text' => trim($text), 'offset' => 0]] : $segments;
    }
}
