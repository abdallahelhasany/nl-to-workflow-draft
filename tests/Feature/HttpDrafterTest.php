<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workflow;
use App\Services\Drafting\LocalRuleDrafter;
use App\Services\Drafting\OpenAiCompatibleDrafter;
use App\Services\Drafting\WorkflowDrafter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HttpDrafterTest extends TestCase
{
    use RefreshDatabase;

    private function useHttpDrafter(string $key = 'test-key'): void
    {
        config([
            'workflows.drafter' => 'http',
            'workflows.http.base_url' => 'https://llm.test/v1',
            'workflows.http.api_key' => $key,
            'workflows.http.model' => 'test-model',
        ]);

        $this->app->forgetInstance(WorkflowDrafter::class);
    }

    private function completion(array $payload): mixed
    {
        return Http::response([
            'choices' => [
                ['message' => ['role' => 'assistant', 'content' => json_encode($payload)]],
            ],
        ], 200);
    }

    public function test_the_demo_binds_the_local_rule_based_drafter(): void
    {
        $this->assertInstanceOf(LocalRuleDrafter::class, $this->app->make(WorkflowDrafter::class));
    }

    public function test_the_http_drafter_is_bound_when_configured(): void
    {
        $this->useHttpDrafter();

        $this->assertInstanceOf(OpenAiCompatibleDrafter::class, $this->app->make(WorkflowDrafter::class));
    }

    public function test_the_local_drafter_never_touches_the_network(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create())->post(route('drafts.store'), [
            'request' => 'any invoice over 5000 needs my approval then finance checks it',
        ]);

        Http::assertNothingSent();
    }

    public function test_the_http_drafter_sends_the_expected_request_and_stores_the_answer(): void
    {
        $this->useHttpDrafter();

        Http::fake([
            'llm.test/*' => $this->completion([
                'name' => 'Invoice approval',
                'trigger_kind' => 'event',
                'trigger_label' => 'Invoice submitted',
                'language' => 'en',
                'confidence' => 0.88,
                'warnings' => [],
                'steps' => [
                    [
                        'type' => 'condition',
                        'title' => 'Amount is over 5,000',
                        'config' => ['field' => 'amount', 'operator' => 'gt', 'value' => 5000],
                        'confidence' => 0.95,
                        'source_text' => 'over 5000',
                    ],
                    [
                        'type' => 'approval',
                        'title' => 'Approval from finance',
                        'config' => ['approver' => 'finance'],
                        'confidence' => 0.9,
                        'source_text' => 'finance approves it',
                    ],
                ],
                'unparsed' => [],
            ]),
        ]);

        $request = 'any invoice over 5000 needs finance approval';

        $this->actingAs(User::factory()->create())
            ->post(route('drafts.store'), ['request' => $request])
            ->assertRedirect();

        $workflow = Workflow::query()->firstOrFail();

        $this->assertSame('openai-http', $workflow->parser);
        $this->assertSame('Invoice submitted', $workflow->trigger_label);
        $this->assertSame(['condition', 'approval'], $workflow->steps()->get()->pluck('type')->map->value->all());
        $this->assertSame('finance', $workflow->steps()->get()[1]->config['approver']);

        Http::assertSent(function (Request $sent) use ($request) {
            return $sent->url() === 'https://llm.test/v1/chat/completions'
                && $sent->method() === 'POST'
                && $sent->hasHeader('Authorization', 'Bearer test-key')
                && $sent['model'] === 'test-model'
                && $sent['temperature'] === 0
                && $sent['messages'][0]['role'] === 'system'
                && str_contains($sent['messages'][0]['content'], 'unparsed')
                && $sent['messages'][1]['role'] === 'user'
                && $sent['messages'][1]['content'] === $request;
        });
    }

    public function test_an_http_failure_is_reported_and_nothing_is_saved(): void
    {
        $this->useHttpDrafter();

        Http::fake(['llm.test/*' => Http::response(['error' => 'boom'], 500)]);

        $this->actingAs(User::factory()->create())
            ->from(route('dashboard'))
            ->post(route('drafts.store'), ['request' => 'any invoice over 5000 needs my approval'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('request');

        $this->assertDatabaseCount('workflows', 0);
    }

    public function test_an_answer_that_is_not_json_is_reported(): void
    {
        $this->useHttpDrafter();

        Http::fake([
            'llm.test/*' => Http::response([
                'choices' => [['message' => ['content' => 'Sure! Here is a workflow: ...']]],
            ], 200),
        ]);

        $this->actingAs(User::factory()->create())
            ->from(route('dashboard'))
            ->post(route('drafts.store'), ['request' => 'any invoice over 5000 needs my approval'])
            ->assertSessionHasErrors('request');

        $this->assertDatabaseCount('workflows', 0);
    }

    public function test_a_missing_api_key_is_reported_instead_of_calling_out(): void
    {
        $this->useHttpDrafter('');
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->from(route('dashboard'))
            ->post(route('drafts.store'), ['request' => 'any invoice over 5000 needs my approval'])
            ->assertSessionHasErrors('request');

        Http::assertNothingSent();
        $this->assertDatabaseCount('workflows', 0);
    }
}
