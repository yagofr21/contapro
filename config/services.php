<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'brapi' => [
        'url' => env('BRAPI_URL', 'https://brapi.dev/api'),
        'token' => env('BRAPI_TOKEN'),
        'timeout' => (int) env('BRAPI_TIMEOUT', 10),
        'connect_timeout' => (int) env('BRAPI_CONNECT_TIMEOUT', 3),
        'requests_per_minute' => (int) env('BRAPI_REQUESTS_PER_MINUTE', 10),
    ],

    'bcb' => [
        'cdi_url' => env('BCB_CDI_URL', 'https://api.bcb.gov.br/dados/serie/bcdata.sgs.12/dados'),
        'timeout' => (int) env('BCB_TIMEOUT', 10),
        'connect_timeout' => (int) env('BCB_CONNECT_TIMEOUT', 3),
    ],

];
