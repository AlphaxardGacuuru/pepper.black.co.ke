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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_CALLBACK_URL'),
    ],

    'vonage' => [
        'key' => env('VONAGE_KEY'),
        'secret' => env('VONAGE_SECRET'),
        'sms_from' => env('VONAGE_SMS_FROM', '254700364446'),
    ],

    /*
     * Suggested menu photos: the AI turns a dish's name into searches on
     * Unsplash (gallery's app and key). Its API terms require showing the
     * photos from Unsplash and crediting the photographer.
     */
    'food_photos' => [
        'provider' => env('FOOD_PHOTOS_AI_PROVIDER', 'gemini'),
        'model' => env('FOOD_PHOTOS_AI_MODEL', 'gemini-3.1-flash-lite'),
        'unsplash_key' => env('UNSPLASH_ACCESS_KEY'),
        // How many photos the owner is shown to pick from.
        'limit' => (int) env('FOOD_PHOTOS_LIMIT', 9),
    ],

    // The AI that answers support conversations (see App\Ai\Agents\SupportAgent).
    // The provider's API key lives in config/ai.php.
    'support_assistant' => [
        'provider' => env('SUPPORT_AI_PROVIDER', 'gemini'),
        'model' => env('SUPPORT_AI_MODEL', 'gemini-3.1-flash-lite'),
        // After this many AI replies on one ticket, it goes to a person
        // instead, so a stuck loop can't run up the bill. High enough that
        // a real conversation never reaches it (a reply costs a fraction
        // of a cent); the assistant hands over itself when a person must act.
        'max_replies' => (int) env('SUPPORT_AI_MAX_REPLIES', 40),
    ],

];
