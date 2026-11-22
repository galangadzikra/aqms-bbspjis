{{--
    pdf/laporan-cetak.blade.php
    ------------------------------------------------------------------
    Dokumen PDF FINAL yang dipakai Admin\LaporanController@generatePdf
    lewat DomPDF (design.md §10, agents.md §8) — SATU dokumen utuh 2
    halaman, bukan laporan-halaman-1/2.blade.php ditempel jadi satu.

    KENAPA file terpisah dari laporan-halaman-1/2: kedua file itu masing-
    masing dokumen HTML MANDIRI (<html>/<head>/<body> sendiri, sengaja
    dipertahankan buat debug satu-satu). Menempel 2 dokumen HTML penuh
    jadi satu response itu 2 tag <html> dalam 1 file (invalid) — itu
    penyebab bug lama "Export PDF" tidak pernah beneran men-download.
    File ini me-render ulang komponen yang sama di SATU <body>, dipisah
    `<div class="pdf-page">` + page-break CSS (pdf.css) biar DomPDF
    motong jadi 2 halaman fisik yang benar.

    Isi & urutan komponen SAMA PERSIS dengan report/preview-laporan.blade.php
    — supaya Preview Laporan selalu identik dengan PDF yang terunduh
    (permintaan Mitchel). Footer "Halaman X dari Y" sudah dihapus dari
    kedua halaman.

    Pemakaian (dari Admin\LaporanController@generatePdf):
        \PDF::loadView('pdf.laporan-cetak', compact('laporan', 'rows', 'stats'))
            ->setPaper('a4', 'portrait')
            ->download('nama-file.pdf');
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Hasil Pemantauan Kualitas Udara</title>
    <style>{!! file_exists(public_path('assets/css/pdf.css')) ? file_get_contents(public_path('assets/css/pdf.css')) : '' !!}</style>
</head>
<body>
    {{-- Halaman 1: header, metadata, tabel data per jam --}}
    <div class="pdf-page">
        @include('components.pdf.pdf-report-header')
        @include('components.pdf.pdf-metadata-grid', ['laporan' => $laporan])
        @include('components.pdf.pdf-data-table', ['rows' => $rows])
    </div>

    {{-- Halaman 2: ringkasan statistik, catatan, tanda tangan PPC --}}
    <div class="pdf-page pdf-page--last">
        @include('components.pdf.pdf-report-header')
        @include('components.pdf.pdf-statistics-table', ['stats' => $stats])
        @include('components.pdf.pdf-uncertainty-table', ['stats' => $stats])
        @include('components.pdf.pdf-notes-box')
        @include('components.pdf.pdf-signature-block', [
            'ppc1' => $laporan['ppc_1'],
            'ppc2' => $laporan['ppc_2'],
        ])
    </div>
</body>
</html>
