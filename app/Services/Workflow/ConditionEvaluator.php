<?php

namespace App\Services\Workflow;

use App\Support\Text;

/**
 * Evaluates one condition step against a sample input.
 *
 * Numeric fields (amount, quantity, days_waiting) compare numerically, the
 * requester role compares as normalised text. A field the input does not carry
 * is "unknown", never "false": the preview says so instead of guessing.
 */
final class ConditionEvaluator
{
    public const MATCHED = 'matched';

    public const NOT_MATCHED = 'not_matched';

    public const UNKNOWN = 'unknown';

    private const NUMERIC_FIELDS = ['amount', 'quantity', 'days_waiting'];

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $input
     */
    public function evaluate(array $config, array $input): string
    {
        $field = $config['field'] ?? 'amount';
        $operator = $config['operator'] ?? 'gt';
        $expected = $config['value'] ?? null;

        $actual = $input[$field] ?? null;

        if ($actual === null || $actual === '' || $expected === null || $expected === '') {
            return self::UNKNOWN;
        }

        if (in_array($field, self::NUMERIC_FIELDS, true)) {
            if (! is_numeric($actual) || ! is_numeric($expected)) {
                return self::UNKNOWN;
            }

            return $this->compare((float) $actual, (float) $expected, $operator);
        }

        return $this->compareText(Text::normalise((string) $actual), Text::normalise((string) $expected), $operator);
    }

    private function compare(float $actual, float $expected, string $operator): string
    {
        $result = match ($operator) {
            'gt' => $actual > $expected,
            'gte' => $actual >= $expected,
            'lt' => $actual < $expected,
            'lte' => $actual <= $expected,
            'eq' => abs($actual - $expected) < 0.00001,
            'neq' => abs($actual - $expected) >= 0.00001,
            default => null,
        };

        return $result === null ? self::UNKNOWN : ($result ? self::MATCHED : self::NOT_MATCHED);
    }

    private function compareText(string $actual, string $expected, string $operator): string
    {
        return match ($operator) {
            'eq' => $actual === $expected ? self::MATCHED : self::NOT_MATCHED,
            'neq' => $actual !== $expected ? self::MATCHED : self::NOT_MATCHED,
            default => self::UNKNOWN,
        };
    }
}
