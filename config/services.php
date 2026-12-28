<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Asisten AI. llama-3.3-70b-versatile dimatikan Groq pada 16-08-2026
    // untuk akun free/developer, sehingga default-nya model pengganti resmi.
    'groq' => [
        'key' => env('GROQ_API_KEY'),
        'model' => env('GROQ_MODEL') ?: 'openai/gpt-oss-120b',
        'url' => env('GROQ_API_URL', 'https://api.groq.com/openai/v1/chat/completions'),
        'timeout' => (int) env('GROQ_TIMEOUT', 20),
        'cf_token' => env('CF_AIG_TOKEN'),
    ],

    // Cloudflare Turnstile. Site key kosong = verifikasi dilewati (mis. testing offline).
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
    ],

    // Login dengan Google (Laravel Socialite). Redirect kosong = otomatis /auth/google/callback.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'vitalpulse' => [
        'apk_url' => env('VITALPULSE_APK_URL')
            ?: 'https://drive.google.com/file/d/19ZiGFe_cZ5BUhu4fFfkKpZAwihKcoWWj/view?usp=drivesdk',
    ],

];
