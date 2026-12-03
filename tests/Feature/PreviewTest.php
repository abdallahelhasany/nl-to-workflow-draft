<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreviewTest extends TestCase
{
    use RefreshDatabase;

    private function workflow(User $owner): Workflow
    {
        $workflow = Workflow::factory()->active()->create(['user_id' => $owner->id]);

        WorkflowStep::factory()->condition('amount', 'gt', 5000)->create([
            'workflow_id' => $workflow->id,
            'position' => 1,
            'title' => 'Amount is over 5,000',
        ]);
        WorkflowStep::factory()->create([
            'workflow_id' => $workflow->id,
            'position' => 2,
            'title' => 'Your approval',
        ]);
        WorkflowStep::factory()->task()->create([
            'workflow_id' => $workflow->id,
            'position' => 3,
            'title' => 'Task for finance',
        ]);

        return $workflow->load('steps');
    }

    public function test_an_amount_over_the_threshold_reaches_the_approver(): void
    {
        $workflow = $this->workflow($owner = User::factory()->create());

        $response = $this->actingAs($owner)
            ->from(route('workflows.show', $workflow))
            ->post(route('workflows.preview', $workflow), ['amount' => 6000, 'event' => 'Invoice submitted']);

        $response->assertRedirect(route('workflows.show', $workflow));

        $preview = session('preview');

        $this->assertSame('matched', $preview['trace'][0]['outcome']);
        $this->assertSame('waiting', $preview['trace'][1]['outcome']);
        $this->assertSame('created', $preview['trace'][2]['outcome']);
        $this->assertSame(1, $preview['summary']['waiting_for_approval']);
        $this->assertNull($preview['summary']['stopped_at']);
        $this->assertStringContainsString('waits for 1 approval', $preview['summary']['verdict']);
    }

    public function test_an_amount_under_the_threshold_stops_the_flow(): void
    {
        $workflow = $this->workflow($owner = User::factory()->create());

        $this->actingAs($owner)
            ->from(route('workflows.show', $workflow))
            ->post(route('workflows.preview', $workflow), ['amount' => 3000]);

        $preview = session('preview');

        $this->assertSame('not_matched', $preview['trace'][0]['outcome']);
        $this->assertSame('not_reached', $preview['trace'][1]['outcome']);
        $this->assertSame('not_reached', $preview['trace'][2]['outcome']);
        $this->assertSame(1, $preview['summary']['stopped_at']);
        $this->assertSame(0, $preview['summary']['waiting_for_approval']);
        $this->assertStringContainsString('stops at step 1', $preview['summary']['verdict']);
    }

    public function test_a_missing_amount_is_reported_as_unknown_not_as_a_pass(): void
    {
        $workflow = $this->workflow($owner = User::factory()->create());

        $this->actingAs($owner)
            ->from(route('workflows.show', $workflow))
            ->post(route('workflows.preview', $workflow), []);

        $preview = session('preview');

        $this->assertSame('unknown', $preview['trace'][0]['outcome']);
        $this->assertStringContainsString('no amount', $preview['trace'][0]['detail']);
        $this->assertSame('not_reached', $preview['trace'][1]['outcome']);
    }

    public function test_the_preview_is_rendered_on_the_page_after_the_redirect(): void
    {
        $workflow = $this->workflow($owner = User::factory()->create());

        $this->actingAs($owner)
            ->from(route('workflows.show', $workflow))
            ->followingRedirects()
            ->post(route('workflows.preview', $workflow), ['amount' => 6000])
            ->assertOk()
            ->assertSee('Condition holds')
            ->assertSee('waits for approval');
    }

    public function test_a_draft_can_be_previewed_before_it_is_saved(): void
    {
        $workflow = Workflow::factory()->create(['user_id' => User::factory()->create()->id]);
        WorkflowStep::factory()->condition('amount', 'gt', 100)->create([
            'workflow_id' => $workflow->id,
            'position' => 1,
        ]);

        $this->actingAs($workflow->user)
            ->from(route('workflows.edit', $workflow))
            ->post(route('workflows.preview', $workflow), ['amount' => 500])
            ->assertRedirect(route('workflows.edit', $workflow))
            ->assertSessionHas('preview');
    }

    public function test_a_stranger_cannot_preview_someone_elses_workflow(): void
    {
        $workflow = $this->workflow(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->post(route('workflows.preview', $workflow), ['amount' => 6000])
            ->assertForbidden();
    }

    public function test_the_amount_must_be_a_number(): void
    {
        $workflow = $this->workflow($owner = User::factory()->create());

        $this->actingAs($owner)
            ->post(route('workflows.preview', $workflow), ['amount' => 'six thousand'])
            ->assertSessionHasErrors('amount');
    }

    public function test_a_delay_moves_the_virtual_clock_and_is_reported(): void
    {
        $owner = User::factory()->create();
        $workflow = Workflow::factory()->active()->create(['user_id' => $owner->id]);
        WorkflowStep::factory()->delay(2)->create(['workflow_id' => $workflow->id, 'position' => 1]);

        $this->actingAs($owner)
            ->from(route('workflows.show', $workflow))
            ->post(route('workflows.preview', $workflow), []);

        $preview = session('preview');

        $this->assertSame('scheduled', $preview['trace'][0]['outcome']);
        $this->assertSame(1, $preview['summary']['delays']);
        $this->assertStringContainsString('Waits 2 days', $preview['trace'][0]['detail']);
    }
}
