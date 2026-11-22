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
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /**
     * TODO #7 (permintaan langsung Mitchel — "pasang Google reCAPTCHA di
     * halaman login Admin"): reCAPTCHA v2 Checkbox ("Saya bukan robot",
     * dikonfirmasi langsung Mitchel — BUKAN v3 Invisible). site_key
     * dipakai di HTML (components/auth/login-card.blade.php, PUBLIC,
     * aman kelihatan siapa saja), secret_key HANYA dipakai server-side
     * (Auth\LoginController::verifikasiRecaptcha(), RAHASIA, JANGAN
     * pernah dikirim ke browser/blade). Kedua key didapat Mitchel
     * langsung dari google.com/recaptcha/admin, isi di .env — lihat
     * .env.example untuk baris yang perlu diisi.
     */
    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

];
