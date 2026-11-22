{{--
    components/dashboard/parameter-chart-card.blade.php
    ------------------------------------------------------------------
    Kartu grafik 1 parameter — sisi belakang parameter-flip-card. Vanilla
    JS/inline SVG, TANPA library chart eksternal (agents.md §2).

    PHP TIDAK menghitung koordinat/tren SVG apa pun — cuma kirim data
    mentah lewat atribut data-* (history, batas kritis atas/bawah, unit).
    Seluruh perhitungan & gambar (render awal MAUPUN redraw live-update)
    ada SATU tempat: public/assets/js/parameter-chart-live.js
    (computePoints/redrawChart/computeTrend) — supaya rumus tidak
    terduplikasi PHP+JS. Kalau JS gagal/nonaktif, grafik tampil kosong
    (trade-off disengaja, progressive enhancement).

    20 titik data terakhir + sumbu X (jam, format HH:MM) + sumbu Y (3
    angka skala, dihitung ulang dari 20 titik yang sedang tampil, bukan
    rentang tetap). Titik null (alat mati) digambar sebagai CELAH
    (putus), bukan dianggap 0 — lihat parameter-chart-live.js.

    Prop (sama seperti parameter-card, ditambah):
        $history                — 20 titik lama->baru: ['jam'=>'HH:MM'|null, 'v'=>angka|null]
        $paramIndex              — posisi 0-5 (dipakai JS live-update)
        $batasKritisAtas/Bawah   — dari MasterBakuMutu, null kalau parameter
                                    ini tidak punya baku mutu

    Pemakaian:
        @@include('components.dashboard.parameter-chart-card', $p)
--}}
@php
    $history = $history ?? [];
    $batasKritisAtas = $batasKritisAtas ?? null;
    $batasKritisBawah = $batasKritisBawah ?? null;

    // TODO #21: $count DAN $width/$height di bawah ini BUKAN "logic
    // grafik" (bukan hitung koordinat titik/garis) — cuma dipakai untuk
    // teks aria-label/atribut viewBox statis, aman tetap di PHP. Semua
    // perhitungan koordinat SVID sungguhan (titik, garis, gridline,
    // label, tren) sudah pindah total ke parameter-chart-live.js.
    $count = count($history) < 2 ? 20 : count($history);

    // viewBox tetap 280x140 (konvensi lama dipertahankan, CSS
    // .parameter-chart-card__svg-wrap tidak perlu berubah) — WAJIB sama
    // persis dengan WIDTH/HEIGHT di parameter-chart-live.js.
    $width = 280;
    $height = 140;
@endphp
<div class="parameter-chart-card" data-param-index="{{ $paramIndex ?? '' }}">
    <div class="parameter-card__head">
        <div class="parameter-card__label">
            @include('components.ico.icon', ['name' => $icon ?? 'gauge', 'size' => 18])
            {{ $label ?? '-' }}
        </div>
        {{-- TODO #21: badge tren SEKARANG default netral ("minus") saat
             render PHP pertama — parameter-chart-live.js::renderInitialCharts()
             yang menghitung & mengoreksi ikon+kelas+title yang benar
             begitu halaman dimuat (computeTrend(), dipanggil sama
             persis oleh render awal MAUPUN live-update, lihat file itu).
             Ini progressive enhancement: kalau JS lambat/gagal, badge
             cuma diam di "minus" netral, tidak menampilkan tren yang
             salah. --}}
        <span class="parameter-chart-card__trend parameter-chart-card__trend--flat" title="Kecenderungan {{ $count }} data terakhir" data-role="trend">
            @include('components.ico.icon', ['name' => 'minus', 'size' => 14])
        </span>
    </div>

    <div class="parameter-chart-card__svg-wrap">
        {{-- TODO #21: <svg> SENGAJA dikirim KOSONG (tanpa isi apa pun) —
             seluruh isinya (gridline, garis baku mutu, polyline, titik,
             label sumbu) digambar parameter-chart-live.js lewat
             redrawChart(), dipanggil renderInitialCharts() begitu
             halaman dimuat. Data mentah dikirim lewat data-history/
             data-batas-kritis-atas/data-batas-kritis-bawah (JSON,
             di-encode Blade {{ }} yang otomatis escape aman untuk
             atribut HTML). --}}
        <svg
            class="parameter-chart-card__svg"
            viewBox="0 0 {{ $width }} {{ $height }}"
            preserveAspectRatio="xMidYMid meet"
            role="img"
            aria-label="Grafik {{ $count }} pembacaan terakhir {{ $label ?? '' }}, sumbu bawah jam:menit, sumbu samping nilai"
            data-chart-svg
            data-unit="{{ $unit ?? '' }}"
            data-history="{{ json_encode(array_values($history)) }}"
            data-batas-kritis-atas="{{ json_encode($batasKritisAtas) }}"
            data-batas-kritis-bawah="{{ json_encode($batasKritisBawah) }}"
        ></svg>

        {{-- Kotak tooltip klik — posisinya diatur JS (parameter-chart-live.js)
             persis di dekat titik yang diklik, isinya "jam — nilai". Kosong &
             disembunyikan (hidden) sampai ada titik yang diklik. --}}
        <div class="parameter-chart-card__tooltip" hidden data-chart-tooltip></div>
    </div>

    <div class="parameter-chart-card__foot">
        {{-- FIX (TODO #4): SEBELUMNYA ada fallback "?? 'normal'" di sini —
             itu keliru, bikin parameter yang memang TIDAK punya baku mutu
             (Suhu, Kelembapan, Barometer, TVOC) salah tampil badge "NORMAL"
             padahal seharusnya pill "-" (belum ada baku mutu, BUKAN berarti
             kondisinya normal). Dibiarkan null apa adanya, sama seperti
             parameter-card.blade.php (sisi angka) yang sudah benar dari
             awal — status-badge.blade.php sendiri yang menangani null jadi
             pill "-". --}}
        <span class="parameter-chart-card__value {{ $status === 'kritis' ? 'parameter-chart-card__value--kritis' : '' }}" data-role="value-with-unit">
            {{ $value ?? '-' }}{{ $unit ?? '' }}
        </span>
        <span data-role="status">
            @include('components.dashboard.status-badge', ['status' => $status])
        </span>
    </div>
</div>
