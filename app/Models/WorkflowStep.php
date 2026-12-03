<?php

namespace App\Models;

use App\Enums\StepType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'workflow_id', 'position', 'type', 'title', 'config',
    'confidence', 'needs_review', 'review_note', 'source_text',
])]
class WorkflowStep extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StepType::class,
            'config' => 'array',
            'confidence' => 'float',
            'needs_review' => 'boolean',
        ];
    }

    /** @return BelongsTo<Workflow, $this> */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function configValue(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }

    /**
     * One-line human summary of the step's settings, used in lists and previews.
     */
    public function summary(): string
    {
        $config = $this->config ?? [];

        return match ($this->type) {
            StepType::Condition => sprintf(
                '%s %s %s',
                $this->fieldLabel($config['field'] ?? 'amount'),
                $this->operatorLabel($config['operator'] ?? 'gt'),
                $this->valueLabel($config['field'] ?? 'amount', $config['value'] ?? null),
            ),
            StepType::Approval => sprintf('Approved by %s', $this->roleLabel($config['approver'] ?? 'owner')),
            StepType::Notification => sprintf(
                '%s to the %s',
                $this->channelLabel($config['channel'] ?? 'in_app'),
                $this->recipientLabel($config['recipient'] ?? 'requester'),
            ),
            StepType::Task => sprintf('Assigned to %s', $this->roleLabel($config['assignee'] ?? 'owner')),
            StepType::Delay => sprintf(
                'Wait %d %s',
                (int) ($config['amount'] ?? 1),
                Str::plural($config['unit'] ?? 'day', (int) ($config['amount'] ?? 1)),
            ),
        };
    }

    public function fieldLabel(string $field): string
    {
        return match ($field) {
            'amount' => 'Amount',
            'quantity' => 'Quantity',
            'requester_role' => 'Requester role',
            'days_waiting' => 'Days waiting',
            default => ucfirst(str_replace('_', ' ', $field)),
        };
    }

    public function operatorLabel(string $operator): string
    {
        return match ($operator) {
            'gt' => 'is over',
            'gte' => 'is at least',
            'lt' => 'is under',
            'lte' => 'is at most',
            'eq' => 'equals',
            'neq' => 'is not',
            default => $operator,
        };
    }

    public function roleLabel(string $role): string
    {
        return match ($role) {
            'owner' => 'you',
            'finance' => 'finance',
            'manager' => 'the manager',
            'hr' => 'HR',
            'legal' => 'legal',
            'executive' => 'the executive team',
            'team' => 'the team',
            'requester' => 'the requester',
            'customer' => 'the customer',
            default => $role,
        };
    }

    public function channelLabel(string $channel): string
    {
        return match ($channel) {
            'email' => 'email',
            'sms' => 'SMS',
            'whatsapp' => 'WhatsApp',
            'slack' => 'Slack message',
            'in_app' => 'in-app message',
            default => $channel,
        };
    }

    public function recipientLabel(string $recipient): string
    {
        return match ($recipient) {
            'owner' => 'you',
            'requester' => 'requester',
            'customer' => 'customer',
            'manager' => 'manager',
            'finance' => 'finance',
            'team' => 'team',
            default => $recipient,
        };
    }

    private function valueLabel(string $field, mixed $value): string
    {
        if ($value === null) {
            return '—';
        }

        if (is_numeric($value) && $field !== 'requester_role') {
            $number = (float) $value;

            return number_format($number, $number == floor($number) ? 0 : 2);
        }

        return (string) $value;
    }
}
