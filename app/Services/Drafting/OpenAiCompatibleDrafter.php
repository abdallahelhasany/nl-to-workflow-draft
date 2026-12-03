<?php

namespace App\Services\Drafting;

use App\Enums\StepType;
use App\Enums\TriggerKind;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Real HTTP adapter for any OpenAI-compatible chat completion endpoint.
 *
 * It is wired through config/workflows.php and never used by the demo. The
 * model is asked for a JSON object; anything that is not usable JSON, or a
 * failed call, raises DrafterUnavailableException so the UI can say so instead
 * of inventing a draft.
 */
final class OpenAiCompatibleDrafter implements WorkflowDrafter
{
    public function name(): string
    {
        return 'openai-http';
    }

    public function draft(string $request): DraftProposal
    {
        $config = config('workflows.http');

        if (empty($config['api_key'])) {
            throw DrafterUnavailableException::because('no API key is configured for the HTTP drafter.');
        }

        try {
            $response = Http::withToken($config['api_key'])
                ->acceptJson()
                ->timeout((int) ($config['timeout'] ?? 30))
                ->post(rtrim((string) $config['base_url'], '/').'/chat/completions', [
                    'model' => $config['model'],
                    'temperature' => 0,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $this->systemPrompt()],
                        ['role' => 'user', 'content' => $request],
                    ],
                ]);
        } catch (ConnectionException $e) {
            throw DrafterUnavailableException::because('the endpoint could not be reached.');
        }

        if (! $response->successful()) {
            throw DrafterUnavailableException::because('the endpoint answered with HTTP '.$response->status().'.');
        }

        $content = $response->json('choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw DrafterUnavailableException::because('the endpoint returned an empty answer.');
        }

        return $this->proposalFromJson($request, $content);
    }

    private function proposalFromJson(string $request, string $content): DraftProposal
    {
        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            throw DrafterUnavailableException::because('the answer was not valid JSON.');
        }

        $steps = [];
        foreach (($decoded['steps'] ?? []) as $row) {
            $type = StepType::tryFrom((string) ($row['type'] ?? ''));

            if ($type === null) {
                continue;
            }

            $steps[] = new ProposedStep(
                type: $type,
                title: (string) ($row['title'] ?? $type->label()),
                config: is_array($row['config'] ?? null) ? $row['config'] : [],
                confidence: (float) ($row['confidence'] ?? 0.5),
                reviewNote: isset($row['review_note']) ? (string) $row['review_note'] : null,
                sourceText: (string) ($row['source_text'] ?? ''),
            );
        }

        $unparsed = [];
        foreach (($decoded['unparsed'] ?? []) as $index => $row) {
            $text = is_array($row) ? (string) ($row['text'] ?? '') : (string) $row;

            if (trim($text) !== '') {
                $unparsed[] = new UnparsedSpan($text, is_array($row) ? (string) ($row['reason'] ?? 'unknown_terms') : 'unknown_terms', $index);
            }
        }

        $confidence = isset($decoded['confidence']) ? (float) $decoded['confidence'] : 0.5;

        return new DraftProposal(
            name: (string) ($decoded['name'] ?? 'Drafted workflow'),
            triggerKind: TriggerKind::tryFrom((string) ($decoded['trigger_kind'] ?? 'event')) ?? TriggerKind::Event,
            triggerLabel: (string) ($decoded['trigger_label'] ?? 'Manual start'),
            steps: $steps,
            unparsed: $unparsed,
            warnings: array_values(array_map('strval', (array) ($decoded['warnings'] ?? []))),
            confidence: max(0.0, min(1.0, $confidence)),
            language: (string) ($decoded['language'] ?? 'en'),
            parser: $this->name(),
        );
    }

    private function systemPrompt(): string
    {
        return <<<'PROMPT'
You turn a plain-language request (Arabic, English or mixed) into a workflow draft.
Answer with one JSON object and nothing else, using exactly these keys:
{"name": string, "trigger_kind": "event"|"schedule", "trigger_label": string,
 "language": "en"|"ar", "confidence": 0..1, "warnings": [string],
 "steps": [{"type": "condition"|"approval"|"notification"|"task"|"delay",
            "title": string, "config": object, "confidence": 0..1,
            "review_note": string|null, "source_text": string}],
 "unparsed": [{"text": string, "reason": "no_action"|"unknown_terms"|"unplaced"}]}
Step configs: condition {field, operator, value}; approval {approver};
notification {channel, recipient, template}; task {assignee, instruction};
delay {amount, unit}. Never invent a step you are not confident about: put the
phrase you could not place in "unparsed" with the user's exact words.
PROMPT;
    }
}
