{{--
    components/dashboard/info-panel.blade.php
    ------------------------------------------------------------------
    Panel label-kiri + nilai-kanan tebal (design.md §5.4), dipakai 2x per
    halaman ("Informasi Perangkat", "Informasi Pemantauan") — sama persis
    di Public & Administrator.

    Wiring untuk dashboard-polling.js (JANGAN dihapus):
      - root: `data-info-panel="{{ $panelKey }}"` — harus sama persis
        dengan key array MonitoringService::ringkasanDashboard().
      - tiap baris: `data-row-index` (urutan tetap = urutan $rows).
      - nilai baris: `<span data-role="value">` terpisah dari live dot.
      - dot live dirender kalau SALAH SATU `live`/`offline` di-set (bukan
        cuma `live`) — supaya dot offline (abu-abu) tetap muncul saat
        alat mati, bukan hilang total.

    Pemakaian:
        @@include('components.dashboard.info-panel', [
            'icon' => 'building',
            'title' => 'Informasi Perangkat',
            'panelKey' => 'infoPerangkat',
            'rows' => [
                ['label' => 'Jam Pertama Data Masuk', 'value' => '08:00:00 WIB'],
                ['label' => 'ID Perangkat', 'value' => 'BBSPJIS-AQM-01'],
            ],
        ])
--}}
@php
    $panelKey = $panelKey ?? null;
@endphp
<div class="info-panel" @if($panelKey) data-info-panel="{{ $panelKey }}" @endif>
    <div class="info-panel__title">
        @include('components.ico.icon', ['name' => $icon ?? 'building', 'size' => 16])
        {{ $title }}
    </div>
    @foreach($rows as $index => $row)
        <div class="info-panel__row" data-row-index="{{ $index }}">
            <span class="info-panel__row-label">{{ $row['label'] }}</span>
            <span class="info-panel__row-value">
                @if(array_key_exists('live', $row) || array_key_exists('offline', $row))
                    <span class="live-dot {{ !empty($row['offline']) ? 'live-dot--offline' : '' }}" data-role="live-dot"></span>
                @endif
                <span data-role="value">{{ $row['value'] }}</span>
            </span>
        </div>
    @endforeach
</div>
