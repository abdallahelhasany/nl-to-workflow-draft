<?php

namespace App\Services\Drafting;

use App\Enums\StepType;

/**
 * Internal value object: one recognised action inside a clause, with the token
 * range it consumed so overlapping matches can be resolved.
 */
final class StepMatch
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        public readonly StepType $type,
        public readonly string $title,
        public readonly array $config,
        public readonly float $confidence,
        public readonly ?string $reviewNote,
        public readonly int $from,
        public readonly int $to,
        public readonly int $priority,
        public readonly ?int $sourceFrom = null,
        public readonly ?int $sourceTo = null,
    ) {}

    public function sourceStart(): int
    {
        return $this->sourceFrom ?? $this->from;
    }

    public function sourceEnd(): int
    {
        return $this->sourceTo ?? $this->to;
    }
}
