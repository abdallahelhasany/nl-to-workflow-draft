<?php

namespace Database\Factories;

use App\Enums\StepType;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkflowStep>
 */
class WorkflowStepFactory extends Factory
{
    protected $model = WorkflowStep::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workflow_id' => Workflow::factory(),
            'position' => 1,
            'type' => StepType::Approval,
            'title' => 'Your approval',
            'config' => ['approver' => 'owner'],
            'confidence' => 0.9,
            'needs_review' => false,
            'review_note' => null,
            'source_text' => 'my approval',
        ];
    }

    public function condition(string $field = 'amount', string $operator = 'gt', mixed $value = 5000): static
    {
        return $this->state(fn () => [
            'type' => StepType::Condition,
            'title' => 'Amount is over '.$value,
            'config' => ['field' => $field, 'operator' => $operator, 'value' => $value],
        ]);
    }

    public function notification(): static
    {
        return $this->state(fn () => [
            'type' => StepType::Notification,
            'title' => 'Send a message to the team',
            'config' => ['channel' => 'slack', 'recipient' => 'team'],
        ]);
    }

    public function task(): static
    {
        return $this->state(fn () => [
            'type' => StepType::Task,
            'title' => 'Task for finance',
            'config' => ['assignee' => 'finance'],
        ]);
    }

    public function delay(int $amount = 2, string $unit = 'day'): static
    {
        return $this->state(fn () => [
            'type' => StepType::Delay,
            'title' => 'Wait '.$amount.' '.$unit,
            'config' => ['amount' => $amount, 'unit' => $unit],
        ]);
    }
}
