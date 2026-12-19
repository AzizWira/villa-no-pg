<?php

return [
    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4.1-mini'),
    ],
    'binderbyte' => [
        'key' => env('BINDERBYTE_API_KEY'),
    ],
];
