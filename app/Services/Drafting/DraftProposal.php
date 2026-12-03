<?php

namespace App\Services\Drafting;

use App\Enums\TriggerKind;

final class DraftProposal
{
    /**
     * @param  array<int, ProposedStep>  $steps
     * @param  array<int, UnparsedSpan>  $unparsed
     * @param  array<int, string>  $warnings
     */
    public function __construct(
        public readonly string $name,
        public readonly TriggerKind $triggerKind,
        public readonly string $triggerLabel,
        public readonly array $steps,
        public readonly array $unparsed,
        public readonly array $warnings,
        public readonly float $confidence,
        public readonly string $language,
        public readonly string $parser,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'trigger_kind' => $this->triggerKind->value,
            'trigger_label' => $this->triggerLabel,
            'language' => $this->language,
            'parser' => $this->parser,
            'confidence' => round($this->confidence, 3),
            'warnings' => $this->warnings,
            'steps' => array_map(fn (ProposedStep $step) => $step->toArray(), $this->steps),
            'unparsed' => array_map(fn (UnparsedSpan $span) => $span->toArray(), $this->unparsed),
        ];
    }
}
