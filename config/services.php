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

    'messaging' => [
        'driver' => env('MESSAGING_DRIVER', 'sandbox'), // 'sandbox' | 'http_webhook'
        'webhook_url' => env('MESSAGING_WEBHOOK_URL'),
        'webhook_token' => env('MESSAGING_WEBHOOK_TOKEN'),
        'whatsapp_from' => env('MESSAGING_WHATSAPP_FROM'),
        'sms_sender_id' => env('MESSAGING_SMS_SENDER_ID', 'EduCore'),
    ],

];
