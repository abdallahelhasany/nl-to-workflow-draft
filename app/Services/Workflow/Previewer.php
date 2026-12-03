<?php

namespace App\Services\Workflow;

use App\Enums\StepType;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Walks a workflow with a sample input and explains what would happen.
 *
 * Conditions guard the steps after them: a condition that does not match stops
 * the flow, and the remaining steps are reported as not reached. That is the
 * behaviour the editor promises, so it is also what the preview shows.
 */
final class Previewer
{
    public function __construct(private readonly ConditionEvaluator $conditions) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function preview(Workflow $workflow, array $input, ?CarbonInterface $now = null): PreviewResult
    {
        $workflow->loadMissing('steps');

        $startedAt = $now ? Carbon::instance($now) : Carbon::now();
        $clock = $startedAt->copy();
        $trace = [];
        $stoppedAt = null;
        $waiting = 0;
        $delays = 0;

        foreach ($workflow->steps as $index => $step) {
            if ($stoppedAt !== null) {
                $trace[] = $this->entry($step, $index, 'not_reached', 'Not reached, the flow stopped earlier.', $clock);

                continue;
            }

            $trace[] = match ($step->type) {
                StepType::Condition => $this->conditionEntry($step, $index, $input, $clock, $stoppedAt),
                StepType::Approval => $this->approvalEntry($step, $index, $clock, $waiting),
                StepType::Notification => $this->notificationEntry($step, $index, $clock),
                StepType::Task => $this->taskEntry($step, $index, $clock),
                StepType::Delay => $this->delayEntry($step, $index, $clock, $delays),
            };
        }

        $summary = [
            'steps_total' => $workflow->steps->count(),
            'steps_run' => count(array_filter($trace, fn (array $row) => ! in_array($row['outcome'], ['not_reached'], true))),
            'waiting_for_approval' => $waiting,
            'delays' => $delays,
            'stopped_at' => $stoppedAt,
            'verdict' => $this->verdict($workflow, $stoppedAt, $waiting, $delays),
        ];

        return new PreviewResult($trace, $summary, $input, $startedAt, $clock);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function conditionEntry(WorkflowStep $step, int $index, array $input, CarbonInterface $clock, ?int &$stoppedAt): array
    {
        $outcome = $this->conditions->evaluate($step->config ?? [], $input);

        if ($outcome === ConditionEvaluator::MATCHED) {
            return $this->entry($step, $index, 'matched', 'Condition holds: '.$step->summary().'.', $clock);
        }

        $stoppedAt = $index + 1;

        if ($outcome === ConditionEvaluator::UNKNOWN) {
            $field = $step->configValue('field', 'amount');

            return $this->entry($step, $index, 'unknown', 'Cannot evaluate: the sample input has no '.str_replace('_', ' ', $field).'.', $clock);
        }

        return $this->entry($step, $index, 'not_matched', 'Condition fails: '.$step->summary().', so the flow stops here.', $clock);
    }

    /**
     * @return array<string, mixed>
     */
    private function approvalEntry(WorkflowStep $step, int $index, CarbonInterface $clock, int &$waiting): array
    {
        $waiting++;

        return $this->entry($step, $index, 'waiting', 'Sent to '.$step->roleLabel($step->configValue('approver', 'owner')).' and waits for approval.', $clock);
    }

    /**
     * @return array<string, mixed>
     */
    private function notificationEntry(WorkflowStep $step, int $index, CarbonInterface $clock): array
    {
        $channel = $step->configValue('channel', 'in_app');
        $recipient = $step->configValue('recipient', 'requester');

        return $this->entry($step, $index, 'sent', 'Sends a '.$step->channelLabel($channel).' to '.$step->recipientLabel($recipient).'.', $clock);
    }

    /**
     * @return array<string, mixed>
     */
    private function taskEntry(WorkflowStep $step, int $index, CarbonInterface $clock): array
    {
        $assignee = $step->configValue('assignee', 'owner');

        return $this->entry($step, $index, 'created', 'Creates a task for '.$step->roleLabel($assignee).'.', $clock);
    }

    /**
     * @return array<string, mixed>
     */
    private function delayEntry(WorkflowStep $step, int $index, CarbonInterface &$clock, int &$delays): array
    {
        $amount = (int) $step->configValue('amount', 1);
        $unit = (string) $step->configValue('unit', 'day');

        $clock = $clock->copy()->add($unit.'s', $amount);
        $delays++;

        return $this->entry($step, $index, 'scheduled', 'Waits '.$amount.' '.$unit.($amount === 1 ? '' : 's').' until '.$clock->format('D j M Y, H:i').'.', $clock);
    }

    /**
     * @return array<string, mixed>
     */
    private function entry(WorkflowStep $step, int $index, string $outcome, string $detail, CarbonInterface $clock): array
    {
        return [
            'position' => $index + 1,
            'step_id' => $step->id,
            'title' => $step->title,
            'type' => $step->type->value,
            'type_label' => $step->type->label(),
            'outcome' => $outcome,
            'detail' => $detail,
            'at' => $clock->format('D j M Y, H:i'),
        ];
    }

    private function verdict(Workflow $workflow, ?int $stoppedAt, int $waiting, int $delays): string
    {
        if ($workflow->steps->isEmpty()) {
            return 'This workflow has no steps yet.';
        }

        if ($stoppedAt !== null) {
            return 'The flow stops at step '.$stoppedAt.', so the steps after it never run for this input.';
        }

        if ($waiting > 0) {
            return 'The flow runs all '.$workflow->steps->count().' steps and waits for '.$waiting.' approval'.($waiting === 1 ? '' : 's').'.';
        }

        return 'The flow runs all '.$workflow->steps->count().' steps'.($delays > 0 ? ' with '.$delays.' delay'.($delays === 1 ? '' : 's') : '').'.';
    }
}
