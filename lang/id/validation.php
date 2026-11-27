<?php

// Pesan validasi untuk aturan yang dipakai Form Request VitalPulse.
return [
    'array' => ':Attribute harus berupa daftar pilihan.',
    'before_or_equal' => ':Attribute tidak boleh setelah hari ini.',
    'between' => [
        'array' => ':Attribute harus berisi :min sampai :max item.',
        'file' => 'Ukuran :attribute harus :min sampai :max kilobyte.',
        'numeric' => ':Attribute harus antara :min dan :max.',
        'string' => ':Attribute harus :min sampai :max karakter.',
    ],
    'boolean' => ':Attribute harus bernilai ya atau tidak.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'date_format' => ':Attribute harus berformat :format.',
    'distinct' => ':Attribute berisi pilihan ganda.',
    'email' => ':Attribute harus berupa alamat email yang valid.',
    'extensions' => ':Attribute harus berekstensi: :values.',
    'file' => ':Attribute harus berupa file.',
    'in' => 'Pilihan :attribute tidak valid.',
    'integer' => ':Attribute harus berupa angka bulat.',
    'max' => [
        'array' => ':Attribute maksimal :max item.',
        'file' => 'Ukuran :attribute maksimal :max kilobyte.',
        'numeric' => ':Attribute maksimal :max.',
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'mimetypes' => ':Attribute harus berupa file bertipe: :values.',
    'min' => [
        'array' => ':Attribute minimal :min item.',
        'file' => 'Ukuran :attribute minimal :min kilobyte.',
        'numeric' => ':Attribute minimal :min.',
        'string' => ':Attribute minimal :min karakter.',
    ],
    'numeric' => ':Attribute harus berupa angka.',
    'required' => ':Attribute wajib diisi.',
    'required_without' => ':Attribute wajib diisi jika :values kosong.',
    'required_without_all' => 'Kirim minimal satu data: :attribute atau :values.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah terdaftar.',
    'uploaded' => ':Attribute gagal diunggah. Periksa ukuran file (batas upload PHP).',

    'attributes' => [
        'email' => 'email',
        'password' => 'kata sandi',
    ],
];
