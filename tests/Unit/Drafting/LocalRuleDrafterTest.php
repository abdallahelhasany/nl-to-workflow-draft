<?php

namespace Tests\Unit\Drafting;

use App\Enums\StepType;
use App\Services\Drafting\ClauseSegmenter;
use App\Services\Drafting\DurationReader;
use App\Services\Drafting\Lexicon;
use App\Services\Drafting\LocalRuleDrafter;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class LocalRuleDrafterTest extends TestCase
{
    private function drafter(): LocalRuleDrafter
    {
        $lexicon = new Lexicon;

        return new LocalRuleDrafter($lexicon, new ClauseSegmenter, new DurationReader($lexicon));
    }

    public function test_english_request_produces_the_ordered_steps_and_approver(): void
    {
        $proposal = $this->drafter()->draft('any invoice over 5000 needs my approval then finance checks it');

        $this->assertSame(
            [StepType::Condition, StepType::Approval, StepType::Task],
            array_map(fn ($step) => $step->type, $proposal->steps),
        );

        $this->assertSame('owner', $proposal->steps[1]->config['approver']);
        $this->assertSame('finance', $proposal->steps[2]->config['assignee']);
        $this->assertSame('Invoice submitted', $proposal->triggerLabel);
        $this->assertSame('en', $proposal->language);
        $this->assertSame([], $proposal->unparsed);
    }

    public function test_arabic_request_produces_the_ordered_steps(): void
    {
        $proposal = $this->drafter()->draft('لما عميل جديد يسجل، ابعتله رسالة ترحيب وبعد يومين كلمه');

        $this->assertSame(
            [StepType::Notification, StepType::Delay, StepType::Task],
            array_map(fn ($step) => $step->type, $proposal->steps),
        );

        $this->assertSame('customer', $proposal->steps[0]->config['recipient']);
        $this->assertSame('welcome', $proposal->steps[0]->config['template']);
        $this->assertSame(2, $proposal->steps[1]->config['amount']);
        $this->assertSame('day', $proposal->steps[1]->config['unit']);
        $this->assertSame('ar', $proposal->language);
        $this->assertSame('تسجيل عميل جديد', $proposal->triggerLabel);
        $this->assertSame([], $proposal->unparsed);
    }

    public function test_an_amount_threshold_is_extracted_as_a_numeric_condition(): void
    {
        $proposal = $this->drafter()->draft('when an invoice arrives, if the amount is over 5000 ask finance to approve it');

        $condition = $proposal->steps[0];

        $this->assertSame(StepType::Condition, $condition->type);
        $this->assertSame('amount', $condition->config['field']);
        $this->assertSame('gt', $condition->config['operator']);
        $this->assertSame(5000, $condition->config['value']);
        $this->assertIsInt($condition->config['value']);
    }

    public function test_an_unrecognised_clause_is_reported_with_its_exact_text(): void
    {
        $proposal = $this->drafter()->draft('when a support ticket is created, notify the team on slack, and escalate if the customer is angry');

        $this->assertSame(
            ['escalate if the customer is angry'],
            array_map(fn ($span) => $span->text, $proposal->unparsed),
        );
        $this->assertSame('no_action', $proposal->unparsed[0]->reason);
    }

    public function test_a_missing_trigger_phrase_is_inferred_and_explained(): void
    {
        $proposal = $this->drafter()->draft('any invoice over 5000 needs my approval');

        $this->assertSame('Invoice submitted', $proposal->triggerLabel);
        $this->assertNotEmpty($proposal->warnings);
        $this->assertStringContainsString('Invoice submitted', implode(' ', $proposal->warnings));
    }

    public function test_an_empty_request_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->drafter()->draft('   ');
    }

    public function test_thousands_separators_and_k_suffix_are_understood(): void
    {
        $this->assertSame(5000, $this->drafter()->draft('invoice over 5,000 needs approval from finance')->steps[0]->config['value']);
        $this->assertSame(12000, $this->drafter()->draft('invoice over 12k needs approval from finance')->steps[0]->config['value']);
    }

    public function test_arabic_indic_digits_are_understood(): void
    {
        $proposal = $this->drafter()->draft('فاتورة أكتر من ٥٠٠٠ محتاجة موافقة المالية');

        $this->assertSame(5000, $proposal->steps[0]->config['value']);
    }

    public function test_or_more_becomes_at_least(): void
    {
        $proposal = $this->drafter()->draft('when an order is placed, if the total is 5000 or more notify the manager');

        $condition = $proposal->steps[0];

        $this->assertSame(StepType::Condition, $condition->type);
        $this->assertSame('gte', $condition->config['operator']);
        $this->assertSame(5000, $condition->config['value']);
    }

    public function test_an_approval_without_an_approver_is_flagged_instead_of_guessed(): void
    {
        $proposal = $this->drafter()->draft('when an invoice arrives, approve it');

        $approval = $proposal->steps[0];

        $this->assertSame(StepType::Approval, $approval->type);
        $this->assertSame('owner', $approval->config['approver']);
        $this->assertLessThan(0.6, $approval->confidence);
        $this->assertNotNull($approval->reviewNote);
    }

    public function test_delays_are_read_in_both_languages(): void
    {
        $english = $this->drafter()->draft('when a customer signs up, after a week send a reminder email to the customer');
        $this->assertSame(StepType::Delay, $english->steps[0]->type);
        $this->assertSame(1, $english->steps[0]->config['amount']);
        $this->assertSame('week', $english->steps[0]->config['unit']);

        $arabic = $this->drafter()->draft('لما عميل جديد يسجل، بعد 3 أيام ابعت إيميل للعميل');
        $this->assertSame(3, $arabic->steps[0]->config['amount']);
        $this->assertSame('day', $arabic->steps[0]->config['unit']);
    }

    public function test_notification_channel_and_message_kind_are_detected(): void
    {
        $proposal = $this->drafter()->draft('when a payment is received, send a thank you whatsapp message to the customer');

        $notification = $proposal->steps[0];

        $this->assertSame(StepType::Notification, $notification->type);
        $this->assertSame('whatsapp', $notification->config['channel']);
        $this->assertSame('thank_you', $notification->config['template']);
        $this->assertSame('customer', $notification->config['recipient']);
    }

    public function test_a_mixed_language_request_keeps_both_actions(): void
    {
        $proposal = $this->drafter()->draft('when a new invoice arrives, ابعت إيميل للعميل وبعدها راجعها');

        $types = array_map(fn ($step) => $step->type, $proposal->steps);

        $this->assertContains(StepType::Notification, $types);
        $this->assertContains(StepType::Task, $types);
        $this->assertContains($proposal->language, ['en', 'ar']);
    }

    public function test_a_request_with_no_recognisable_action_returns_no_steps_and_says_so(): void
    {
        $proposal = $this->drafter()->draft('handle the refund dispute for the angry client please');

        $this->assertSame([], $proposal->steps);
        $this->assertNotEmpty($proposal->unparsed);
        $this->assertNotEmpty($proposal->warnings);
        $this->assertLessThan(0.2, $proposal->confidence);
    }
}
