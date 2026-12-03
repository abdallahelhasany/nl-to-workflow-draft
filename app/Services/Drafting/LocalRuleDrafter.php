<?php

namespace App\Services\Drafting;

use App\Enums\StepType;
use App\Enums\TriggerKind;
use App\Support\Text;
use InvalidArgumentException;

/**
 * Deterministic, offline drafter.
 *
 * It segments the request into clauses, then runs one matcher per step type over
 * the words of each clause (trigger, condition, approval, notification, task,
 * delay), keeps the matches that do not overlap, and reports everything it could
 * not place as an unparsed span with the user's exact wording. No model, no
 * network, no randomness: the same request always produces the same draft.
 */
final class LocalRuleDrafter implements WorkflowDrafter
{
    private const CONFIDENCE_FLOOR = 0.3;

    public function __construct(
        private readonly Lexicon $lexicon,
        private readonly ClauseSegmenter $segmenter,
        private readonly DurationReader $durations,
    ) {}

    public function name(): string
    {
        return 'local';
    }

    public function draft(string $request): DraftProposal
    {
        $request = trim($request);

        if ($request === '') {
            throw new InvalidArgumentException('A request is required to draft a workflow.');
        }

        $language = Text::detectLanguage($request);
        $steps = [];
        $unparsed = [];
        $warnings = [];
        $entity = null;
        $triggerLabel = null;

        foreach ($this->segmenter->segment($request) as $segment) {
            $tokens = Text::tokens($segment['text']);

            if ($tokens === []) {
                continue;
            }

            $clauseLanguage = Text::detectLanguage($segment['text']);
            $consumed = [];
            $clauseEntity = $this->detectEntity($tokens);
            $entity ??= $clauseEntity;

            $triggerIndex = $this->triggerIndexAtStart($tokens);
            if ($triggerIndex !== null && $triggerLabel === null) {
                $consumed[$triggerIndex] = true;

                if ($clauseEntity !== null) {
                    $triggerLabel = $this->lexicon->entityLabel($clauseEntity, $clauseLanguage);
                } else {
                    $triggerLabel = $clauseLanguage === 'ar' ? 'حدث غير محدد' : 'Unspecified event';
                    $warnings[] = $clauseLanguage === 'ar'
                        ? 'تم التعرف على كلمة الشرط، لكن الحدث اللي بيبدأ العملية غير واضح.'
                        : 'A trigger word was found, but the event that starts the workflow is unclear.';
                }
            }

            $matches = array_merge(
                $this->matchConditions($tokens, $clauseLanguage),
                $this->matchApproval($tokens, $clauseLanguage),
                $this->matchNotification($tokens, $clauseLanguage, $clauseEntity ?? $entity),
                $this->matchTask($tokens, $clauseLanguage),
                $this->matchDelay($tokens, $clauseLanguage),
            );

            usort($matches, fn (StepMatch $a, StepMatch $b) => [$a->from, $a->priority] <=> [$b->from, $b->priority]);

            $clauseSteps = 0;
            foreach ($matches as $match) {
                if ($this->overlaps($consumed, $match->from, $match->to)) {
                    continue;
                }

                for ($i = $match->from; $i <= $match->to; $i++) {
                    $consumed[$i] = true;
                }

                $steps[] = new ProposedStep(
                    type: $match->type,
                    title: $match->title,
                    config: $match->config,
                    confidence: $match->confidence,
                    reviewNote: $match->reviewNote,
                    sourceText: $this->spanText($segment['text'], $tokens, $match->sourceStart(), $match->sourceEnd()),
                );
                $clauseSteps++;
            }

            if ($clauseSteps === 0 && $triggerIndex === null) {
                $unparsed[] = new UnparsedSpan(trim($segment['text']), 'no_action', count($unparsed));
            } elseif ($clauseSteps > 0) {
                foreach ($this->unknownRuns($segment['text'], $tokens, $consumed) as $span) {
                    $unparsed[] = new UnparsedSpan($span['text'], $span['reason'], count($unparsed));
                }
            }
        }

        $triggerInferred = false;
        if ($triggerLabel === null) {
            $triggerInferred = true;
            if ($entity !== null) {
                $triggerLabel = $this->lexicon->entityLabel($entity, $language);
                $warnings[] = $language === 'ar'
                    ? 'مفيش صيغة شرط صريحة، فافترضنا إن العملية بتبدأ عند: '.$triggerLabel.'.'
                    : 'No explicit trigger phrase, so the workflow was assumed to start at: '.$triggerLabel.'.';
            } else {
                $triggerLabel = $language === 'ar' ? 'بداية يدوية' : 'Manual start';
                $warnings[] = $language === 'ar'
                    ? 'مفيش حدث واضح بيبدأ العملية، فالعملية هتتسجل ببداية يدوية.'
                    : 'No clear starting event, so the workflow is saved with a manual start.';
            }
        }

        if ($steps === []) {
            $warnings[] = $language === 'ar'
                ? 'النظام ملقاش أي خطوة يقدر ينفذها. اكتب الطلب بصيغة أوضح، أو ضيف الخطوات يدويًا.'
                : 'No step could be recognised. Rephrase the request, or add the steps by hand.';
        }

        $confidence = $this->overallConfidence($steps, $triggerInferred);

        return new DraftProposal(
            name: $this->suggestName($entity, $steps, $language),
            triggerKind: TriggerKind::Event,
            triggerLabel: $triggerLabel,
            steps: $steps,
            unparsed: $unparsed,
            warnings: $warnings,
            confidence: $confidence,
            language: $language,
            parser: $this->name(),
        );
    }

    /**
     * A trigger word only counts at the start of a clause ("when ...", "لما ..."),
     * so "escalate if the customer is angry" is not mistaken for a trigger.
     *
     * @param  array<int, array{norm:string}>  $tokens
     */
    private function triggerIndexAtStart(array $tokens): ?int
    {
        if ($tokens === []) {
            return null;
        }

        foreach ($this->lexicon->triggerWords() as $word) {
            if ($tokens[0]['norm'] === $word) {
                return 0;
            }
        }

        if (isset($tokens[1])) {
            $pair = $tokens[0]['norm'].' '.$tokens[1]['norm'];
            if ($pair === 'as soon as' || $pair === 'في حاله') {
                return 0;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array{norm:string}>  $tokens
     */
    private function detectEntity(array $tokens): ?string
    {
        foreach ($tokens as $token) {
            $entity = $this->lexicon->entityFor($token['norm']);
            if ($entity !== null) {
                return $entity;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array{norm:string}>  $tokens
     * @return array<int, StepMatch>
     */
    private function matchConditions(array $tokens, string $language): array
    {
        $matches = [];
        $field = $this->detectField($tokens);
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            $comparator = $this->lexicon->comparatorAt($tokens, $i);

            if ($comparator === null) {
                continue;
            }

            $numberIndex = null;
            $value = null;
            $limit = min($count - 1, $i + $comparator['length'] + 1);

            for ($j = $i + $comparator['length']; $j <= $limit; $j++) {
                $number = Text::toNumber($tokens[$j]['norm']);
                if ($number !== null) {
                    $numberIndex = $j;
                    $value = $number;
                    break;
                }
                if ($this->lexicon->fieldFor($tokens[$j]['norm']) !== null) {
                    continue;
                }
                break;
            }

            if ($value === null) {
                continue;
            }

            $to = $numberIndex;
            $from = $i;

            $matches[] = new StepMatch(
                type: StepType::Condition,
                title: $this->conditionTitle($field, $comparator['operator'], $value, $language),
                config: ['field' => $field, 'operator' => $comparator['operator'], 'value' => $value == floor($value) ? (int) $value : $value],
                confidence: 0.95,
                reviewNote: null,
                from: $from,
                to: $to,
                priority: 10,
            );

            $i = $to;
        }

        // "5000 or more" / "5000 وأكتر": the number comes first.
        for ($i = 0; $i < $count; $i++) {
            $value = Text::toNumber($tokens[$i]['norm']);
            if ($value === null || $this->overlapsRange($matches, $i)) {
                continue;
            }

            $operator = null;
            if (isset($tokens[$i + 2]) && $tokens[$i + 1]['norm'] === 'or' && in_array($tokens[$i + 2]['norm'], ['more', 'above', 'greater'], true)) {
                $operator = 'gte';
            } elseif (isset($tokens[$i + 2]) && $tokens[$i + 1]['norm'] === 'or' && in_array($tokens[$i + 2]['norm'], ['less', 'below', 'fewer'], true)) {
                $operator = 'lte';
            } elseif (isset($tokens[$i + 1]) && in_array($tokens[$i + 1]['norm'], ['او', 'أو'], true) && isset($tokens[$i + 2]) && in_array($tokens[$i + 2]['norm'], ['اكتر', 'اكثر'], true)) {
                $operator = 'gte';
            }

            if ($operator === null) {
                continue;
            }

            $matches[] = new StepMatch(
                type: StepType::Condition,
                title: $this->conditionTitle($field, $operator, $value, $language),
                config: ['field' => $field, 'operator' => $operator, 'value' => $value == floor($value) ? (int) $value : $value],
                confidence: 0.9,
                reviewNote: null,
                from: $i,
                to: $i + 2,
                priority: 10,
            );
        }

        return $matches;
    }

    /**
     * @param  array<int, array{norm:string}>  $tokens
     * @return array<int, StepMatch>
     */
    private function matchApproval(array $tokens, string $language): array
    {
        foreach ($tokens as $i => $token) {
            if (! $this->matchesAny($token['norm'], Lexicon::APPROVAL_WORDS)) {
                continue;
            }

            $role = $this->roleNear($tokens, $i, 4);
            $approver = $role['role'] ?? 'owner';
            $note = null;
            $confidence = 0.93;

            if ($role === null) {
                $confidence = 0.55;
                $note = $language === 'ar'
                    ? 'مفيش موافق محدد في الطلب، فافترضنا إنك الموافق. عدّله لو غلط.'
                    : 'No approver was named in the request, so it was set to you. Change it if that is wrong.';
            }

            return [new StepMatch(
                type: StepType::Approval,
                title: $this->approvalTitle($approver, $language),
                config: ['approver' => $approver],
                confidence: $confidence,
                reviewNote: $note,
                from: $i,
                to: $this->rightmost($i, [$role['index'] ?? null]),
                priority: 20,
                sourceFrom: min($i, $role['index'] ?? $i),
                sourceTo: $this->rightmost($i, [$role['index'] ?? null]),
            )];
        }

        return [];
    }

    /**
     * @param  array<int, array{norm:string}>  $tokens
     * @return array<int, StepMatch>
     */
    private function matchNotification(array $tokens, string $language, ?string $entity): array
    {
        foreach ($tokens as $i => $token) {
            if (! $this->matchesAny($token['norm'], Lexicon::NOTIFICATION_WORDS)) {
                continue;
            }

            $role = $this->roleNear($tokens, $i, 4);
            $channel = $this->channelNear($tokens, $i, 4);
            $kind = $this->kindNear($tokens, $i, 4);
            $confidence = 0.9;
            $note = null;

            $recipient = $role['role'] ?? null;
            if ($recipient === null) {
                if ($entity === 'customer') {
                    $recipient = 'customer';
                    $confidence = 0.84;
                } else {
                    $recipient = 'requester';
                    $confidence = 0.68;
                    $note = $language === 'ar'
                        ? 'مفيش مستلم محدد، فافترضنا إن الرسالة رايحة لمقدم الطلب.'
                        : 'No recipient was named, so the message was addressed to the requester.';
                }
            }

            return [new StepMatch(
                type: StepType::Notification,
                title: $this->notificationTitle($recipient, $channel['channel'] ?? 'in_app', $kind['kind'] ?? null, $language),
                config: array_filter([
                    'channel' => $channel['channel'] ?? 'in_app',
                    'recipient' => $recipient,
                    'template' => $kind['kind'] ?? null,
                ], fn ($value) => $value !== null),
                confidence: $channel !== null ? $confidence : $confidence - 0.05,
                reviewNote: $note,
                from: $i,
                to: $this->rightmost($i, [$role['index'] ?? null, $channel['index'] ?? null, $kind['index'] ?? null]),
                priority: 30,
                sourceFrom: min(array_filter([$i, $role['index'] ?? null, $channel['index'] ?? null, $kind['index'] ?? null], fn ($value) => $value !== null)),
                sourceTo: $this->rightmost($i, [$role['index'] ?? null, $channel['index'] ?? null, $kind['index'] ?? null]),
            )];
        }

        return [];
    }

    /**
     * @param  array<int, array{norm:string}>  $tokens
     * @return array<int, StepMatch>
     */
    private function matchTask(array $tokens, string $language): array
    {
        foreach ($tokens as $i => $token) {
            if (! $this->matchesAny($token['norm'], Lexicon::TASK_WORDS)) {
                continue;
            }

            $role = $this->roleNear($tokens, $i, 4);
            $assignee = $role['role'] ?? 'owner';
            $note = null;
            $confidence = 0.9;

            if ($role === null) {
                $confidence = 0.72;
                $note = $language === 'ar'
                    ? 'مفيش مسؤول محدد للمهمة، فاتسندت لك.'
                    : 'No assignee was named, so the task was assigned to you.';
            }

            return [new StepMatch(
                type: StepType::Task,
                title: $this->taskTitle($assignee, $language),
                config: ['assignee' => $assignee],
                confidence: $confidence,
                reviewNote: $note,
                from: $i,
                to: $this->rightmost($i, [$role['index'] ?? null]),
                priority: 40,
                sourceFrom: min($i, $role['index'] ?? $i),
                sourceTo: $this->rightmost($i, [$role['index'] ?? null]),
            )];
        }

        return [];
    }

    /**
     * @param  array<int, array{norm:string}>  $tokens
     * @return array<int, StepMatch>
     */
    private function matchDelay(array $tokens, string $language): array
    {
        foreach ($tokens as $i => $token) {
            $isDelayWord = $this->matchesAny($token['norm'], Lexicon::DELAY_WORDS);
            $isUnit = $this->lexicon->unitFor($token['norm']) !== null;

            if (! $isDelayWord && ! $isUnit) {
                continue;
            }

            // A bare unit ("the days are over 10") is not a delay; it needs a
            // duration word before it, a number, or a dual form like "يومين".
            if (! $isDelayWord && ! in_array($token['norm'], ['يومين', 'ساعتين', 'دقيقتين', 'اسبوعين', 'شهرين'], true)) {
                $previous = $tokens[$i - 1]['norm'] ?? null;
                if ($previous === null || Text::toNumber($previous) === null) {
                    continue;
                }
            }

            $duration = $this->durations->readAt($tokens, $i);

            if ($duration === null) {
                continue;
            }

            return [new StepMatch(
                type: StepType::Delay,
                title: $this->delayTitle($duration['amount'], $duration['unit'], $language),
                config: ['amount' => $duration['amount'], 'unit' => $duration['unit']],
                confidence: 0.96,
                reviewNote: null,
                from: min($i, $duration['from']),
                to: max($i, $duration['to']),
                priority: 15,
            )];
        }

        return [];
    }

    /**
     * A step only claims the words of its own phrase: the keyword plus any
     * role, channel or message kind that follows it. Words to the left stay
     * available for the step they belong to.
     *
     * @param  array<int, int|null>  $indices
     */
    private function rightmost(int $keyword, array $indices): int
    {
        $to = $keyword;

        foreach ($indices as $index) {
            if ($index !== null && $index > $to) {
                $to = $index;
            }
        }

        return $to;
    }

    /**
     * @param  array<int, array{norm:string}>  $tokens
     */
    private function detectField(array $tokens): string
    {
        foreach ($tokens as $token) {
            $field = $this->lexicon->fieldFor($token['norm']);
            if ($field !== null) {
                return $field;
            }
        }

        return 'amount';
    }

    /**
     * @param  array<int, array{norm:string}>  $tokens
     * @return array{role:string, index:int}|null
     */
    private function roleNear(array $tokens, int $index, int $window): ?array
    {
        $best = null;

        for ($distance = 0; $distance <= $window; $distance++) {
            foreach ([$index + $distance, $index - $distance] as $candidate) {
                if (! isset($tokens[$candidate])) {
                    continue;
                }

                $role = $this->lexicon->roleFor($tokens[$candidate]['norm']);

                if ($role !== null) {
                    $best = ['role' => $role, 'index' => $candidate];
                    break 2;
                }
            }
        }

        return $best;
    }

    /**
     * @param  array<int, array{norm:string}>  $tokens
     * @return array{channel:string, index:int}|null
     */
    private function channelNear(array $tokens, int $index, int $window): ?array
    {
        for ($distance = 0; $distance <= $window; $distance++) {
            foreach ([$index + $distance, $index - $distance] as $candidate) {
                if (! isset($tokens[$candidate])) {
                    continue;
                }

                $channel = $this->lexicon->channelFor($tokens[$candidate]['norm']);

                if ($channel !== null) {
                    return ['channel' => $channel, 'index' => $candidate];
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, array{norm:string}>  $tokens
     * @return array{kind:string, index:int}|null
     */
    private function kindNear(array $tokens, int $index, int $window): ?array
    {
        for ($distance = 0; $distance <= $window; $distance++) {
            foreach ([$index + $distance, $index - $distance] as $candidate) {
                if (! isset($tokens[$candidate])) {
                    continue;
                }

                $kind = $this->lexicon->messageKindFor($tokens[$candidate]['norm']);

                if ($kind !== null) {
                    return ['kind' => $kind, 'index' => $candidate];
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, array{norm:string}>  $tokens
     */
    private function matchesAny(string $token, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (Text::matches($token, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, bool>  $consumed
     */
    private function overlaps(array $consumed, int $from, int $to): bool
    {
        for ($i = $from; $i <= $to; $i++) {
            if (isset($consumed[$i])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, StepMatch>  $matches
     */
    private function overlapsRange(array $matches, int $index): bool
    {
        foreach ($matches as $match) {
            if ($index >= $match->from && $index <= $match->to) {
                return true;
            }
        }

        return false;
    }

    /**
     * Everything the parser could not place is reported back, grouped into the
     * phrase the user actually wrote: a run that contains a word outside the
     * vocabulary, or a run of three or more content words that no step used.
     *
     * @param  array<int, array{raw:string,norm:string,offset:int,length:int}>  $tokens
     * @param  array<int, bool>  $consumed
     * @return array<int, array{text:string, reason:string}>
     */
    private function unknownRuns(string $text, array $tokens, array $consumed): array
    {
        $unplaced = [];

        foreach ($tokens as $i => $token) {
            if (isset($consumed[$i]) || $this->lexicon->isStopword($token['norm'])) {
                continue;
            }

            $unplaced[$i] = ! $this->lexicon->isKnown($token['norm']);
        }

        if ($unplaced === []) {
            return [];
        }

        $ranges = [];
        $start = null;
        $previous = null;
        $hasUnknown = false;

        foreach ($unplaced as $index => $unknown) {
            if ($start === null) {
                $start = $previous = $index;
                $hasUnknown = $unknown;

                continue;
            }

            if ($index - $previous > 2) {
                $ranges[] = [$start, $previous, $hasUnknown];
                $start = $index;
                $hasUnknown = $unknown;
            } else {
                $hasUnknown = $hasUnknown || $unknown;
            }

            $previous = $index;
        }

        if ($start !== null) {
            $ranges[] = [$start, $previous, $hasUnknown];
        }

        $spans = [];
        foreach ($ranges as [$from, $to, $unknown]) {
            $content = 0;
            for ($i = $from; $i <= $to; $i++) {
                if (! $this->lexicon->isStopword($tokens[$i]['norm'])) {
                    $content++;
                }
            }

            if ($unknown || $content >= 3) {
                $spans[] = [
                    'text' => $this->spanText($text, $tokens, $from, $to),
                    'reason' => $unknown ? 'unknown_terms' : 'unplaced',
                ];
            }
        }

        return $spans;
    }

    /**
     * @param  array<int, array{raw:string,norm:string,offset:int,length:int}>  $tokens
     */
    private function spanText(string $text, array $tokens, int $from, int $to): string
    {
        if (! isset($tokens[$from], $tokens[$to])) {
            return '';
        }

        $start = $tokens[$from]['offset'];
        $length = $tokens[$to]['offset'] + $tokens[$to]['length'] - $start;

        return trim(substr($text, $start, $length));
    }

    /**
     * @param  array<int, ProposedStep>  $steps
     */
    private function overallConfidence(array $steps, bool $triggerInferred): float
    {
        if ($steps === []) {
            return 0.1;
        }

        $sum = array_sum(array_map(fn (ProposedStep $step) => $step->confidence, $steps));
        $average = $sum / count($steps);

        if ($triggerInferred) {
            $average -= 0.05;
        }

        return round(max(self::CONFIDENCE_FLOOR, min(0.98, $average)), 3);
    }

    /**
     * @param  array<int, ProposedStep>  $steps
     */
    private function suggestName(?string $entity, array $steps, string $language): string
    {
        $noun = $this->lexicon->entityNoun($entity ?? '', $language);
        $types = array_map(fn (ProposedStep $step) => $step->type, $steps);

        $actionEn = match (true) {
            in_array(StepType::Approval, $types, true) => 'approval',
            in_array(StepType::Notification, $types, true) => 'notification',
            in_array(StepType::Task, $types, true) => 'handoff',
            in_array(StepType::Condition, $types, true) => 'rules',
            in_array(StepType::Delay, $types, true) => 'follow-up',
            default => 'workflow',
        };

        $actionAr = match (true) {
            in_array(StepType::Approval, $types, true) => 'موافقة',
            in_array(StepType::Notification, $types, true) => 'إشعار',
            in_array(StepType::Task, $types, true) => 'مهمة',
            in_array(StepType::Condition, $types, true) => 'قواعد',
            in_array(StepType::Delay, $types, true) => 'متابعة',
            default => 'سير عمل',
        };

        $threshold = null;
        foreach ($steps as $step) {
            if ($step->type === StepType::Condition && isset($step->config['value'])) {
                $threshold = $step->config['value'];
                break;
            }
        }

        if ($language === 'ar') {
            return trim($actionAr.' '.$noun.($threshold !== null ? ' فوق '.number_format((float) $threshold) : ''));
        }

        return trim($noun.' '.$actionEn.($threshold !== null ? ' over '.number_format((float) $threshold) : ''));
    }

    private function conditionTitle(string $field, string $operator, float $value, string $language): string
    {
        $fieldEn = match ($field) {
            'quantity' => 'Quantity',
            'requester_role' => 'Requester role',
            'days_waiting' => 'Days waiting',
            default => 'Amount',
        };
        $fieldAr = match ($field) {
            'quantity' => 'الكمية',
            'requester_role' => 'دور مقدم الطلب',
            'days_waiting' => 'أيام الانتظار',
            default => 'المبلغ',
        };
        $operatorEn = match ($operator) {
            'gt' => 'is over',
            'gte' => 'is at least',
            'lt' => 'is under',
            'lte' => 'is at most',
            'eq' => 'equals',
            default => 'is',
        };
        $operatorAr = match ($operator) {
            'gt' => 'أكبر من',
            'gte' => 'على الأقل',
            'lt' => 'أقل من',
            'lte' => 'على الأكثر',
            'eq' => 'يساوي',
            default => 'يساوي',
        };
        $number = number_format($value, $value == floor($value) ? 0 : 2);

        return $language === 'ar'
            ? trim($fieldAr.' '.$operatorAr.' '.$number)
            : trim($fieldEn.' '.$operatorEn.' '.$number);
    }

    private function approvalTitle(string $approver, string $language): string
    {
        if ($language === 'ar') {
            return $approver === 'owner' ? 'موافقتك' : 'موافقة من '.$this->roleLabelAr($approver);
        }

        return $approver === 'owner' ? 'Your approval' : 'Approval from '.$this->roleLabelEn($approver);
    }

    private function notificationTitle(string $recipient, string $channel, ?string $kind, string $language): string
    {
        $channelEn = match ($channel) {
            'email' => 'email',
            'sms' => 'SMS',
            'whatsapp' => 'WhatsApp',
            'slack' => 'Slack',
            default => 'in-app message',
        };
        $channelAr = match ($channel) {
            'email' => 'بريد إلكتروني',
            'sms' => 'رسالة SMS',
            'whatsapp' => 'واتساب',
            'slack' => 'سلاك',
            default => 'رسالة داخل التطبيق',
        };
        $kindEn = match ($kind) {
            'welcome' => 'welcome ',
            'reminder' => 'reminder ',
            'confirmation' => 'confirmation ',
            'thank_you' => 'thank-you ',
            default => '',
        };
        $kindAr = match ($kind) {
            'welcome' => 'ترحيب ',
            'reminder' => 'تذكير ',
            'confirmation' => 'تأكيد ',
            'thank_you' => 'شكر ',
            default => '',
        };

        $suffixAr = $channel === 'in_app' ? '' : ' عبر '.$channelAr;
        $suffixEn = $channel === 'in_app' ? '' : ' via '.$channelEn;

        if ($language === 'ar') {
            return 'إرسال رسالة '.$kindAr.'إلى '.$this->roleLabelAr($recipient).$suffixAr;
        }

        return 'Send a '.$kindEn.'message to '.$this->roleLabelEn($recipient).$suffixEn;
    }

    private function taskTitle(string $assignee, string $language): string
    {
        if ($language === 'ar') {
            return $assignee === 'owner' ? 'مهمة لك' : 'مهمة لـ '.$this->roleLabelAr($assignee);
        }

        return 'Task for '.$this->roleLabelEn($assignee);
    }

    private function delayTitle(int $amount, string $unit, string $language): string
    {
        if ($language === 'ar') {
            $word = match (true) {
                $unit === 'minute' && $amount === 1 => 'دقيقة',
                $unit === 'minute' && $amount === 2 => 'دقيقتين',
                $unit === 'minute' => $amount.' دقائق',
                $unit === 'hour' && $amount === 1 => 'ساعة',
                $unit === 'hour' && $amount === 2 => 'ساعتين',
                $unit === 'hour' => $amount.' ساعات',
                $unit === 'day' && $amount === 1 => 'يوم',
                $unit === 'day' && $amount === 2 => 'يومين',
                $unit === 'day' => $amount.' أيام',
                $unit === 'week' && $amount === 1 => 'أسبوع',
                $unit === 'week' && $amount === 2 => 'أسبوعين',
                $unit === 'week' => $amount.' أسابيع',
                $unit === 'month' && $amount === 1 => 'شهر',
                $unit === 'month' && $amount === 2 => 'شهرين',
                default => $amount.' شهور',
            };

            return 'انتظار '.$word;
        }

        return 'Wait '.$amount.' '.($amount === 1 ? $unit : $unit.'s');
    }

    private function roleLabelEn(string $role): string
    {
        return match ($role) {
            'owner' => 'you',
            'finance' => 'finance',
            'manager' => 'the manager',
            'hr' => 'HR',
            'legal' => 'legal',
            'executive' => 'the executive team',
            'team' => 'the team',
            'requester' => 'the requester',
            'customer' => 'the customer',
            default => $role,
        };
    }

    private function roleLabelAr(string $role): string
    {
        return match ($role) {
            'owner' => 'أنت',
            'finance' => 'المالية',
            'manager' => 'المدير',
            'hr' => 'الموارد البشرية',
            'legal' => 'القانونية',
            'executive' => 'الإدارة العليا',
            'team' => 'الفريق',
            'requester' => 'مقدم الطلب',
            'customer' => 'العميل',
            default => $role,
        };
    }
}
