{{--
    pdf/laporan-halaman-1.blade.php
    ------------------------------------------------------------------
    Halaman 1 dari 2 template DomPDF (design.md §10). Dokumen HTML
    mandiri (bukan @@extends layout web) — DomPDF butuh HTML+CSS
    sederhana, style di-inline dari public/assets/css/pdf.css.

    Dirender lewat barryvdh/laravel-dompdf (agents.md §7.6).

    CATATAN: file ini cuma untuk debug/preview 1 halaman berdiri
    sendiri. Generate PDF beneran (2 halaman jadi 1 file) TIDAK
    memakai file ini — memakai `pdf/laporan-cetak.blade.php` yang
    menggabungkan konten halaman 1 & 2 ini dengan page-break (lihat
    file itu).

    Pemakaian standalone (debug 1 halaman saja):
        view('pdf.laporan-halaman-1', compact('laporan', 'rows'))
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Hasil Pemantauan Kualitas Udara — Halaman 1</title>
    <style>{!! file_exists(public_path('assets/css/pdf.css')) ? file_get_contents(public_path('assets/css/pdf.css')) : '' !!}</style>
</head>
<body>
    <div class="pdf-page pdf-page--last">
        @include('components.pdf.pdf-report-header')
        @include('components.pdf.pdf-metadata-grid', ['laporan' => $laporan])
        @include('components.pdf.pdf-data-table', ['rows' => $rows])
    </div>
</body>
</html>
