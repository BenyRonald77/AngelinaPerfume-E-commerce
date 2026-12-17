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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    // Pembayaran (F6). Kosong = pembayaran online belum aktif; admin bisa menandai lunas manual
    'xendit' => [
        'secret_key' => env('XENDIT_SECRET_KEY'),
        'callback_token' => env('XENDIT_CALLBACK_TOKEN'),
        'base_url' => env('XENDIT_BASE_URL', 'https://api.xendit.co'),
    ],

    // Midtrans Snap: kunci Sandbox selama uji, Production setelah akun toko disetujui
    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    ],

    // NotivGo: QRIS dinamis dari QRIS statis toko + notifikasi uang masuk dari HP toko.
    // test_emails terisi = QRIS hanya muncul untuk akun-akun itu (masa uji); kosong = semua pembeli.
    'notivgo' => [
        'api_key' => env('NOTIVGO_API_KEY'),
        'webhook_secret' => env('NOTIVGO_WEBHOOK_SECRET'),
        'qris_id' => env('NOTIVGO_QRIS_ID'),
        'test_emails' => env('NOTIVGO_TEST_EMAILS'),
        'base_url' => env('NOTIVGO_BASE_URL', 'https://portal.notivgo.com'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
