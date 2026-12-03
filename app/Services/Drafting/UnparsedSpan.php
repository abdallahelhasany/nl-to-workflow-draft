<?php

namespace App\Services\Drafting;

final class UnparsedSpan
{
    public function __construct(
        public readonly string $text,
        public readonly string $reason,
        public readonly int $position,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'text' => $this->text,
            'reason' => $this->reason,
            'position' => $this->position,
        ];
    }
}
