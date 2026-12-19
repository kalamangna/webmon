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

    'telegram-bot-api' => [
        'token' => env('TELEGRAM_BOT_TOKEN', ''),
        'chat_id' => env('TELEGRAM_CHAT_ID', ''),
    ],

    'sinjai_emails' => [
        'url' => env('SINJAI_EMAILS_API_URL', ''),
        'token' => env('SINJAI_EMAILS_API_TOKEN', ''),
    ],

    'hostinger' => [
        'tokens' => array_values(array_unique(array_filter(array_map(
            'trim',
            explode(',', (string) env('HOSTINGER_API_TOKENS', env('HOSTINGER_API_TOKEN', '')))
        )))),
        'warning_days' => array_values(array_filter(
            array_map('intval', explode(',', (string) env('HOSTINGER_EXPIRY_WARNING_DAYS', '90,30,14,7,3,1'))),
            fn (int $day): bool => $day > 0
        )),
        'timeout' => (int) env('HOSTINGER_TIMEOUT', 15),
    ],

];
