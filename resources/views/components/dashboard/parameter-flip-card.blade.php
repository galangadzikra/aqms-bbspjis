{{--
    components/dashboard/parameter-flip-card.blade.php
    ------------------------------------------------------------------
    SATU kartu 2 sisi — depan (parameter-card) & belakang (grafik,
    parameter-chart-card) — dibalik animasi 3D CSS (bukan 2 grid
    terpisah). Sisi depan/belakang tinggal @include komponen yang sudah
    ada tanpa argumen (variabel ikut lewat scope inheritance Blade),
    jadi field cukup diubah di satu tempat.

    Flip dipicu SATU class `is-flipped` di elemen root
    [data-parameter-view] (bukan per-kartu) — lihat
    parameter-view-toggle.js.

    Prop: sama seperti parameter-card + 'history' (sisi belakang) +
    'paramIndex' (posisi 0-5, live-update).

    Pemakaian:
        @@foreach($parameters as $i => $p)
            @@include('components.dashboard.parameter-flip-card', array_merge($p, ['paramIndex' => $i]))
        @@endforeach
--}}
<div class="parameter-flip-card" data-param-index="{{ $paramIndex ?? '' }}">
    <div class="parameter-flip-card__inner">
        <div class="parameter-flip-card__face parameter-flip-card__face--front">
            @include('components.dashboard.parameter-card')
        </div>
        <div class="parameter-flip-card__face parameter-flip-card__face--back">
            @include('components.dashboard.parameter-chart-card')
        </div>
    </div>
</div>
