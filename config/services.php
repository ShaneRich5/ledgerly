<?php

declare(strict_types=1);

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

    /*
     * Puck Cloud, behind the /api/puck proxy. The key is a secret credential and
     * stays server-side; the browser never sees it. The version headers are
     * coupled to the @puckeditor/plugin-ai version installed in package.json —
     * bump them together.
     */
    'puck' => [
        'key' => env('PUCK_API_KEY'),
        'host' => env('PUCK_API_HOST', 'https://cloud.puckeditor.com/api'),
        'api_version' => env('PUCK_API_VERSION', 'v2'),
        'client_version' => env('PUCK_CLIENT_VERSION', '0.8.3'),
        'context' => env('PUCK_AI_CONTEXT'),
        // Per-user allowance on the proxy, so one account can't run up the bill.
        'requests_per_minute' => (int) env('PUCK_AI_REQUESTS_PER_MINUTE', 20),
        'requests_per_day' => (int) env('PUCK_AI_REQUESTS_PER_DAY', 200),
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

];
