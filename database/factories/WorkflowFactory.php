<?php

namespace Database\Factories;

use App\Enums\TriggerKind;
use App\Enums\WorkflowStatus;
use App\Models\User;
use App\Models\Workflow;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Workflow>
 */
class WorkflowFactory extends Factory
{
    protected $model = Workflow::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Invoice approval',
            'trigger_kind' => TriggerKind::Event,
            'trigger_label' => 'Invoice submitted',
            'source_text' => 'any invoice over 5000 needs my approval',
            'language' => 'en',
            'parser' => 'local',
            'status' => WorkflowStatus::Draft,
            'confidence' => 0.9,
            'notes' => [],
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'status' => WorkflowStatus::Active,
            'activated_at' => now()->subDay(),
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn () => [
            'status' => WorkflowStatus::Archived,
            'archived_at' => now(),
        ]);
    }
}
