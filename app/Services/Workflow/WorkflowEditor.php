<?php

namespace App\Services\Workflow;

use App\Enums\StepType;
use App\Enums\WorkflowStatus;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use App\Models\WorkflowUnparsedSpan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every change a person makes to a drafted workflow: renaming it, editing,
 * adding, removing and reordering steps, dismissing an unparsed phrase, and
 * saving the draft as an active workflow.
 */
final class WorkflowEditor
{
    public const FIELDS = ['amount', 'quantity', 'requester_role', 'days_waiting'];

    public const OPERATORS = ['gt', 'gte', 'lt', 'lte', 'eq', 'neq'];

    public const ROLES = ['owner', 'finance', 'manager', 'hr', 'legal', 'executive', 'team', 'requester', 'customer'];

    public const CHANNELS = ['in_app', 'email', 'sms', 'whatsapp', 'slack'];

    public const TEMPLATES = ['welcome', 'reminder', 'confirmation', 'thank_you'];

    public const UNITS = ['minute', 'hour', 'day', 'week', 'month'];

    public function rename(Workflow $workflow, string $name, ?string $triggerLabel = null): Workflow
    {
        $workflow->name = $name;

        if ($triggerLabel !== null && trim($triggerLabel) !== '') {
            $workflow->trigger_label = $triggerLabel;
        }

        $workflow->save();

        return $workflow;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addStep(Workflow $workflow, array $data): WorkflowStep
    {
        return DB::transaction(function () use ($workflow, $data) {
            $position = (int) $workflow->steps()->max('position') + 1;

            return $workflow->steps()->create([
                'position' => $position,
                'type' => StepType::from($data['type']),
                'title' => $data['title'],
                'config' => $this->normaliseConfig(StepType::from($data['type']), $data),
                'confidence' => null,
                'needs_review' => false,
                'review_note' => null,
                'source_text' => null,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateStep(WorkflowStep $step, array $data): WorkflowStep
    {
        $type = StepType::from($data['type']);

        $step->fill([
            'type' => $type,
            'title' => $data['title'],
            'config' => $this->normaliseConfig($type, $data),
            'needs_review' => false,
            'review_note' => null,
        ])->save();

        return $step;
    }

    public function deleteStep(WorkflowStep $step): void
    {
        DB::transaction(function () use ($step) {
            $workflow = $step->workflow;
            $step->delete();
            $this->renumber($workflow);
        });
    }

    public function moveStep(WorkflowStep $step, string $direction): void
    {
        DB::transaction(function () use ($step, $direction) {
            $steps = $step->workflow->steps()->lockForUpdate()->get();
            $index = $steps->search(fn (WorkflowStep $row) => $row->id === $step->id);

            if ($index === false) {
                return;
            }

            $target = $direction === 'up' ? $index - 1 : $index + 1;

            if (! isset($steps[$target])) {
                return;
            }

            $other = $steps[$target];
            $position = $step->position;

            $step->position = $other->position;
            $other->position = $position;

            $step->save();
            $other->save();
        });
    }

    public function resolveSpan(WorkflowUnparsedSpan $span): void
    {
        if ($span->resolved_at === null) {
            $span->resolved_at = now();
            $span->save();
        }
    }

    /**
     * @throws ValidationException
     */
    public function activate(Workflow $workflow): Workflow
    {
        $workflow->load('steps');

        $errors = [];

        if (trim((string) $workflow->name) === '') {
            $errors['name'] = 'Give the workflow a name before saving it.';
        }

        if ($workflow->steps->isEmpty()) {
            $errors['steps'] = 'A workflow needs at least one step.';
        }

        foreach ($workflow->steps as $step) {
            if (trim((string) $step->title) === '') {
                $errors['steps'] = 'Every step needs a title.';
                break;
            }

            if ($step->type === StepType::Condition) {
                $value = $step->configValue('value');
                if ($value === null || $value === '') {
                    $errors['steps'] = 'Step '.$step->position.' is a condition without a value.';
                    break;
                }
            }

            if ($step->type === StepType::Delay && (int) $step->configValue('amount', 0) < 1) {
                $errors['steps'] = 'Step '.$step->position.' waits for zero time.';
                break;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $workflow->forceFill([
            'status' => WorkflowStatus::Active,
            'activated_at' => now(),
            'archived_at' => null,
        ])->save();

        return $workflow;
    }

    public function archive(Workflow $workflow): Workflow
    {
        $workflow->forceFill([
            'status' => WorkflowStatus::Archived,
            'archived_at' => now(),
        ])->save();

        return $workflow;
    }

    public function restore(Workflow $workflow): Workflow
    {
        $workflow->forceFill([
            'status' => WorkflowStatus::Active,
            'archived_at' => null,
        ])->save();

        return $workflow;
    }

    public function discard(Workflow $workflow): void
    {
        $workflow->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function normaliseConfig(StepType $type, array $data): array
    {
        return match ($type) {
            StepType::Condition => array_filter([
                'field' => $data['field'] ?? 'amount',
                'operator' => $data['operator'] ?? 'gt',
                'value' => $this->conditionValue($data),
            ], fn ($value) => $value !== null && $value !== ''),
            StepType::Approval => [
                'approver' => $data['approver'] ?? 'owner',
            ],
            StepType::Notification => array_filter([
                'channel' => $data['channel'] ?? 'in_app',
                'recipient' => $data['recipient'] ?? 'requester',
                'template' => $data['template'] ?? null,
            ], fn ($value) => $value !== null && $value !== ''),
            StepType::Task => array_filter([
                'assignee' => $data['assignee'] ?? 'owner',
                'instruction' => $data['instruction'] ?? null,
            ], fn ($value) => $value !== null && $value !== ''),
            StepType::Delay => [
                'amount' => max(1, (int) ($data['amount'] ?? 1)),
                'unit' => $data['unit'] ?? 'day',
            ],
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function conditionValue(array $data): mixed
    {
        $value = $data['value'] ?? null;

        if ($value === null || $value === '') {
            return null;
        }

        if (($data['field'] ?? 'amount') === 'requester_role') {
            return (string) $value;
        }

        if (! is_numeric($value)) {
            return $value;
        }

        $number = (float) $value;

        return $number == floor($number) ? (int) $number : $number;
    }

    private function renumber(Workflow $workflow): void
    {
        $position = 1;

        foreach ($workflow->steps()->get() as $step) {
            if ((int) $step->position !== $position) {
                $step->position = $position;
                $step->save();
            }
            $position++;
        }
    }
}
