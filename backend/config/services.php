<?php

return [
    'ai' => [
        'provider' => env('AI_PROVIDER', 'ollama'),
        'api_key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL', 'codellama'),
        'endpoint' => env('AI_ENDPOINT', 'http://localhost:11434'),
    ],

    'github' => [
        'token' => env('GITHUB_TOKEN'),
    ],

    'ollama' => [
        'endpoint' => env('OLLAMA_ENDPOINT', 'http://localhost:11434'),
        'model' => env('OLLAMA_MODEL', 'codellama'),
    ],
];
