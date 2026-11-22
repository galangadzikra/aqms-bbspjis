{{--
    components/pdf/pdf-uncertainty-table.blade.php
    ------------------------------------------------------------------
    Tabel S-Dev/U-Presisi/U-95%/%RSU — cuma relevan untuk PM2.5 & PM10
    (metode gravimetri partikulat), kolom: Parameter + PM2.5 + PM10
    (bukan 6 parameter seperti tabel statistik utama).

    Rumus (App\Services\StatistikService::hitungStatistik(), HANYA
    PM10 & PM2.5, dari dokumen resmi lab):
        u (U-Presisi) = s / √n     (s = S-Dev populasi, n = jumlah data)
        U-95%         = 2 × u      (coverage factor k=2)
        %RSU          = (U-95% / x̄) × 100

    Ditulis <table> biasa — konsisten preview layar & DomPDF (design.md §10).

    Pemakaian (SETELAH pdf-statistics-table, halaman 2):
        @@include('components.pdf.pdf-uncertainty-table', ['stats' => $stats])
    $stats = [
        'pm10' => ['min'=>..,'max'=>..,'avg'=>..,'sdev'=>..,'u_presisi'=>..,'u_95'=>..,'rsu_persen'=>..],
        'pm25' => [...],
        // key lain diabaikan
    ]
--}}
@php
    $cols = [
        'pm25' => 'PM2.5',
        'pm10' => 'PM10',
    ];
    $baris = ['S-Dev', 'U-Presisi', 'U-95%', '% RSU'];
    $baris_hitung = ['S-Dev' => 'sdev', 'U-Presisi' => 'u_presisi', 'U-95%' => 'u_95', '% RSU' => 'rsu_persen'];
@endphp
<table class="pdf-statistics-table pdf-uncertainty-table">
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
                        @if(isset($baris_hitung[$namaBaris]) && isset($stats[$key][$baris_hitung[$namaBaris]]))
                            {{ number_format($stats[$key][$baris_hitung[$namaBaris]], $namaBaris === 'S-Dev' ? 1 : 2) }}{{ $namaBaris === '% RSU' ? ' %' : '' }}
                        @else
                            {{-- tidak ada data mentah untuk parameter/rentang ini --}}
                            -
                        @endif
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
