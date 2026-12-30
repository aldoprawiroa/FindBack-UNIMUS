<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Direktori Civitas Kampus (Adapter Pattern)
    |--------------------------------------------------------------------------
    | Konfigurasi sumber data civitas (NIM/NIDN, Nama, Prodi, Email, No. HP).
    | Saat ini menggunakan driver "local" (tabel campus_members + Import CSV)
    | dan dapat diperluas ke integrasi SIAKAD/SSO cukup dengan mengganti driver.
    */

    'directory' => [
        'driver' => env('CAMPUS_DIRECTORY_DRIVER', 'local'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Aturan Registrasi Civitas
    |--------------------------------------------------------------------------
    | Menentukan apakah registrasi manual diizinkan saat data NIM/NIDN belum
    | tercatat di direktori lokal, serta domain email kampus yang diterima.
    */

    'registration' => [
        'allow_manual_fallback' => (bool) env('CAMPUS_ALLOW_MANUAL_REGISTRATION', true),
        'allowed_email_domains' => array_values(array_filter(array_map(
            static fn (string $domain): string => mb_strtolower(trim($domain)),
            explode(',', (string) env('CAMPUS_ALLOWED_EMAIL_DOMAINS', 'unimus.ac.id'))
        ))),
    ],

];
