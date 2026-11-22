{{--
    components/layout/header.blade.php
    ------------------------------------------------------------------
    SATU file header untuk 2 varian (design.md §4, agents.md §4 poin 11)
    — kontrol lewat parameter $variant, jangan buat file header terpisah.

    Layout 3 kolom grid: kiri (logo, dari components/layout/brand-logos,
    2 logo Kemenperin+BBSPJIS), TENGAH (judul, --font-heading), kanan
    (nav+profile untuk compact, jam+login untuk expanded). Turun jadi
    tumpuk vertikal di layar sempit (app.css §16). Judul expanded cuma
    "Sistem Pemantauan Kualitas Udara" 1 baris, tanpa subtitle (class
    .h-app-subtitle dibiarkan ada di app.css kalau perlu lagi nanti).
    Teks "LIVE" sudah dihapus dari kedua varian.

    Nav compact: "Home / Admin / History" (final, permintaan Mitchel —
    design.md §4.2 masih catat versi lama, perlu disinkronkan manual,
    agents.md §10). "Admin" mengarah ke Pengaturan Laporan — ini ASUMSI
    implementasi, konfirmasi ke Mitchel kalau maksudnya beda. <title>/
    <h1>/breadcrumb di dashboard-admin & riwayat-laporan sudah
    disinkronkan ke label ini ("Home"/"History").

    Pemakaian:
        @@include('components.layout.header', ['variant' => 'expanded'])
        @@include('components.layout.header', ['variant' => 'compact'])
--}}
@php
    $variant = $variant ?? 'expanded';
@endphp
<header class="app-header app-header--{{ $variant }}">
    <div class="app-header__inner">
        <div class="app-header__brand">
            @include('components.layout.brand-logos')
        </div>

        <div class="app-header__titles">
            <p class="h-app-title">Sistem Pemantauan Kualitas Udara</p>
        </div>

        @if($variant === 'compact')
            <div class="app-header__right">
                <nav class="app-header__nav">
                    <a href="{{ route('admin.dashboard') }}" class="app-header__nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">HOME</a>
                    <a href="{{ route('report.pengaturan') }}" class="app-header__nav-link {{ request()->routeIs('report.pengaturan*') ? 'is-active' : '' }}">ADMIN</a>
                    {{-- TODO #25 (permintaan langsung Mitchel — "sembunyikan
                         link menu HISTORY di navigasi untuk Auditor"): route
                         report.riwayat SENDIRI sudah diblokir 403 total untuk
                         Auditor lewat middleware cegah.auditor (routes/web.php),
                         link ini disembunyikan supaya Auditor tidak lihat menu
                         yang memang tidak bisa diakses sama sekali. --}}
                    @if(!(auth()->check() && auth()->user()->isAuditor()))
                        <a href="{{ route('report.riwayat') }}" class="app-header__nav-link {{ request()->routeIs('report.riwayat') ? 'is-active' : '' }}">HISTORY</a>
                    @endif
                </nav>

                @include('components.layout.admin-profile-chip')
            </div>
        @else
            <div class="app-header__right">
                <div class="app-header__datetime" data-realtime-clock>{{ now()->translatedFormat('l, d F Y, H:i:s') }} WIB</div>
                <a href="{{ route('login') }}" class="btn btn--primary">Login Admin</a>
            </div>
        @endif
    </div>
</header>
