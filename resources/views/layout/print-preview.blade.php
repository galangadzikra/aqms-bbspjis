{{--
    layout/print-preview.blade.php
    ------------------------------------------------------------------
    Layout untuk halaman Preview Laporan (full page) — header minimal,
    TANPA nav standar (design.md §3, §10). Tombol unduh ikon di topbar,
    memanggil endpoint `generatePdf` yang sama.

    Tombol "Kembali" pakai `url()->previous()` (baca Referer dari
    session) — BUKAN hardcode 1 tujuan, karena route('report.preview')
    dipakai dari 2 pintu masuk beda (ikon "Lihat" di Riwayat Laporan
    ATAU tombol "Preview" di form Pengaturan Laporan). Fallback ke
    Riwayat Laporan (bukan Pengaturan Laporan) kalau tidak ada riwayat
    URL, atau kalau "sebelumnya" itu halaman Preview sendiri (refresh).

    TODO #33 — preview ad-hoc (Auditor): section 'download-url' TIDAK
    dipakai (laporan sementara sudah hilang/rollback, route report.pdf
    diblokir untuk Auditor). Section 'download-form-adhoc' jadi ganti —
    isinya BLOK HTML <form method="POST" action="report.pdf-adhoc">
    dengan hidden input dari data form asli, tombol submit pakai class
    print-preview-topbar__download YANG SAMA supaya tampilan identik
    dengan tombol unduh biasa.

    Pemakaian:
        @@extends('layout.print-preview')
        @@section('title', 'Preview Laporan')
        @@section('download-url', route('report.pdf', $laporan->id))
        @@section('content')
            ...
        @@endsection

    Pemakaian (ad-hoc):
        @@section('download-form-adhoc')
            <form method="POST" action="{{ route('report.pdf-adhoc') }}">
                @@csrf
                @@foreach($requestDataUntukUnduh as $k => $v)
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @@endforeach
                <button type="submit" class="print-preview-topbar__download" title="Unduh PDF" data-confirm-download data-confirm-message="Unduh laporan ini sebagai PDF?">
                    @@include('components.ico.icon', ['name' => 'download', 'size' => 18])
                </button>
            </form>
        @@endsection
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layout.partials.head')
</head>
<body>
    @php
        $backUrl = url()->previous();
        if (!$backUrl || $backUrl === url()->current()) {
            // TODO #26: fallback report.riwayat (default) DIBLOKIR
            // middleware cegah.auditor untuk Auditor (TODO #25) -- kalau
            // yang buka preview ini Auditor (selalu lewat previewAdHoc(),
            // tidak pernah ada jalur lain), fallback-nya ke Pengaturan
            // Laporan (satu2nya halaman "asal" yang mungkin buat Auditor),
            // bukan Riwayat Laporan.
            $backUrl = (auth()->check() && auth()->user()->isAuditor())
                ? route('report.pengaturan')
                : route('report.riwayat');
        }
    @endphp
    <div class="print-preview-shell">
        <div class="print-preview-topbar">
            <div class="print-preview-topbar__left">
                <a href="{{ $backUrl }}" class="print-preview-topbar__back" title="Kembali">
                    @include('components.ico.icon', ['name' => 'arrow-left', 'size' => 18])
                    Kembali
                </a>
                <div class="print-preview-topbar__title">
                    @include('components.ico.icon', ['name' => 'file-text', 'size' => 18])
                    Preview Laporan
                </div>
            </div>
            {{-- TODO #33: DUA jalur unduh yang SALING EKSKLUSIF (cuma satu
                 yang pernah di-set dalam satu render, lihat
                 report/preview-laporan.blade.php) -- 'download-url' untuk
                 laporan TERSIMPAN (Admin, link biasa lewat {id}),
                 'download-form-adhoc' untuk preview SEMENTARA (Auditor,
                 form POST karena tidak ada {id} yang bisa dipakai). Kalau
                 keduanya tidak di-set (mis. error di tengah jalan), tidak
                 ada tombol unduh sama sekali -- lebih aman daripada
                 menampilkan tombol yang ternyata rusak. --}}
            @hasSection('download-url')
                <a href="@yield('download-url')" target="_blank" rel="noopener" class="print-preview-topbar__download" title="Unduh PDF" data-confirm-download data-confirm-message="Unduh laporan ini sebagai PDF?">
                    @include('components.ico.icon', ['name' => 'download', 'size' => 18])
                </a>
            @elseif ($__env->hasSection('download-form-adhoc'))
                @yield('download-form-adhoc')
            @endif
        </div>

        @yield('content')
    </div>

    @include('components.report.confirm-dialog')
    <script src="{{ asset('assets/js/confirm-download.js') }}?v={{ @filemtime(public_path('assets/js/confirm-download.js')) ?: '1' }}"></script>
</body>
</html>
