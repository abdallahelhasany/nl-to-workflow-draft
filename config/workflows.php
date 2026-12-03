<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Drafter driver
    |--------------------------------------------------------------------------
    |
    | "local" is the deterministic bilingual rule-based parser: no API key, no
    | network, fully testable. "http" calls an OpenAI-compatible chat endpoint
    | configured below. The demo ships with "local".
    |
    */

    'drafter' => env('WORKFLOW_DRAFTER', 'local'),

    'http' => [
        'base_url' => env('WORKFLOW_DRAFTER_BASE_URL', 'https://api.openai.com/v1'),
        'api_key' => env('WORKFLOW_DRAFTER_API_KEY'),
        'model' => env('WORKFLOW_DRAFTER_MODEL', 'gpt-4o-mini'),
        'timeout' => (int) env('WORKFLOW_DRAFTER_TIMEOUT', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Confidence
    |--------------------------------------------------------------------------
    |
    | A step drafted below this score is flagged for review instead of being
    | treated as understood.
    |
    */

    'confidence' => [
        'low' => 0.60,
    ],

    'limits' => [
        'request_min' => 10,
        'request_max' => 2000,
        'steps_max' => 20,
    ],

    'preview' => [
        'max_delay_days' => 365,
    ],
];
