{{--
    pdf/laporan-halaman-2.blade.php
    ------------------------------------------------------------------
    Halaman 2 dari 2 template DomPDF (design.md §10) — ringkasan statistik
    + tanda tangan PPC 1/PPC 2. Lihat catatan lengkap di
    pdf/laporan-halaman-1.blade.php (struktur & cara render sama, termasuk
    catatan bahwa generate PDF beneran memakai `pdf/laporan-cetak.blade.php`,
    bukan file ini langsung).
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Hasil Pemantauan Kualitas Udara — Halaman 2</title>
    <style>{!! file_exists(public_path('assets/css/pdf.css')) ? file_get_contents(public_path('assets/css/pdf.css')) : '' !!}</style>
</head>
<body>
    <div class="pdf-page pdf-page--last">
        @include('components.pdf.pdf-report-header')
        @include('components.pdf.pdf-statistics-table', ['stats' => $stats])
        @include('components.pdf.pdf-notes-box')
        @include('components.pdf.pdf-signature-block', ['ppc1' => $laporan['ppc_1'], 'ppc2' => $laporan['ppc_2']])
    </div>
</body>
</html>
