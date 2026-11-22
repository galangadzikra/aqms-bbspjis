{{--
    components/dashboard/status-badge.blade.php
    ------------------------------------------------------------------
    Pill status NORMAL/PERINGATAN/KRITIS, tanpa ikon (design.md §5.1, §2.1).

    $status null/kosong (BUKAN 'normal' eksplisit) -> pill abu-abu "-"
    (alat mati/tidak ada data) — BUKAN default diam-diam jadi "NORMAL".
    CATATAN: "-" ini bukan status ke-4 resmi (design.md masih 3 status),
    murni penanda tidak-ada-data.

    Pemakaian:
        @@include('components.dashboard.status-badge', ['status' => 'normal'])
        @@include('components.dashboard.status-badge', ['status' => null]) (-> pill "-")
    $status: 'normal'|'peringatan'|'kritis' (case-insensitive) atau null/''.
--}}
@php
    $rawStatus = $status ?? null;
@endphp
@if(!$rawStatus)
    <span class="status-badge status-badge--kosong">-</span>
@else
    @php
        $status = strtolower($rawStatus);
        $labels = ['normal' => 'NORMAL', 'peringatan' => 'PERINGATAN', 'kritis' => 'KRITIS'];
        $label = $labels[$status] ?? 'NORMAL';
    @endphp
    <span class="status-badge status-badge--{{ $status }}">{{ $label }}</span>
@endif
