{{--
    report/preview-laporan.blade.php
    ------------------------------------------------------------------
    Preview Laporan (halaman penuh) — GET /riwayat-laporan/{id}/preview
    (design.md §3, §10; agents.md §8). Pakai layout.print-preview (tanpa
    nav standar), 2 halaman digabung jadi satu scroll panjang di layar
    (bukan terpisah per halaman fisik seperti PDF asli).

    Footer "Halaman X dari Y" sudah dihapus (sama seperti PDF asli,
    lihat pdf/laporan-cetak.blade.php) supaya preview = PDF persis
    (agents.md). Blok tanda tangan tetap ikut alur normal dokumen,
    tidak terpengaruh penghapusan footer itu.
--}}
@extends('layout.print-preview')

@section('title', 'Preview Laporan')
{{-- TODO #33 (permintaan langsung Mitchel — "tambah tombol download di
     preview ad-hoc Auditor"): link biasa ('download-url') TIDAK dipakai
     untuk preview ad-hoc -- id baris sementara sudah hilang/rollback
     begitu LaporanController@previewAdHoc selesai, DAN route
     report.pdf sendiri diblokir untuk Auditor (TODO #25). Section
     'download-form-adhoc' dipakai sebagai gantinya: <form> yang
     men-submit ULANG semua input form asli ($requestDataUntukUnduh,
     dikirim previewAdHoc() lewat $request->except('_token')) ke
     report.pdf-adhoc -- route itu sendiri yang jalankan
     buatLaporanSementara() dari NOL lagi (baris sementara BARU, bukan
     coba pakai baris yang sudah di-rollback tadi). @@csrf generate
     token FRESH milik request GET saat ini (bukan reuse token lama dari
     form Pengaturan Laporan), aman dipakai. Lihat
     layout/print-preview.blade.php untuk bagaimana section ini
     dirender di topbar. --}}
@if(!($isAdHoc ?? false))
    @section('download-url', route('report.pdf', $laporan['id']))
@else
    @section('download-form-adhoc')
        <form method="POST" action="{{ route('report.pdf-adhoc') }}">
            @csrf
            @foreach($requestDataUntukUnduh ?? [] as $namaField => $nilaiField)
                <input type="hidden" name="{{ $namaField }}" value="{{ $nilaiField }}">
            @endforeach
            <button type="submit" class="print-preview-topbar__download" title="Unduh PDF" data-confirm-download data-confirm-message="Unduh laporan ini sebagai PDF?">
                @include('components.ico.icon', ['name' => 'download', 'size' => 18])
            </button>
        </form>
    @endsection
@endif

@section('content')
    {{--
        FIX (permintaan Mitchel — bedakan "gagal konek ke DB sensor" dari
        "memang tidak ada datanya", lihat catatan lengkap di
        LaporanTampilanService::siapkanUntukTampilan()): banner ini
        SENGAJA di luar <div class="print-preview-page"> di bawah — ini
        notifikasi sistem (chrome UI), BUKAN konten laporan, jadi tidak
        melanggar prinsip "preview = PDF" (pdf/laporan-cetak.blade.php
        TIDAK menerima $peringatan sama sekali, PDF tetap bersih).
    --}}
    @if($peringatan ?? null)
        <div class="flash-banner flash-banner--error print-preview-warning">
            <span>{{ $peringatan }}</span>
        </div>
    @endif

    <div class="print-preview-page">
        @include('components.pdf.pdf-report-header')
        @include('components.pdf.pdf-metadata-grid', ['laporan' => $laporan])
        @include('components.pdf.pdf-data-table', ['rows' => $rows])
    </div>

    <div class="print-preview-page">
        @include('components.pdf.pdf-report-header')
        @include('components.pdf.pdf-statistics-table', ['stats' => $stats])
        @include('components.pdf.pdf-uncertainty-table', ['stats' => $stats])
        @include('components.pdf.pdf-notes-box')
        @include('components.pdf.pdf-signature-block', ['ppc1' => $laporan['ppc_1'], 'ppc2' => $laporan['ppc_2']])
    </div>
@endsection
