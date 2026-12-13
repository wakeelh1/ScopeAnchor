<?php

return [
    // The AI provider and models used to check client requests.
    // Change them in .env without touching the code.
    'ai_provider' => env('SCOPE_AI_PROVIDER', 'gemini'),
    'ai_model' => env('SCOPE_AI_MODEL', 'gemini-3.5-flash-lite'),
    'ai_fallback_model' => env('SCOPE_AI_FALLBACK_MODEL', 'gemini-3.1-flash-lite'),

    // Seconds to wait for each AI call. Two tries must fit inside the PHP time limit.
    'ai_timeout' => (int) env('SCOPE_AI_TIMEOUT', 12),
];
