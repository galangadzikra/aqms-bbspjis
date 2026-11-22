<?php

/**
 * scripts/cek-komentar-blade.php
 * ---------------------------------------------------------------------
 * Alat BERDIRI SENDIRI (tidak perlu bootstrap Laravel penuh, cuma
 * vendor/autoload.php) untuk mendeteksi & memperbaiki bug kelas yang
 * SUDAH TERJADI BERULANG KALI di project ini: kata directive Blade
 * (@php, @foreach, @section, @include, dst.) yang disebut sebagai TEKS
 * PENJELASAN BIASA di dalam komentar {{-- ... --}} — bukan dimaksudkan
 * sebagai kode sungguhan.
 *
 * KENAPA INI BAHAYA: Blade memproses directive SEBELUM membuang
 * komentar. Begitu ada kata "@php" (atau directive lain) disebut apa
 * adanya di dalam komentar dokumentasi, Blade bisa salah kira itu awal
 * blok kode sungguhan, lalu mencari directive penutup PERTAMA yang
 * ditemukan di seluruh sisa file (bisa jauh di bawah, di luar komentar
 * itu sendiri) — akibatnya SEMUA isi di antaranya (termasuk kode
 * sungguhan yang seharusnya jalan normal) ikut diperlakukan sebagai teks
 * mentah, bukan dikompilasi. Ini PERSIS penyebab bug nyata "Undefined
 * variable: yTicks" di parameter-chart-card.blade.php (Juli 2026) — satu
 * kata "@php" di kalimat penjelasan bikin blok perhitungan grafik yang
 * sungguhan hilang total dari hasil compile.
 *
 * PERBAIKANNYA SELALU AMAN: cukup escape jadi "@@php" dst (Blade
 * mengubahnya balik jadi teks "@php" biasa di hasil akhir) — karena
 * komentar TETAP DIBUANG SEPENUHNYA dari output apapun keadaannya, jadi
 * tidak ada efek visual sama sekali, cuma menghilangkan jebakan buat
 * parser.
 *
 * CARA PAKAI:
 *   php scripts/cek-komentar-blade.php            (mode cek saja, TIDAK mengubah file apapun)
 *   php scripts/cek-komentar-blade.php --perbaiki  (mode perbaiki, langsung menimpa file yang bermasalah)
 *
 * Jalankan mode cek dulu SETIAP KALI sebelum deploy/setelah edit besar
 * ke file .blade.php — kalau nemu hasil, jalankan --perbaiki, lalu
 * `php artisan view:clear` supaya cache compiled lama tidak nyangkut.
 */

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$modePerbaiki = in_array('--perbaiki', $argv, true);

// Directive Blade yang PUNYA pasangan buka/tutup (paling berbahaya —
// bisa "mencuri" penutup yang jauh di bawah, merusak banyak konten di
// antaranya) DAN directive tunggal (tidak berpasangan, tapi tetap bisa
// bocor jadi output/side-effect kalau kebetulan tercompile sungguhan).
$directiveBerbahaya = [
    'php', 'endphp', 'if', 'endif', 'elseif', 'else',
    'foreach', 'endforeach', 'forelse', 'endforelse', 'empty', 'endempty',
    'for', 'endfor', 'while', 'endwhile',
    'section', 'endsection', 'show', 'stop', 'overwrite',
    'push', 'endpush', 'prepend', 'endprepend',
    'component', 'endcomponent', 'slot', 'endslot',
    'switch', 'endswitch', 'case', 'default', 'break',
    'auth', 'endauth', 'guest', 'endguest',
    'isset', 'endisset', 'unless', 'endunless',
    'once', 'endonce', 'verbatim', 'endverbatim',
    'include', 'extends', 'yield', 'csrf', 'method', 'lang',
];

$finder = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root . '/resources/views', FilesystemIterator::SKIP_DOTS)
);

$temuan = [];

foreach ($finder as $file) {
    if (!preg_match('/\.blade\.php$/', $file->getFilename())) {
        continue;
    }

    $path = $file->getPathname();
    $isi = file_get_contents($path);

    if (!preg_match_all('/\{\{--(.*?)--\}\}/s', $isi, $cocok, PREG_OFFSET_CAPTURE)) {
        continue;
    }

    foreach ($cocok[1] as $c) {
        [$isiKomentar, $offset] = $c;
        $baris = substr_count(substr($isi, 0, $offset), "\n") + 1;

        foreach ($directiveBerbahaya as $directive) {
            $pola = '/(?<!@)@' . $directive . '(?![a-zA-Z])/';
            if (preg_match_all($pola, $isiKomentar, $cocokDirective, PREG_OFFSET_CAPTURE)) {
                foreach ($cocokDirective[0] as $cd) {
                    $barisDiKomentar = $baris + substr_count(substr($isiKomentar, 0, $cd[1]), "\n");
                    $temuan[] = [
                        'file' => str_replace($root . '/', '', $path),
                        'baris' => $barisDiKomentar,
                        'directive' => '@' . $directive,
                    ];
                }
            }
        }
    }
}

if (empty($temuan)) {
    echo "Bersih! Tidak ada kata directive Blade yang bocor tanpa escape di dalam komentar.\n";
    exit(0);
}

echo count($temuan) . " titik ditemukan:\n";
foreach ($temuan as $t) {
    echo "  {$t['file']}:{$t['baris']} -> {$t['directive']}\n";
}

if (!$modePerbaiki) {
    echo "\nJalankan lagi dengan --perbaiki untuk memperbaiki otomatis (aman, cuma menambah @ jadi @@ di titik-titik di atas).\n";
    exit(1);
}

echo "\nMemperbaiki...\n";

$perFile = [];
foreach ($temuan as $t) {
    $perFile[$t['file']][] = $t;
}

$totalDiperbaiki = 0;
foreach ($perFile as $relatif => $daftar) {
    $path = $root . '/' . $relatif;
    $baris = file($path);

    foreach ($daftar as $t) {
        $idx = $t['baris'] - 1;
        if (!isset($baris[$idx])) {
            continue;
        }
        $nama = ltrim($t['directive'], '@');
        $pola = '/(?<!@)@' . preg_quote($nama, '/') . '(?![a-zA-Z])/';
        $barisBaru = preg_replace($pola, '@@' . $nama, $baris[$idx]);
        if ($barisBaru !== $baris[$idx]) {
            $baris[$idx] = $barisBaru;
            $totalDiperbaiki++;
        }
    }

    file_put_contents($path, implode('', $baris));
}

echo "Selesai! {$totalDiperbaiki} titik diperbaiki di " . count($perFile) . " file.\n";
echo "Jangan lupa jalankan 'php artisan view:clear' setelah ini.\n";
