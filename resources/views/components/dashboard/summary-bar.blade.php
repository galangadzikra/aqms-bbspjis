{{--
    components/dashboard/summary-bar.blade.php
    ------------------------------------------------------------------
    Bar ringkasan atas dashboard: dropdown pemilih perangkat (dipakai di
    Public & Admin, sama persis) + tombol refresh (ikon arrows-rotate,
    murni client-side) yang membalik ke-6 parameter-flip-card untuk lihat
    grafik tren.

    Dropdown perangkat sudah FUNGSIONAL tapi baru 1 opsi — tabel
    monitoring_udara belum punya kolom pembeda alat, JANGAN tambah query
    filter by alat sebelum skema master_perangkat final (agents.md §4
    poin 13).

    `totalData`/`lastUpdate` dapat `data-role="total-data"`/`"last-update"`
    — dipakai dashboard-polling.js untuk ganti nilai begitu ada data baru.

    Pemakaian (sama di Public maupun Admin):
        @@include('components.dashboard.summary-bar', [
            'devices' => [['id' => 'BBSPJIS-AQM-01', 'name' => 'BBSPJIS-AQM-01']],
            'selectedDevice' => 'BBSPJIS-AQM-01',
            'totalData' => '17.280',
            'lastUpdate' => '5 dtk lalu',
        ])
--}}
@php
    $devices = $devices ?? [];
@endphp
<div class="summary-bar">
    <div class="summary-bar__left">
        <div class="device-select">
            <select name="perangkat" aria-label="Pilih perangkat (ID sensor)">
                @forelse($devices as $device)
                    <option value="{{ $device['id'] }}" {{ ($selectedDevice ?? null) === $device['id'] ? 'selected' : '' }}>
                        {{ $device['name'] }}
                    </option>
                @empty
                    <option value="">Tidak ada perangkat</option>
                @endforelse
            </select>
            @include('components.ico.icon', ['name' => 'chevron-down', 'size' => 16])
        </div>

        <button type="button" class="view-toggle-btn" data-view-toggle aria-pressed="false" title="Balik kartu (lihat grafik)">
            @include('components.ico.icon', ['name' => 'arrows-rotate', 'size' => 18])
        </button>
    </div>

    <div class="summary-bar__right">
        <div class="summary-bar__stat">
            <div class="summary-bar__stat-label">Jumlah Data Masuk</div>
            <div class="summary-bar__stat-value" data-role="total-data">{{ $totalData ?? '-' }}</div>
        </div>
        <div class="summary-bar__stat">
            <div class="summary-bar__stat-label">Terakhir Diperbarui</div>
            <div class="summary-bar__stat-value" data-role="last-update">{{ $lastUpdate ?? '-' }}</div>
        </div>
    </div>
</div>
