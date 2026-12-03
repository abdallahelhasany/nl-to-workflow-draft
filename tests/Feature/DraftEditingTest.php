<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DraftEditingTest extends TestCase
{
    use RefreshDatabase;

    private function draftWithSteps(array $types = ['condition', 'approval', 'task']): Workflow
    {
        $workflow = Workflow::factory()->create([
            'name' => 'Invoice approval',
            'source_text' => 'any invoice over 5000 needs my approval then finance checks it',
        ]);

        $position = 1;
        foreach ($types as $type) {
            WorkflowStep::factory()->create([
                'workflow_id' => $workflow->id,
                'position' => $position++,
                'type' => $type,
                'title' => ucfirst($type).' step',
                'config' => match ($type) {
                    'condition' => ['field' => 'amount', 'operator' => 'gt', 'value' => 5000],
                    'approval' => ['approver' => 'owner'],
                    'notification' => ['channel' => 'email', 'recipient' => 'customer'],
                    'task' => ['assignee' => 'finance'],
                    default => ['amount' => 2, 'unit' => 'day'],
                },
            ]);
        }

        return $workflow->load('steps');
    }

    public function test_editing_a_step_title_and_config_persists(): void
    {
        $workflow = $this->draftWithSteps();
        $step = $workflow->steps->first();

        $this->actingAs($workflow->user)
            ->patch(route('steps.update', [$workflow, $step]), [
                'type' => 'condition',
                'title' => 'Amount is over 7,500',
                'field' => 'amount',
                'operator' => 'gt',
                'value' => '7500',
            ])
            ->assertRedirect();

        $step->refresh();

        $this->assertSame('Amount is over 7,500', $step->title);
        $this->assertSame(7500, $step->config['value']);
        $this->assertFalse($step->needs_review);
    }

    public function test_a_new_step_is_added_at_the_end(): void
    {
        $workflow = $this->draftWithSteps(['approval']);

        $this->actingAs($workflow->user)
            ->post(route('steps.store', $workflow), [
                'type' => 'delay',
                'title' => 'Wait 2 days',
                'amount' => 2,
                'unit' => 'day',
            ])
            ->assertRedirect();

        $steps = $workflow->steps()->get();

        $this->assertCount(2, $steps);
        $this->assertSame('delay', $steps[1]->type->value);
        $this->assertSame(2, $steps[1]->position);
        $this->assertSame(['amount' => 2, 'unit' => 'day'], $steps[1]->config);
    }

    public function test_deleting_a_step_renumbers_the_rest(): void
    {
        $workflow = $this->draftWithSteps();
        $middle = $workflow->steps[1];

        $this->actingAs($workflow->user)
            ->delete(route('steps.destroy', [$workflow, $middle]))
            ->assertRedirect();

        $remaining = $workflow->steps()->get();

        $this->assertCount(2, $remaining);
        $this->assertSame([1, 2], $remaining->pluck('position')->all());
        $this->assertSame(['condition', 'task'], $remaining->pluck('type')->map->value->all());
    }

    public function test_moving_a_step_down_swaps_the_order_and_persists_it(): void
    {
        $workflow = $this->draftWithSteps();
        $first = $workflow->steps[0];

        $this->actingAs($workflow->user)
            ->post(route('steps.move', [$workflow, $first]), ['direction' => 'down'])
            ->assertRedirect();

        $ordered = $workflow->fresh()->steps()->get();

        $this->assertSame(['approval', 'condition', 'task'], $ordered->pluck('type')->map->value->all());
        $this->assertSame(2, $first->fresh()->position);

        $this->actingAs($workflow->user)
            ->get(route('workflows.edit', $workflow))
            ->assertOk()
            ->assertSeeInOrder(['Approval step', 'Condition step', 'Task step']);
    }

    public function test_moving_the_first_step_up_does_nothing(): void
    {
        $workflow = $this->draftWithSteps();
        $first = $workflow->steps[0];

        $this->actingAs($workflow->user)
            ->post(route('steps.move', [$workflow, $first]), ['direction' => 'up'])
            ->assertRedirect();

        $this->assertSame(1, $first->fresh()->position);
        $this->assertSame(['condition', 'approval', 'task'], $workflow->fresh()->steps()->get()->pluck('type')->map->value->all());
    }

    public function test_renaming_a_draft_persists(): void
    {
        $workflow = $this->draftWithSteps();

        $this->actingAs($workflow->user)
            ->patch(route('workflows.update', $workflow), [
                'name' => 'Invoice approval over 5,000',
                'trigger_label' => 'Invoice submitted',
            ])
            ->assertRedirect();

        $this->assertSame('Invoice approval over 5,000', $workflow->fresh()->name);
    }

    public function test_a_phrase_marked_as_handled_stops_asking_for_attention(): void
    {
        $workflow = $this->draftWithSteps();
        $span = $workflow->unparsedSpans()->create([
            'text' => 'escalate if the customer is angry',
            'reason' => 'no_action',
            'position' => 1,
        ]);

        $this->actingAs($workflow->user)
            ->post(route('spans.resolve', [$workflow, $span]))
            ->assertRedirect();

        $this->assertNotNull($span->fresh()->resolved_at);
    }

    public function test_saving_a_draft_activates_it_and_it_appears_in_the_list(): void
    {
        $workflow = $this->draftWithSteps();

        $this->actingAs($workflow->user)
            ->post(route('workflows.activate', $workflow))
            ->assertRedirect(route('workflows.show', $workflow));

        $this->assertSame('active', $workflow->fresh()->status->value);
        $this->assertNotNull($workflow->fresh()->activated_at);

        $this->actingAs($workflow->user)
            ->get(route('workflows.index'))
            ->assertOk()
            ->assertSee('Invoice approval');

        $this->actingAs($workflow->user)
            ->get(route('workflows.show', $workflow))
            ->assertOk()
            ->assertSeeInOrder(['Condition step', 'Approval step', 'Task step']);
    }

    public function test_a_workflow_without_steps_cannot_be_saved(): void
    {
        $workflow = Workflow::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->actingAs($workflow->user)
            ->post(route('workflows.activate', $workflow))
            ->assertSessionHasErrors('steps');

        $this->assertSame('draft', $workflow->fresh()->status->value);
    }

    public function test_a_workflow_without_a_name_cannot_be_saved(): void
    {
        $workflow = $this->draftWithSteps();
        $workflow->forceFill(['name' => '   '])->save();

        $this->actingAs($workflow->user)
            ->post(route('workflows.activate', $workflow))
            ->assertSessionHasErrors('name');

        $this->assertSame('draft', $workflow->fresh()->status->value);
    }

    public function test_a_condition_without_a_value_cannot_be_saved(): void
    {
        $workflow = $this->draftWithSteps(['condition']);
        $step = $workflow->steps->first();
        $step->forceFill(['config' => ['field' => 'amount', 'operator' => 'gt']])->save();

        $this->actingAs($workflow->user)
            ->post(route('workflows.activate', $workflow))
            ->assertSessionHasErrors('steps');
    }

    public function test_a_draft_can_be_discarded(): void
    {
        $workflow = $this->draftWithSteps();

        $this->actingAs($workflow->user)
            ->delete(route('workflows.destroy', $workflow))
            ->assertRedirect(route('drafts.index'));

        $this->assertDatabaseMissing('workflows', ['id' => $workflow->id]);
        $this->assertDatabaseCount('workflow_steps', 0);
    }

    public function test_an_active_workflow_cannot_be_discarded(): void
    {
        $workflow = $this->draftWithSteps();
        $workflow->forceFill(['status' => 'active'])->save();

        $this->actingAs($workflow->user)
            ->from(route('workflows.show', $workflow))
            ->delete(route('workflows.destroy', $workflow))
            ->assertRedirect(route('workflows.show', $workflow))
            ->assertSessionHasErrors('workflow');

        $this->assertDatabaseHas('workflows', ['id' => $workflow->id]);
    }

    public function test_a_stranger_cannot_edit_someone_elses_draft(): void
    {
        $workflow = $this->draftWithSteps();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get(route('workflows.edit', $workflow))->assertForbidden();
        $this->actingAs($stranger)->patch(route('workflows.update', $workflow), ['name' => 'Hijacked'])->assertForbidden();
        $this->actingAs($stranger)->post(route('workflows.activate', $workflow))->assertForbidden();
    }
}
