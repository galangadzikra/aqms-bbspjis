{{--
    admin/dashboard-admin.blade.php
    ------------------------------------------------------------------
    Dashboard Administrator — GET /admin (design.md §3, agents.md §8).
    Sama seperti Dashboard Public + admin-profile-chip (header--compact,
    layout.admin). Data masih dummy — lihat catatan sama di
    dashboard/dashboard-public.blade.php.

    Teks "LIVE" sudah dihapus. <title> disamakan jadi "Home" mengikuti
    label nav compact — design.md §3/§8 masih catat "Dashboard
    Administrator", perlu disinkronkan manual (agents.md §10). Ringkasan
    Pemantauan pakai dropdown pemilih perangkat, sama seperti Dashboard
    Public. Grid kartu parameter lewat components.dashboard.parameter-view.
--}}
@extends('layout.admin')

@section('title', 'Home')

@section('content')
    {{--
        FIX (dashboard tidak ikut ter-refresh saat polling): sama persis
        dengan dashboard/dashboard-public.blade.php — lihat catatan di
        sana. Satu wrapper ini yang jadi polling root, bukan
        parameter-view saja.
    --}}
    <div class="dashboard-live" data-polling-endpoint="{{ route('admin.dashboard.poll') }}">
        @include('components.dashboard.summary-bar', [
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
