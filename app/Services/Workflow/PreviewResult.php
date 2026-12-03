<?php

namespace App\Services\Workflow;

use Carbon\CarbonInterface;

final class PreviewResult
{
    /**
     * @param  array<int, array<string, mixed>>  $trace
     * @param  array<string, mixed>  $summary
     * @param  array<string, mixed>  $input
     */
    public function __construct(
        public readonly array $trace,
        public readonly array $summary,
        public readonly array $input,
        public readonly CarbonInterface $startedAt,
        public readonly CarbonInterface $finishedAt,
    ) {}

    public function stoppedAt(): ?int
    {
        return $this->summary['stopped_at'] ?? null;
    }

    public function verdict(): string
    {
        return $this->summary['verdict'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'trace' => $this->trace,
            'summary' => $this->summary,
            'input' => $this->input,
            'started_at' => $this->startedAt->toIso8601String(),
            'finished_at' => $this->finishedAt->toIso8601String(),
        ];
    }
}
