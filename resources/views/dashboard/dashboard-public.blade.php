{{--
    dashboard/dashboard-public.blade.php
    ------------------------------------------------------------------
    Dashboard Public — GET / (design.md §3, agents.md §8). Read-only,
    tanpa login. header--expanded lewat layout.public.

    CATATAN DATA: seluruh angka masih DUMMY/statis (fase UI, agents.md
    §9). Begitu Guest\DashboardController@index disambungkan ke
    `monitoring_udara` beneran, cukup ganti isi $parameters/
    $infoPerangkat/$infoPemantauan dari controller — struktur Blade
    sudah dirancang supaya tidak perlu diubah lagi.

    Teks "LIVE" sudah dihapus. Grid kartu parameter lewat
    components.dashboard.parameter-view (termasuk tombol switch kartu/
    grafik, tombolnya sendiri ada di summary-bar).
--}}
@extends('layout.public')

@section('title', 'Dashboard Publik')

@section('content')
    {{--
        FIX (dashboard tidak ikut ter-refresh saat polling): satu wrapper
        ini yang sekarang jadi polling root (data-polling-endpoint),
        membungkus summary-bar + parameter-view + info-panel-grid
        sekaligus, supaya ketiganya bisa ikut di-update oleh
        dashboard-polling.js tiap ada data baru — sebelumnya endpoint ini
        dipasang di parameter-view saja, jadi summary-bar & info-panel
        (sibling-nya) tidak pernah tersentuh. Sama persis dipakai di
        admin/dashboard-admin.blade.php.
    --}}
    <div class="dashboard-live" data-polling-endpoint="{{ route('guest.dashboard.poll') }}">
        @include('components.dashboard.summary-bar', [
            'variant' => 'public',
            'devices' => $devices,
            'selectedDevice' => $selectedDevice,
            'totalData' => $totalData,
            'lastUpdate' => $lastUpdate,
        ])

        @include('components.dashboard.parameter-view', [
            'parameters' => $parameters,
        ])

        <div class="info-panel-grid">
            @include('components.dashboard.info-panel', [
                'icon' => 'building',
                'title' => 'Informasi Perangkat',
                'panelKey' => 'infoPerangkat',
                'rows' => $infoPerangkat,
            ])
            @include('components.dashboard.info-panel', [
                'icon' => 'map-pin',
                'title' => 'Informasi Pemantauan',
                'panelKey' => 'infoPemantauan',
                'rows' => $infoPemantauan,
            ])
        </div>
    </div>
@endsection

