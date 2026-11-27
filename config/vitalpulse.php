<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Daftar keluhan fisik
    |--------------------------------------------------------------------------
    | Kunci disimpan di database, nilai ditampilkan ke pengguna.
    */
    'symptoms' => [
        'tidak_ada'        => 'Tidak ada',
        'pusing'           => 'Pusing/Sakit kepala',
        'mata_lelah'       => 'Mata lelah',
        'nyeri_punggung'   => 'Nyeri punggung/leher',
        'lemas'            => 'Lemas/mengantuk berat',
        'maag'             => 'Maag/nyeri lambung',
        'jantung_berdebar' => 'Jantung berdebar',
    ],

    /*
    |--------------------------------------------------------------------------
    | Asisten AI
    |--------------------------------------------------------------------------
    | provider : "gemini" atau "openai" (semua endpoint OpenAI-compatible).
    | api_key  : kosongkan untuk memakai ringkasan rule-based.
    | base_url : kosongkan untuk memakai alamat bawaan provider.
    */
    /*
    | Alamat server di dalam QR pairing. Kosongkan untuk deteksi otomatis.
    */
    'mobile_url' => env('VITALPULSE_MOBILE_URL'),

    'ai' => [
        'provider' => env('AI_PROVIDER', 'gemini'),
        'api_key'  => env('AI_API_KEY'),
        'model'    => env('AI_MODEL', 'gemini-3.5-flash-lite'),
        'base_url' => env('AI_BASE_URL'),
        'timeout'  => (int) env('AI_TIMEOUT', 20),
    ],
];
