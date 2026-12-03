<?php

namespace App\Services\Workflow;

use App\Enums\WorkflowStatus;
use App\Models\User;
use App\Models\Workflow;
use App\Services\Drafting\DrafterUnavailableException;
use App\Services\Drafting\WorkflowDrafter;
use Illuminate\Support\Facades\DB;

/**
 * Turns a plain-language request into a stored draft: the workflow row, its
 * steps in order, and the phrases the parser could not place.
 */
final class DraftService
{
    public function __construct(private readonly WorkflowDrafter $drafter) {}

    /**
     * @throws DrafterUnavailableException
     */
    public function create(User $user, string $request): Workflow
    {
        $proposal = $this->drafter->draft($request);
        $threshold = (float) config('workflows.confidence.low', 0.6);

        return DB::transaction(function () use ($user, $request, $proposal, $threshold) {
            $workflow = $user->workflows()->create([
                'name' => mb_substr($proposal->name, 0, 120),
                'trigger_kind' => $proposal->triggerKind,
                'trigger_label' => mb_substr($proposal->triggerLabel, 0, 160),
                'source_text' => $request,
                'language' => $proposal->language,
                'parser' => $proposal->parser,
                'status' => WorkflowStatus::Draft,
                'confidence' => $proposal->confidence,
                'notes' => $proposal->warnings,
            ]);

            $position = 1;

            foreach ($proposal->steps as $step) {
                $workflow->steps()->create([
                    'position' => $position++,
                    'type' => $step->type,
                    'title' => mb_substr($step->title, 0, 160),
                    'config' => $step->config,
                    'confidence' => $step->confidence,
                    'needs_review' => $step->confidence < $threshold,
                    'review_note' => $step->reviewNote,
                    'source_text' => $step->sourceText,
                ]);
            }

            foreach ($proposal->unparsed as $span) {
                $workflow->unparsedSpans()->create([
                    'text' => mb_substr($span->text, 0, 500),
                    'reason' => $span->reason,
                    'position' => $span->position + 1,
                ]);
            }

            return $workflow->load('steps', 'unparsedSpans');
        });
    }
}
