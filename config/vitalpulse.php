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
    | Alamat server di dalam QR pairing. Kosongkan untuk deteksi otomatis.
    */
    'mobile_url' => env('VITALPULSE_MOBILE_URL'),
];
