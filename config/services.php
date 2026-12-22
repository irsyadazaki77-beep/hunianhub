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

    'class_ai' => [
        'base_url' => env('CLASS_AI_BASE_URL', 'https://router.classai.id/v1'),
        'api_key' => env('CLASS_AI_API_KEY'),
        'model' => env('CLASS_AI_MODEL', 'deepseek-v4.1-flash'),
        'daily_quota' => (int) env('CLASS_AI_DAILY_QUOTA', 20),
        'admin_daily_quota' => (int) env('CLASS_AI_ADMIN_DAILY_QUOTA', 50),
    ],

];
