{{--
    components/layout/brand-logos.blade.php
    ------------------------------------------------------------------
    Sepasang logo instansi (Kemenperin & BBSPJIS) berjejer (design.md
    §4/§7.1). SATU partial dipakai di header--expanded, header--compact,
    & login-card supaya markup tidak diduplikasi (agents.md §6.1).

    Di login-card logo Kemenperin disembunyikan (tinggal BBSPJIS sendiri
    di tengah) lewat prop $showKemenperin=false — header TETAP 2 logo.

    PENTING: kedua <img> pakai loading="eager" + fetchpriority="high"
    (BUKAN lazy) — logo ini selalu above-the-fold di semua halaman,
    loading="lazy" pernah bikin logo telat muncul (dilaporkan Mitchel).

    Prop:
        $size            — 'header' (default) atau 'login' (ukuran lewat app.css)
        $showKemenperin  — bool, default true. login-card kirim false.

    Pemakaian:
        @@include('components.layout.brand-logos')
        @@include('components.layout.brand-logos', ['size' => 'login', 'showKemenperin' => false])
--}}
@php
    $size = $size ?? 'header';
    $showKemenperin = $showKemenperin ?? true;
@endphp
<div class="brand-logos brand-logos--{{ $size }} {{ !$showKemenperin ? 'brand-logos--single' : '' }}">
    @if($showKemenperin)
        <img src="{{ asset('assets/logo/kemenperin.png') }}"
             alt="Logo Kementerian Perindustrian Republik Indonesia"
             class="brand-logos__logo brand-logos__logo--kemenperin"
             loading="eager" fetchpriority="high">
        <span class="brand-logos__divider" aria-hidden="true"></span>
    @endif
    <img src="{{ asset('assets/logo/bbspjis.png') }}"
         alt="Logo Balai Besar Standardisasi dan Pelayanan Jasa Industri Selulosa (BBSPJIS)"
         class="brand-logos__logo brand-logos__logo--bbspjis"
         loading="eager" fetchpriority="high">
</div>
