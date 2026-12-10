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

    'whatsapp_cloud' => [
        'access_token' => env('WHATSAPP_CLOUD_API_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'api_version' => env('WHATSAPP_CLOUD_API_VERSION', 'v23.0'),
        'reminder_template' => env('WHATSAPP_REMINDER_TEMPLATE', 'recuerda_tu_cita_bro'),
        'reminder_language' => env('WHATSAPP_REMINDER_LANGUAGE', 'es_EC'),
    ],

    'vercel' => [
        'cron_secret' => env('CRON_SECRET'),
        'setup_secret' => env('DEPLOY_SETUP_SECRET'),
        'initial_admin_name' => env('INITIAL_ADMIN_NAME'),
        'initial_admin_email' => env('INITIAL_ADMIN_EMAIL'),
        'initial_admin_password' => env('INITIAL_ADMIN_PASSWORD'),
    ],

];
