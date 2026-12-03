<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workflow;
use App\Services\Drafting\DrafterUnavailableException;
use App\Services\Drafting\DraftProposal;
use App\Services\Drafting\WorkflowDrafter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DraftCreationTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create();
    }

    public function test_a_guest_cannot_draft_a_workflow(): void
    {
        $this->post(route('drafts.store'), ['request' => 'any invoice over 5000 needs my approval'])
            ->assertRedirect(route('login'));
    }

    public function test_an_english_request_creates_a_draft_with_ordered_steps(): void
    {
        $user = $this->user();

        $response = $this->actingAs($user)->post(route('drafts.store'), [
            'request' => 'any invoice over 5000 needs my approval then finance checks it',
        ]);

        $workflow = Workflow::query()->firstOrFail();

        $response->assertRedirect(route('workflows.edit', $workflow));

        $this->assertSame($user->id, $workflow->user_id);
        $this->assertSame('draft', $workflow->status->value);
        $this->assertSame('Invoice submitted', $workflow->trigger_label);
        $this->assertSame('en', $workflow->language);
        $this->assertSame('local', $workflow->parser);

        $steps = $workflow->steps()->get();
        $this->assertSame(['condition', 'approval', 'task'], $steps->pluck('type')->map->value->all());
        $this->assertSame([1, 2, 3], $steps->pluck('position')->all());
        $this->assertSame(['approver' => 'owner'], $steps[1]->config);
        $this->assertSame('finance', $steps[2]->config['assignee']);
        $this->assertSame('over 5000', $steps[0]->source_text);
        $this->assertNotEmpty($workflow->notes);
    }

    public function test_an_arabic_request_creates_the_expected_steps(): void
    {
        $this->actingAs($this->user())->post(route('drafts.store'), [
            'request' => 'لما عميل جديد يسجل، ابعتله رسالة ترحيب وبعد يومين كلمه',
        ]);

        $workflow = Workflow::query()->firstOrFail();

        $this->assertSame('ar', $workflow->language);
        $this->assertSame('تسجيل عميل جديد', $workflow->trigger_label);
        $this->assertSame(
            ['notification', 'delay', 'task'],
            $workflow->steps()->get()->pluck('type')->map->value->all(),
        );
        $this->assertSame(['amount' => 2, 'unit' => 'day'], $workflow->steps()->get()[1]->config);
    }

    public function test_an_unrecognised_phrase_is_stored_with_its_exact_text(): void
    {
        $this->actingAs($this->user())->post(route('drafts.store'), [
            'request' => 'when a support ticket is created, notify the team on slack, and escalate if the customer is angry',
        ]);

        $workflow = Workflow::query()->firstOrFail();

        $this->assertDatabaseHas('workflow_unparsed_spans', [
            'workflow_id' => $workflow->id,
            'text' => 'escalate if the customer is angry',
            'reason' => 'no_action',
        ]);
    }

    public function test_a_low_confidence_extraction_is_flagged_for_review(): void
    {
        $this->actingAs($this->user())->post(route('drafts.store'), [
            'request' => 'when an invoice arrives, approve it',
        ]);

        $step = Workflow::query()->firstOrFail()->steps()->firstOrFail();

        $this->assertSame('approval', $step->type->value);
        $this->assertTrue($step->needs_review);
        $this->assertNotNull($step->review_note);
        $this->assertLessThan(0.6, $step->confidence);
    }

    public function test_a_request_that_is_too_short_is_refused(): void
    {
        $this->actingAs($this->user())
            ->post(route('drafts.store'), ['request' => 'invoice'])
            ->assertSessionHasErrors('request');

        $this->assertDatabaseCount('workflows', 0);
    }

    public function test_a_request_that_is_too_long_is_refused(): void
    {
        $this->actingAs($this->user())
            ->post(route('drafts.store'), ['request' => str_repeat('invoice approval ', 200)])
            ->assertSessionHasErrors('request');

        $this->assertDatabaseCount('workflows', 0);
    }

    public function test_a_drafter_outage_is_reported_and_nothing_is_saved(): void
    {
        $this->app->instance(WorkflowDrafter::class, new class implements WorkflowDrafter
        {
            public function draft(string $request): DraftProposal
            {
                throw DrafterUnavailableException::because('the endpoint answered with HTTP 500.');
            }

            public function name(): string
            {
                return 'broken';
            }
        });

        $this->actingAs($this->user())
            ->from(route('dashboard'))
            ->post(route('drafts.store'), ['request' => 'any invoice over 5000 needs my approval'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('request');

        $this->assertDatabaseCount('workflows', 0);
    }
}
