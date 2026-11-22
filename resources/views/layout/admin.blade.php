{{--
    layout/admin.blade.php
    ------------------------------------------------------------------
    Layout untuk semua halaman Administrator (Dashboard Admin, Riwayat
    Laporan, Pengaturan Laporan) — header--compact, wajib login
    (design.md §3, middleware `auth`, agents.md §7.3).

    SEMUA halaman sekarang pakai footer POLOS yang sama (footer.blade.php,
    TANPA link Privacy/Terms/Support) supaya konsisten. footer-admin.blade.php
    (varian dengan link) untuk sementara TIDAK dipakai di mana pun,
    dibiarkan ada kalau perlu lagi nanti — design.md §6 masih catat
    footer-admin dipakai di Riwayat & Pengaturan, perlu disinkronkan
    manual (agents.md §10).

    components/layout/flash-banner.blade.php ditaruh di bawah header —
    nampilin pesan sukses/gagal dari aksi Simpan/Hapus/Export PDF.

    Pemakaian:
        @@extends('layout.admin')
        @@section('title', 'Home')
        @@section('content')
            ...
        @@endsection

        (breadcrumb, saat ini cuma dipakai di Pengaturan Laporan):
        @@section('breadcrumb')
            @@include('components.layout.breadcrumb', ['current' => 'Pengaturan Laporan'])
        @@endsection
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layout.partials.head')
</head>
<body>
    <div class="page-shell">
        @include('components.layout.header', ['variant' => 'compact'])

        <main class="page-main page-main--admin">
            @include('components.layout.flash-banner')
            @hasSection('breadcrumb')
                @yield('breadcrumb')
            @endif
            @yield('content')
        </main>

        @include('components.layout.footer')
    </div>

    @include('components.report.confirm-dialog')

    <script src="{{ asset('assets/js/dashboard-polling.js') }}?v={{ @filemtime(public_path('assets/js/dashboard-polling.js')) ?: '1' }}"></script>
    <script src="{{ asset('assets/js/confirm-download.js') }}?v={{ @filemtime(public_path('assets/js/confirm-download.js')) ?: '1' }}"></script>
    <script src="{{ asset('assets/js/parameter-view-toggle.js') }}?v={{ @filemtime(public_path('assets/js/parameter-view-toggle.js')) ?: '1' }}"></script>
    <script src="{{ asset('assets/js/parameter-chart-live.js') }}?v={{ @filemtime(public_path('assets/js/parameter-chart-live.js')) ?: '1' }}"></script>
    <script src="{{ asset('assets/js/searchable-select.js') }}?v={{ @filemtime(public_path('assets/js/searchable-select.js')) ?: '1' }}"></script>
    <script src="{{ asset('assets/js/filter-panel.js') }}?v={{ @filemtime(public_path('assets/js/filter-panel.js')) ?: '1' }}"></script>
    @stack('scripts')
</body>
</html>
