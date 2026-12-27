<?php

return [
    'ollama' => [
        'model' => env('MEMO_OLLAMA_MODEL', 'qwen3:4b-instruct'),
        'voice_dir' => env('MEMO_VOICE_DIR'),
    ],
    'openai' => [
        'enabled' => env('MEMO_AI_ENABLED', false),
        'key' => env('OPENAI_API_KEY'),
        'model' => env('MEMO_OPENAI_MODEL'),
        'activity_image_model' => env('MEMO_OPENAI_ACTIVITY_IMAGE_MODEL') ?: 'gpt-image-1',
    ],
    'livekit' => [
        'url' => env('LIVEKIT_URL'),
        'key' => env('LIVEKIT_API_KEY'),
        'secret' => env('LIVEKIT_API_SECRET'),
    ],
];
