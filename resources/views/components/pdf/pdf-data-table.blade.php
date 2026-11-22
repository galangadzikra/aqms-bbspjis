{{--
    components/pdf/pdf-data-table.blade.php
    ------------------------------------------------------------------
    Tabel data per jam (design.md §10.3). URUTAN KOLOM SENGAJA BEDA dari
    parameter-card dashboard: PM10 → PM2.5 → Suhu → Kelembapan → Barometer
    → TVOC (bukan Suhu-Kelembapan-PM10-PM2.5-... seperti dashboard).
    JANGAN disamakan tanpa konfirmasi (design.md §10.3).

    Presisi angka & satuan mengikuti design.md §11-12 (Barometer = hPa,
    TVOC = ppm, bukan mmHg/µg-m³).

    Pemakaian:
        @@include('components.pdf.pdf-data-table', ['rows' => $rows])
    $rows = array of ['jam','pm10','pm25','suhu','kelembaban','barometer','tvoc']
--}}
<table class="pdf-data-table">
    <thead>
        <tr>
            <th>No</th>
            <th>Jam</th>
            <th>PM10 <small>(µg/m³)</small></th>
            <th>PM2.5 <small>(µg/m³)</small></th>
            <th>Suhu <small>(°C)</small></th>
            <th>Kelembapan <small>(%)</small></th>
            <th>Barometer <small>(hPa)</small></th>
            <th>TVOC <small>(ppm)</small></th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $i => $row)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $row['jam'] }}</td>
                <td>{{ $row['pm10'] !== null ? number_format($row['pm10'], 2) : '-' }}</td>
                <td>{{ $row['pm25'] !== null ? number_format($row['pm25'], 2) : '-' }}</td>
                <td>{{ $row['suhu'] !== null ? number_format($row['suhu'], 2) : '-' }}</td>
                <td>{{ $row['kelembaban'] !== null ? (int) $row['kelembaban'] : '-' }}</td>
                <td>{{ $row['barometer'] !== null ? number_format($row['barometer'], 2) : '-' }}</td>
                <td>{{ $row['tvoc'] !== null ? number_format($row['tvoc'], 2) : '-' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="8">Belum ada data pengukuran untuk sesi ini.</td>
            </tr>
        @endforelse
    </tbody>
</table>
