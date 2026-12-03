<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowStep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dashboard_counts_what_the_user_has(): void
    {
        $user = User::factory()->create();

        $active = Workflow::factory()->active()->create(['user_id' => $user->id, 'name' => 'Invoice approval']);
        WorkflowStep::factory()->create(['workflow_id' => $active->id, 'position' => 1]);

        $draft = Workflow::factory()->create(['user_id' => $user->id, 'name' => 'Support triage']);
        WorkflowStep::factory()->create(['workflow_id' => $draft->id, 'position' => 1]);
        $draft->unparsedSpans()->create(['text' => 'escalate if the customer is angry', 'reason' => 'no_action', 'position' => 1]);

        Workflow::factory()->active()->create(['user_id' => User::factory()->create()->id, 'name' => 'Someone elses']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Invoice approval')
            ->assertSee('Support triage')
            ->assertDontSee('Someone elses')
            ->assertSee('not understood');
    }

    public function test_the_workflow_list_separates_active_from_archived_and_drafts(): void
    {
        $user = User::factory()->create();

        Workflow::factory()->active()->create(['user_id' => $user->id, 'name' => 'Active one']);
        Workflow::factory()->archived()->create(['user_id' => $user->id, 'name' => 'Archived one']);
        Workflow::factory()->create(['user_id' => $user->id, 'name' => 'Draft one']);

        $this->actingAs($user)
            ->get(route('workflows.index'))
            ->assertOk()
            ->assertSee('Active one')
            ->assertSee('Archived one')
            ->assertDontSee('Draft one');
    }

    public function test_an_archived_workflow_can_be_restored(): void
    {
        $workflow = Workflow::factory()->archived()->create(['user_id' => User::factory()->create()->id]);

        $this->actingAs($workflow->user)
            ->post(route('workflows.restore', $workflow))
            ->assertRedirect(route('workflows.show', $workflow));

        $this->assertSame('active', $workflow->fresh()->status->value);
        $this->assertNull($workflow->fresh()->archived_at);
    }

    public function test_an_active_workflow_can_be_archived(): void
    {
        $workflow = Workflow::factory()->active()->create(['user_id' => User::factory()->create()->id]);

        $this->actingAs($workflow->user)
            ->post(route('workflows.archive', $workflow))
            ->assertRedirect(route('workflows.index'));

        $this->assertSame('archived', $workflow->fresh()->status->value);
    }

    public function test_a_stranger_cannot_view_someone_elses_workflow(): void
    {
        $workflow = Workflow::factory()->active()->create(['user_id' => User::factory()->create()->id]);

        $this->actingAs(User::factory()->create())
            ->get(route('workflows.show', $workflow))
            ->assertForbidden();
    }

    public function test_an_admin_can_read_but_not_edit_someone_elses_workflow(): void
    {
        $workflow = Workflow::factory()->active()->create(['user_id' => User::factory()->create()->id]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get(route('workflows.show', $workflow))->assertOk();
        $this->actingAs($admin)->get(route('workflows.edit', $workflow))->assertForbidden();
    }

    public function test_opening_a_draft_redirects_to_the_editor(): void
    {
        $workflow = Workflow::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->actingAs($workflow->user)
            ->get(route('workflows.show', $workflow))
            ->assertRedirect(route('workflows.edit', $workflow));
    }

    public function test_a_missing_workflow_renders_the_themed_not_found_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/workflows/9999')
            ->assertNotFound()
            ->assertSee('404 · Not found')
            ->assertSee('Abdallah Elhasany | عبدالله الحسني');
    }
}
