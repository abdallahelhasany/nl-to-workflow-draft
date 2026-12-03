<?php

namespace Tests\Unit\Workflow;

use App\Services\Workflow\ConditionEvaluator;
use PHPUnit\Framework\TestCase;

class ConditionEvaluatorTest extends TestCase
{
    private function evaluator(): ConditionEvaluator
    {
        return new ConditionEvaluator;
    }

    public function test_numeric_comparisons(): void
    {
        $config = ['field' => 'amount', 'operator' => 'gt', 'value' => 5000];

        $this->assertSame(ConditionEvaluator::MATCHED, $this->evaluator()->evaluate($config, ['amount' => 6000]));
        $this->assertSame(ConditionEvaluator::MATCHED, $this->evaluator()->evaluate($config, ['amount' => 5000.01]));
        $this->assertSame(ConditionEvaluator::NOT_MATCHED, $this->evaluator()->evaluate($config, ['amount' => 5000]));
        $this->assertSame(ConditionEvaluator::NOT_MATCHED, $this->evaluator()->evaluate($config, ['amount' => 10]));
    }

    public function test_every_operator(): void
    {
        $this->assertSame(ConditionEvaluator::MATCHED, $this->evaluator()->evaluate(['field' => 'amount', 'operator' => 'gte', 'value' => 5000], ['amount' => 5000]));
        $this->assertSame(ConditionEvaluator::MATCHED, $this->evaluator()->evaluate(['field' => 'amount', 'operator' => 'lt', 'value' => 5000], ['amount' => 4999]));
        $this->assertSame(ConditionEvaluator::MATCHED, $this->evaluator()->evaluate(['field' => 'amount', 'operator' => 'lte', 'value' => 5000], ['amount' => 5000]));
        $this->assertSame(ConditionEvaluator::MATCHED, $this->evaluator()->evaluate(['field' => 'quantity', 'operator' => 'eq', 'value' => 3], ['quantity' => 3]));
        $this->assertSame(ConditionEvaluator::MATCHED, $this->evaluator()->evaluate(['field' => 'quantity', 'operator' => 'neq', 'value' => 3], ['quantity' => 4]));
    }

    public function test_a_missing_field_is_unknown(): void
    {
        $this->assertSame(
            ConditionEvaluator::UNKNOWN,
            $this->evaluator()->evaluate(['field' => 'amount', 'operator' => 'gt', 'value' => 5000], []),
        );
    }

    public function test_a_non_numeric_value_for_a_numeric_field_is_unknown(): void
    {
        $this->assertSame(
            ConditionEvaluator::UNKNOWN,
            $this->evaluator()->evaluate(['field' => 'amount', 'operator' => 'gt', 'value' => 5000], ['amount' => 'a lot']),
        );
    }

    public function test_roles_compare_as_normalised_text(): void
    {
        $config = ['field' => 'requester_role', 'operator' => 'eq', 'value' => 'Manager'];

        $this->assertSame(ConditionEvaluator::MATCHED, $this->evaluator()->evaluate($config, ['requester_role' => 'manager']));
        $this->assertSame(ConditionEvaluator::NOT_MATCHED, $this->evaluator()->evaluate($config, ['requester_role' => 'finance']));
    }

    public function test_an_unknown_operator_does_not_pass(): void
    {
        $this->assertSame(
            ConditionEvaluator::UNKNOWN,
            $this->evaluator()->evaluate(['field' => 'amount', 'operator' => 'between', 'value' => 5000], ['amount' => 6000]),
        );
    }
}
