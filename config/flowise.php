<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Flowise Chatbot Configuration
    |--------------------------------------------------------------------------
    | Docs: https://docs.flowiseai.com/api-reference
    | Cloud: https://cloud.flowiseai.com
    */

    'api_url' => env('FLOWISE_URL', 'http://localhost:3000'),

    'chatflow_id' => env('FLOWISE_CHATFLOW_ID'),

    'api_key' => env('FLOWISE_API_KEY'),
];
