<?php

return [
    'provider' => env('AI_PROVIDER', 'gemini'),

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY', ''),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'base_url' => rtrim((string) env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'), '/'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 60),
    ],

    'search_provider' => env('SEARCH_PROVIDER', 'gemini_grounding'),

    'ingestion_mode' => env('INGESTION_MODE', 'sync'),

    'ingestion' => [
        'max_http_bytes' => (int) env('INGESTION_MAX_HTTP_BYTES', 2097152),
        'http_timeout' => (int) env('INGESTION_HTTP_TIMEOUT', 15),
        'user_agent' => env('INGESTION_USER_AGENT', 'AIBuildsMyWebsiteBot/1.0 (+https://example.com)'),
    ],
];
