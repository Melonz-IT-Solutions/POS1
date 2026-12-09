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

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id'   => env('TELEGRAM_CHAT_ID'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'xendit' => [
        'secret_key'    => env('XENDIT_SECRET_KEY'),
        'webhook_token' => env('XENDIT_WEBHOOK_TOKEN'),
        'api_url'       => env('XENDIT_API_URL', 'https://api.xendit.co'),
    ],

    'calendly' => [
        'token'                => env('CALENDLY_TOKEN'),
        'event_url'            => env('CALENDLY_EVENT_URL'),
        'webhook_signing_key'  => env('CALENDLY_WEBHOOK_SIGNING_KEY'),
        'user_uri'             => env('CALENDLY_USER_URI'),
        'organization_uri'     => env('CALENDLY_ORGANIZATION_URI'),
    ],

    'booking' => [
        'provider' => env('BOOKING_PROVIDER', 'email'),
    ],

];
