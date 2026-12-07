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

    'payment' => [
        'default' => env('PAYMENT_DRIVER', 'paymob'),
    ],

    'paymob' => [
        'secret_key' => env('PAYMOB_SECRET_KEY', ''),
        'public_key' => env('PAYMOB_PUBLIC_KEY', ''),
        'hmac_secret' => env('PAYMOB_HMAC_SECRET', ''),
        'base_url' => env('PAYMOB_BASE_URL', 'https://accept.paymob.com'),
        'intention_api_url' => env('PAYMOB_INTENTION_API_URL', 'https://accept.paymob.com/v1/intention/'),
        'notification_url' => env('PAYMOB_NOTIFICATION_URL', ''),
        'redirection_url' => env('PAYMOB_REDIRECTION_URL', ''),
        'integration_ids' => array_values(array_map(
            'intval',
            array_filter(explode(',', (string) env('PAYMOB_INTEGRATION_IDS', '')))
        )),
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

];
