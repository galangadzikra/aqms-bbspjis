{{--
    layout/partials/head.blade.php
    ------------------------------------------------------------------
    <head> bersama untuk SEMUA layout (public, admin, auth, print-preview).
    Satu tempat untuk load variables.css + app.css supaya token desain
    konsisten di semua halaman web (bukan versi PDF — lihat resources/views/pdf/).

    Pemakaian (dari view yang @@extends salah satu layout/*.blade.php):
        @@section('title', 'Home')

    UPDATE: CSS di-load dengan query string "?v=<mtime file>" (cache-
    busting otomatis pakai filemtime). Sebelumnya kalau app.css/
    variables.css diedit, browser sering masih menyajikan versi lama
    dari cache sampai user hard-refresh manual (Ctrl+Shift+R) — ini
    salah satu penyebab "perubahan tidak muncul" yang dilaporkan
    Mitchel di halaman Admin. Dengan versioning ini, begitu file CSS
    berubah, mtime-nya berubah, browser otomatis fetch ulang.

    UPDATE (UI fix — judul headbar): menambahkan family "Plus Jakarta
    Sans" (weight 600/700/800) berdampingan dengan Inter yang sudah ada.
    Dipakai KHUSUS untuk token --font-heading (lihat variables.css) yang
    sekarang jadi font judul aplikasi (.h-app-title) di header & login-card
    — Inter tetap jadi --font-base untuk teks isi/body seperti semula,
    tidak ada yang diganti total. Alasan: judul "Sistem Pemantauan
    Kualitas Udara" di headbar sebelumnya pakai Inter juga (sama seperti
    body text), jadi kurang menonjol untuk sebuah judul aplikasi instansi
    pemerintah — Plus Jakarta Sans lebih tegas/formal di weight tinggi
    tanpa mengubah nuansa modern yang sudah dipilih Inter untuk teks lain.
--}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Sistem Pemantauan Kualitas Udara') — BBSPJIS</title>

<link rel="icon" href="{{ asset('favicon.ico') }}">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

<link rel="stylesheet" href="{{ asset('assets/css/variables.css') }}?v={{ @filemtime(public_path('assets/css/variables.css')) ?: '1' }}">
<link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v={{ @filemtime(public_path('assets/css/app.css')) ?: '1' }}">

@stack('styles')
