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
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Daily.co (video calling)
    |--------------------------------------------------------------------------
    | DAILY_API_KEY           : dashboard.daily.co -> Developers -> API keys
    | DAILY_TOKEN_TTL_MINUTES : join token kitni der valid rahe (default 180)
    | DAILY_VERIFY_SSL        : local XAMPP par "cURL error 60" aaye to false karein
    */
    'daily' => [
        'key'        => env('DAILY_API_KEY'),
        'token_ttl'  => (int) env('DAILY_TOKEN_TTL_MINUTES', 180),
        'verify_ssl' => env('DAILY_VERIFY_SSL', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Safepay (online payments)
    |--------------------------------------------------------------------------
    | SAFEPAY_ENV            : sandbox (testing) ya production (live)
    | SAFEPAY_PUBLIC_KEY     : Safepay dashboard -> Developer -> API keys (public / "sec_..." key)
    | SAFEPAY_SECRET_KEY     : Safepay dashboard -> Developer -> API keys (secret key)
    | SAFEPAY_WEBHOOK_SECRET : Safepay dashboard -> Developer -> Endpoints -> "View shared secret"
    |                          (sirf deploy ke baad zaroori; local par khali chhod sakte hain)
    | SAFEPAY_CURRENCY       : USD ya PKR (platform ki prices $ mein hain, isliye default USD)
    | SAFEPAY_VERIFY_SSL     : local XAMPP par "cURL error 60" aaye to false karein
    */
    'safepay' => [
        'env'            => env('SAFEPAY_ENV', 'sandbox'),
        'public_key'     => env('SAFEPAY_PUBLIC_KEY'),
        'secret_key'     => env('SAFEPAY_SECRET_KEY'),
        'webhook_secret' => env('SAFEPAY_WEBHOOK_SECRET'),
        'currency'       => env('SAFEPAY_CURRENCY', 'USD'),
        'verify_ssl'     => env('SAFEPAY_VERIFY_SSL', true),
        'flow'           => env('SAFEPAY_FLOW', 'v3'),   // v3 (Payments 2.0, status API se verify hota hai) | legacy
    ],

];