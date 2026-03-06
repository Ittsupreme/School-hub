<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Cal.com API Configuration
    |--------------------------------------------------------------------------
    | API v2 docs: https://cal.com/docs/api-reference/v2/introduction
    */

    'api_key' => env('CAL_API_KEY'),

    'api_url' => env('CAL_API_URL', 'https://api.cal.com/v2'),

    // Event type ID for school events (create one in your Cal.com dashboard)
    'event_type_id' => env('CAL_EVENT_TYPE_ID'),
];
