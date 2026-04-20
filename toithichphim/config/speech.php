<?php

return [
    'provider' => getenv('SPEECH_PROVIDER') ?: 'openai',
    'api_key' => getenv('OPENAI_API_KEY') ?: '',
    'endpoint' => getenv('SPEECH_API_ENDPOINT') ?: 'https://api.openai.com/v1/audio/transcriptions',
    'model' => getenv('SPEECH_MODEL') ?: 'gpt-4o-mini-transcribe',
    'timeout' => (int) (getenv('SPEECH_TIMEOUT') ?: 60),
    'max_upload_size' => 10 * 1024 * 1024,
    'allowed_mime_types' => [
        'audio/webm',
        'audio/webm;codecs=opus',
        'audio/ogg',
        'audio/ogg;codecs=opus',
        'audio/mpeg',
        'audio/mp3',
        'audio/mp4',
        'audio/wav',
        'audio/x-wav',
        'audio/m4a',
    ],
];
