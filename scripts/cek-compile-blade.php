<?php

/**
 * scripts/cek-compile-blade.php
 * ---------------------------------------------------------------------
 * Alat BERDIRI SENDIRI (cuma butuh vendor/autoload.php, tidak perlu
 * bootstrap Laravel penuh) — lapisan pertahanan KEDUA di samping
 * scripts/cek-komentar-blade.php.
 *
 * BEDANYA dengan cek-komentar-blade.php: script itu mencari SATU pola
 * spesifik yang SUDAH DIKETAHUI berbahaya (kata directive di komentar).
 * Script INI lebih umum — benar-benar meng-COMPILE setiap file .blade.php
 * lewat Blade compiler ASLI project ini, lalu cek apakah HASIL
 * compile-nya PHP yang valid (php -l). Ini menangkap SEMUA jenis bug
 * kompilasi, termasuk yang polanya belum pernah ketemu sebelumnya —
 * bukan cuma yang sudah dikenal.
 *
 * KENAPA INI PENTING (bukti nyata, bukan teori): bug "syntax error,
 * unexpected '/', expecting '['" di pdf-report-header.blade.php (Juli
 * 2026) — akar masalahnya SAMA (kata "@php" disebut di komentar), tapi
 * efeknya BEDA dari bug yTicks yang lebih dulu ditemukan: alih-alih
 * cuma diam-diam menghilangkan sebagian konten (compileString() tetap
 * SUKSES, cuma hasilnya lebih pendek dari seharusnya), kali ini
 * compileString() SUKSES tapi hasilnya PHP yang benar-benar RUSAK
 * (invalid syntax) — bikin HALAMAN ERROR TOTAL begitu dirender, bukan
 * cuma kehilangan sebagian fitur. cek-komentar-blade.php SUDAH BISA
 * menangkap kasus spesifik ini (sudah diverifikasi), tapi script INI
 * tetap penting sebagai jaring pengaman kedua untuk pola-pola lain yang
 * belum diketahui.
 *
 * CARA PAKAI:
 *   php scripts/cek-compile-blade.php
 *
 * Tidak ada mode --perbaiki di sini (beda dari cek-komentar-blade.php)
 * — script ini CUMA mendeteksi & melaporkan lokasi masalahnya, karena
 * jenis kerusakannya bisa macam-macam dan tidak selalu punya perbaikan
 * otomatis yang aman. Begitu ketemu laporan dari sini, baca pesan
 * errornya, lalu jalankan cek-komentar-blade.php dulu (kemungkinan
 * besar akar masalahnya sama), atau audit manual filenya.
 */

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$filesystem = new Illuminate\Filesystem\Filesystem;
$compiler = new Illuminate\View\Compilers\BladeCompiler($filesystem, sys_get_temp_dir());

$finder = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root . '/resources/views', FilesystemIterator::SKIP_DOTS)
);

$totalDiperiksa = 0;
$bermasalah = [];

foreach ($finder as $file) {
    if (!preg_match('/\.blade\.php$/', $file->getFilename())) {
        continue;
    }

    $totalDiperiksa++;
    $path = $file->getPathname();
    $relatif = str_replace($root . '/', '', $path);
    $isi = file_get_contents($path);

    try {
        $compiled = $compiler->compileString($isi);
    } catch (\Throwable $e) {
        $bermasalah[] = "{$relatif}: GAGAL DI-COMPILE — " . $e->getMessage();
        continue;
    }

    // Tulis hasil compile ke file sementara, cek validitas sintaks PHP-nya
    // pakai `php -l` (linter bawaan PHP sendiri, paling akurat).
    $tempFile = tempnam(sys_get_temp_dir(), 'blade_check_');
    file_put_contents($tempFile, $compiled);

    $output = [];
    $returnCode = 0;
    exec('php -l ' . escapeshellarg($tempFile) . ' 2>&1', $output, $returnCode);
    unlink($tempFile);

    if ($returnCode !== 0) {
        $bermasalah[] = "{$relatif}: HASIL COMPILE PHP TIDAK VALID — " . implode(' ', $output);
    }
}

if (empty($bermasalah)) {
    echo "Bersih! Semua {$totalDiperiksa} file .blade.php berhasil di-compile jadi PHP yang valid.\n";
    exit(0);
}

echo count($bermasalah) . " dari {$totalDiperiksa} file BERMASALAH:\n";
foreach ($bermasalah as $b) {
    echo "  {$b}\n";
}
echo "\nCoba jalankan 'php scripts/cek-komentar-blade.php --perbaiki' dulu (kemungkinan besar akar masalahnya sama), lalu jalankan ulang script ini untuk konfirmasi.\n";
exit(1);
