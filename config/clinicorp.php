<?php

declare(strict_types=1);

return [
    'username' => env('CLINICORP_USERNAME'),
    'token' => env('CLINICORP_TOKEN'),
    'subscriber_id' => env('CLINICORP_SUBSCRIBER_ID'),
    'base_url' => env('CLINICORP_BASE_URL', 'https://api.clinicorp.com/rest/v1'),
    'timeout' => (float) env('CLINICORP_TIMEOUT', 15),
    'user_agent' => env('CLINICORP_USER_AGENT', 'kelver/clinicorp-php'),
];
