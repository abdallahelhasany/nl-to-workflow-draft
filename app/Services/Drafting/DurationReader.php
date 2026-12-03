<?php

namespace App\Services\Drafting;

use App\Support\Text;

/**
 * Reads "after two days", "بعد يومين", "in 24 hours" or "within a week" into a
 * number and a unit. Dual Arabic forms (يومين, ساعتين) carry the number themselves.
 */
final class DurationReader
{
    private const DUAL_FORMS = ['يومين', 'ساعتين', 'دقيقتين', 'اسبوعين', 'شهرين'];

    public function __construct(private readonly Lexicon $lexicon) {}

    /**
     * @param  array<int, array{norm:string}>  $tokens
     * @return array{amount:int, unit:string, from:int, to:int}|null
     */
    public function readAt(array $tokens, int $index): ?array
    {
        $limit = min(count($tokens) - 1, $index + 2);

        for ($i = max(0, $index); $i <= $limit; $i++) {
            $unit = $this->lexicon->unitFor($tokens[$i]['norm']);

            if ($unit === null) {
                continue;
            }

            if (in_array($tokens[$i]['norm'], self::DUAL_FORMS, true)) {
                return ['amount' => 2, 'unit' => $unit, 'from' => $i, 'to' => $i];
            }

            if ($i > 0) {
                $amount = $this->numberAt($tokens, $i - 1);

                if ($amount !== null) {
                    return ['amount' => $amount, 'unit' => $unit, 'from' => $i - 1, 'to' => $i];
                }
            }

            return ['amount' => 1, 'unit' => $unit, 'from' => $i, 'to' => $i];
        }

        return null;
    }

    /**
     * @param  array<int, array{norm:string}>  $tokens
     */
    private function numberAt(array $tokens, int $index): ?int
    {
        if (! isset($tokens[$index])) {
            return null;
        }

        $numeric = Text::toNumber($tokens[$index]['norm']);

        if ($numeric !== null) {
            return (int) $numeric;
        }

        return $this->lexicon->numberWordFor($tokens[$index]['norm']);
    }
}
