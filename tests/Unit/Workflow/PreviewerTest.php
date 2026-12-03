<?php

namespace Tests\Unit\Workflow;

use App\Models\Workflow;
use App\Models\WorkflowStep;
use App\Services\Workflow\ConditionEvaluator;
use App\Services\Workflow\Previewer;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The previewer is exercised with in-memory models: no rows are written.
 */
class PreviewerTest extends TestCase
{
    private function workflow(array $steps): Workflow
    {
        $workflow = new Workflow(['name' => 'Invoice approval']);
        $workflow->setRelation('steps', collect($steps));

        return $workflow;
    }

    private function step(int $position, array $attributes): WorkflowStep
    {
        $step = new WorkflowStep(array_merge(['position' => $position], $attributes));
        $step->forceFill(['id' => $position]);

        return $step;
    }

    private function previewer(): Previewer
    {
        return new Previewer(new ConditionEvaluator);
    }

    public function test_a_matching_condition_lets_the_flow_continue(): void
    {
        $workflow = $this->workflow([
            $this->step(1, ['type' => 'condition', 'title' => 'Amount over 5,000', 'config' => ['field' => 'amount', 'operator' => 'gt', 'value' => 5000]]),
            $this->step(2, ['type' => 'approval', 'title' => 'Approval from finance', 'config' => ['approver' => 'finance']]),
        ]);

        $result = $this->previewer()->preview($workflow, ['amount' => 6000], Carbon::parse('2026-12-03 10:00'));

        $this->assertSame('matched', $result->trace[0]['outcome']);
        $this->assertSame('waiting', $result->trace[1]['outcome']);
        $this->assertSame(1, $result->summary['waiting_for_approval']);
    }

    public function test_a_failing_condition_stops_the_flow_and_marks_the_rest_not_reached(): void
    {
        $workflow = $this->workflow([
            $this->step(1, ['type' => 'condition', 'title' => 'Amount over 5,000', 'config' => ['field' => 'amount', 'operator' => 'gt', 'value' => 5000]]),
            $this->step(2, ['type' => 'task', 'title' => 'Task for finance', 'config' => ['assignee' => 'finance']]),
        ]);

        $result = $this->previewer()->preview($workflow, ['amount' => 10]);

        $this->assertSame('not_matched', $result->trace[0]['outcome']);
        $this->assertSame('not_reached', $result->trace[1]['outcome']);
        $this->assertSame(1, $result->stoppedAt());
        $this->assertSame(0, $result->summary['waiting_for_approval']);
    }

    public function test_a_delay_advances_the_virtual_clock_by_its_own_amount(): void
    {
        $workflow = $this->workflow([
            $this->step(1, ['type' => 'delay', 'title' => 'Wait 2 days', 'config' => ['amount' => 2, 'unit' => 'day']]),
            $this->step(2, ['type' => 'notification', 'title' => 'Send a reminder', 'config' => ['channel' => 'email', 'recipient' => 'customer']]),
        ]);

        $start = Carbon::parse('2026-12-03 10:00');
        $result = $this->previewer()->preview($workflow, [], $start);

        $this->assertSame('scheduled', $result->trace[0]['outcome']);
        $this->assertSame('sent', $result->trace[1]['outcome']);
        $this->assertSame('Sat 5 Dec 2026, 10:00', $result->trace[1]['at']);
        $this->assertEquals(2, $start->diffInDays($result->finishedAt));
    }

    public function test_an_empty_workflow_says_so_instead_of_pretending(): void
    {
        $result = $this->previewer()->preview($this->workflow([]), ['amount' => 6000]);

        $this->assertSame([], $result->trace);
        $this->assertSame('This workflow has no steps yet.', $result->verdict());
    }

    public function test_an_unknown_field_is_reported_on_the_step(): void
    {
        $workflow = $this->workflow([
            $this->step(1, ['type' => 'condition', 'title' => 'Quantity over 10', 'config' => ['field' => 'quantity', 'operator' => 'gt', 'value' => 10]]),
        ]);

        $result = $this->previewer()->preview($workflow, []);

        $this->assertSame('unknown', $result->trace[0]['outcome']);
        $this->assertStringContainsString('no quantity', $result->trace[0]['detail']);
    }
}
