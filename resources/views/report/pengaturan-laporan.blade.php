{{--
    report/pengaturan-laporan.blade.php
    ------------------------------------------------------------------
    Pengaturan Laporan — GET/POST /pengaturan-laporan (design.md §3, §9;
    agents.md §8). Split-view: form kiri, preview kanan yang live-update
    di sisi klien lewat report-form-preview.js.
--}}
@extends('layout.admin')

@section('title', 'Pengaturan Laporan')

{{--
    Breadcrumb "Home / Pengaturan Laporan" SENGAJA TIDAK ditampilkan lagi
    di bawah header (permintaan langsung Mitchel — dianggap mengganggu/
    bug visual di halaman ini). Komponen components/layout/breadcrumb
    tetap ada dan reusable kalau suatu saat mau dipakai lagi di halaman
    lain, cukup tambahkan kembali @@section('breadcrumb') di sini.
--}}

@section('content')
    <h1 class="section-title">Pengaturan Laporan</h1>

    <div class="split-view">
        @include('components.report.report-form')
        @include('components.report.report-preview-panel')
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/report-form-preview.js') }}?v={{ @filemtime(public_path('assets/js/report-form-preview.js')) ?: '1' }}"></script>
@endpush
