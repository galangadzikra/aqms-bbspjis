{{--
    components/pdf/pdf-report-header.blade.php
    ------------------------------------------------------------------
    Header dokumen laporan — 3 kolom: logo Kemenperin (kiri) + judul
    "LAPORAN HASIL PEMANTAUAN KUALITAS UDARA" SATU BARIS tanpa subtitle
    (tengah) + logo BBSPJIS (kanan). Keputusan final (revisi dari
    TODO #20 yang sempat menghapus logo Kemenperin & jadi 2 kolom —
    sekarang dikembalikan ke 3 kolom sesuai gambar referensi resmi,
    subtitle tetap tidak ada).

    --pdf-header-cell-width/--pdf-header-logo-width/--pdf-header-logo-height
    (app.css §14 & pdf.css) dipakai apa adanya untuk KEDUA logo — sudah
    pas untuk rasio kemenperin.png (~3.37:1) & bbspjis.png (~3.60:1).

    SATU-SATUNYA tempat yang mengatur header dokumen — dipakai identik
    oleh report-preview-panel mini, preview-laporan halaman penuh, dan
    pdf/laporan-cetak (design.md §10).

    Logo di-embed base64 (dibaca dari disk, bukan HTTP) — supaya tidak
    bergantung APP_URL & DomPDF tidak perlu fetch jaringan. MIME
    dideteksi dari isi file (getimagesize()), bukan ekstensi nama.

    Ditulis pakai <table> (bukan flexbox) — konsisten preview layar &
    DomPDF (design.md §10).

    Pemakaian:
        @@include('components.pdf.pdf-report-header')
--}}
@php
    // Baca logo dari disk & embed sebagai base64 data URI — lihat
    // catatan di atas. Helper yang sama dipakai untuk KEDUA logo
    // (Kemenperin & BBSPJIS), cuma path filenya beda.
    $resolveLogoDataUri = function (string $pdfRelative, string $webRelative) {
        $path = null;

        if (file_exists(public_path($pdfRelative))) {
            $path = public_path($pdfRelative);
        } elseif (file_exists(public_path($webRelative))) {
            $path = public_path($webRelative);
        }

        if (!$path) {
            return null;
        }

        $imageInfo = @getimagesize($path);
        $mime = $imageInfo['mime'] ?? null;

        if (!$mime) {
            return null;
        }

        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
    };

    $logoKemenperin = $resolveLogoDataUri('assets/pdf/logo-kemenperin.png', 'assets/logo/kemenperin.png');
    $logoBbspjis = $resolveLogoDataUri('assets/pdf/logo-bbspjis.png', 'assets/logo/bbspjis.png');
@endphp
<table class="pdf-report-header-table">
    <tr>
        <td class="pdf-report-header__logo-cell pdf-report-header__logo-cell--left">
            @if($logoKemenperin)
                <img src="{{ $logoKemenperin }}" alt="Logo Kementerian Perindustrian Republik Indonesia" class="pdf-report-header__logo">
            @else
                <span class="pdf-report-header__logo pdf-report-header__logo--placeholder" aria-hidden="true"></span>
            @endif
        </td>
        <td class="pdf-report-header__title-cell">
            <p class="pdf-report-header__title">LAPORAN HASIL PEMANTAUAN KUALITAS UDARA</p>
        </td>
        <td class="pdf-report-header__logo-cell pdf-report-header__logo-cell--right">
            @if($logoBbspjis)
                <img src="{{ $logoBbspjis }}" alt="Logo Balai Besar Standardisasi dan Pelayanan Jasa Industri Selulosa (BBSPJIS)" class="pdf-report-header__logo">
            @else
                <span class="pdf-report-header__logo pdf-report-header__logo--placeholder" aria-hidden="true"></span>
            @endif
        </td>
    </tr>
</table>

