<?php

namespace App\Services\Drafting;

interface WorkflowDrafter
{
    /**
     * Turn a plain-language request (Arabic, English or mixed) into a draft.
     *
     * @throws DrafterUnavailableException when the configured driver cannot answer
     */
    public function draft(string $request): DraftProposal;

    /**
     * Short identifier stored with the workflow, e.g. "local" or "openai-http".
     */
    public function name(): string;
}
