<?php

namespace App\Services\Drafting;

use App\Enums\StepType;

final class ProposedStep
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
        public readonly string $sourceText,
    ) {}

    public function needsReview(float $threshold): bool
    {
        return $this->reviewNote !== null || $this->confidence < $threshold;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'title' => $this->title,
            'config' => $this->config,
            'confidence' => round($this->confidence, 3),
            'review_note' => $this->reviewNote,
            'source_text' => $this->sourceText,
        ];
    }
}
