{{--
    components/pdf/pdf-statistics-table.blade.php
    ------------------------------------------------------------------
    "RINGKASAN STATISTIK PEMANTAUAN" (design.md §10.5) — Minimum/
    Maximum/Average, 6 parameter. S-Dev/U-Presisi/U-95%/%RSU DIPINDAH ke
    tabel terpisah (pdf-uncertainty-table.blade.php) karena cuma relevan
    untuk PM10 & PM2.5 (metode gravimetri), bukan 4 parameter lain.

    Urutan kolom: Suhu → Kelembapan → PM10 → PM2.5 → Barometer → TVOC —
    BEDA dari pdf-data-table (§10.3: PM10 → PM2.5 → Suhu → ...). Bukan
    salah ketik, konteks beda, jangan disamakan.

    Pemakaian:
        @@include('components.pdf.pdf-statistics-table', ['stats' => $stats])
        @@include('components.pdf.pdf-uncertainty-table', ['stats' => $stats])
    $stats = [
        'suhu' => ['min'=>..,'max'=>..,'avg'=>..,'sdev'=>..],
        'kelembaban' => [...], 'pm10' => [...], 'pm25' => [...],
        'barometer' => [...], 'tvoc' => [...],
    ]
--}}
@php
    $cols = [
        'suhu' => 'Suhu (°C)',
        'kelembaban' => 'Kelembapan (%)',
        'pm10' => 'PM10 (µg/m³)',
        'pm25' => 'PM2.5 (µg/m³)',
        'barometer' => 'Barometer (hPa)',
        'tvoc' => 'TVOC (ppm)',
    ];
    $baris = ['Minimum', 'Maximum', 'Average'];
    $baris_hitung = ['Minimum' => 'min', 'Maximum' => 'max', 'Average' => 'avg'];
@endphp
<p class="pdf-statistics-table__title">RINGKASAN STATISTIK PEMANTAUAN</p>
<table class="pdf-statistics-table">
    <thead>
        <tr>
            <th>Parameter</th>
            @foreach($cols as $key => $colLabel)
                <th>{{ $colLabel }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach($baris as $namaBaris)
            <tr>
                <td>{{ $namaBaris }}</td>
                @foreach($cols as $key => $colLabel)
                    <td>
                        @if(isset($stats[$key][$baris_hitung[$namaBaris]]))
                            {{ number_format($stats[$key][$baris_hitung[$namaBaris]], 1) }}
                        @else
                            -
                        @endif
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
