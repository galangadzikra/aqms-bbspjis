{{--
    components/dashboard/parameter-card.blade.php
    ------------------------------------------------------------------
    Kartu parameter tunggal: ikon+nama+badge, angka besar+satuan, baris
    MIN/RATA-RATA/MAKS (design.md §5.2). Satuan final: Barometer = hPa,
    TVOC = ppm (design.md §12) — bukan mmHg/µg-m³.

    Root <div> dapat class `parameter-card--{status}` (border ikut warna
    status, transisi halus) dan `data-param-index` (diisi dari
    parameter-flip-card). Elemen value/unit/min/avg/max/badge masing-
    masing dapat `data-role` — dipakai dashboard-polling.js untuk ganti
    isi teks langsung tanpa render ulang kartu.

    Pemakaian:
        @@include('components.dashboard.parameter-card', [
            'icon' => 'thermometer',
            'label' => 'Suhu Udara',
            'value' => '28.5',
            'unit' => '°C',
            'status' => 'normal',
            'min' => '24.2', 'avg' => '27.8', 'max' => '31.1',
        ])
--}}
<div class="parameter-card parameter-card--{{ $status ? strtolower($status) : 'kosong' }}" data-param-index="{{ $paramIndex ?? '' }}">
    <div class="parameter-card__head">
        <div class="parameter-card__label">
            @include('components.ico.icon', ['name' => $icon, 'size' => 18])
            {{ $label }}
        </div>
        <span data-role="status">
            @include('components.dashboard.status-badge', ['status' => $status])
        </span>
    </div>

    <div class="parameter-card__value {{ $status === 'kritis' ? 'parameter-card__value--kritis' : '' }}">
        <span data-role="value">{{ $value }}</span><span class="parameter-card__unit" data-role="unit">{{ $unit }}</span>
    </div>

    <div class="parameter-card__stats">
        <div>
            <div class="parameter-card__stat-label">MIN</div>
            <div class="parameter-card__stat-value" data-role="min">{{ $min }}</div>
        </div>
        <div>
            <div class="parameter-card__stat-label">RATA-RATA</div>
            <div class="parameter-card__stat-value" data-role="avg">{{ $avg }}</div>
        </div>
        <div>
            <div class="parameter-card__stat-label">MAKS</div>
            <div class="parameter-card__stat-value" data-role="max">{{ $max }}</div>
        </div>
    </div>
</div>
