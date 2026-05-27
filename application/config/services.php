<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'wb_remote' => [
        'base_url' => env('WB_REMOTE_BASE_URL', 'http://109.73.206.144:6969'),
        'api_key' => env('WB_REMOTE_API_KEY', ''),
        'timeout' => (int) env('WB_REMOTE_TIMEOUT', 120),
        'rate_limit_per_minute' => (int) env('WB_REMOTE_RATE_LIMIT_PER_MINUTE', 50),
    ],

];
