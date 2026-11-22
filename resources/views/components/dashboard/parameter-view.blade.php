{{--
    components/dashboard/parameter-view.blade.php
    ------------------------------------------------------------------
    6 kartu parameter (Suhu, Kelembapan, PM10, PM2.5, Barometer, TVOC),
    SATU grid berisi 6 parameter-flip-card (tiap kartu sendiri yang flip
    3D dari sisi angka ke sisi grafik — BUKAN 2 grid terpisah). Dipakai
    identik di Dashboard Public & Administrator (agents.md §6.1).

    Flip dipicu SATU class `is-flipped` di root [data-parameter-view] —
    murni CSS+toggle 1 class, tidak ada request server.

    `data-param-index` tiap kartu = urutan tetap (Suhu=0, Kelembapan=1,
    PM10=2, PM2.5=3, Barometer=4, TVOC=5) — dipakai parameter-chart-live.js
    & dashboard-polling.js untuk live-update. `data-polling-endpoint`
    TIDAK dipasang di sini — dipindah ke wrapper `.dashboard-live` yang
    membungkus summary-bar+parameter-view+info-panel sekaligus (lihat
    dashboard-public.blade.php/dashboard-admin.blade.php), karena
    summary-bar & info-panel adalah SIBLING dari parameter-view, bukan
    child-nya.

    Prop:
        $parameters — sama seperti parameter-card + key 'history' (20
                       titik lama->baru) untuk sisi grafik.

    Pemakaian:
        @@include('components.dashboard.parameter-view', [
            'parameters' => $parameters,
        ])
--}}
<div class="parameter-view" data-parameter-view>
    <div class="parameter-grid">
        @foreach($parameters as $i => $p)
            @include('components.dashboard.parameter-flip-card', array_merge($p, ['paramIndex' => $i]))
        @endforeach
    </div>
</div>
