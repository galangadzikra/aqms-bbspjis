{{--
    components/layout/breadcrumb.blade.php
    ------------------------------------------------------------------
    Format "Home / Nama Halaman" (design.md §6 mencatat "Dashboard /
    Nama Halaman" — teks item pertama disamakan ke "Home" mengikuti
    label nav compact "HOME" di header.blade.php, agar tidak beda
    sendiri dari nav). Item terakhir bukan link. Dipakai di Pengaturan
    Laporan (breadcrumb di Riwayat Laporan sudah sengaja dihapus, lihat
    catatan di report/riwayat-laporan.blade.php).

    Pemakaian:
        @@include('components.layout.breadcrumb', ['current' => 'Pengaturan Laporan'])
--}}
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('admin.dashboard') }}">Home</a>
    <span class="breadcrumb__separator">/</span>
    <span class="breadcrumb__current">{{ $current }}</span>
</nav>
