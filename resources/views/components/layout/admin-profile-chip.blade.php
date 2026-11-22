{{--
    components/layout/admin-profile-chip.blade.php
    ------------------------------------------------------------------
    Bagian dari header--compact (design.md §4.3). Nama & peran ditarik
    dari user login kalau ada (single shared admin account, agents.md §4.4),
    dengan fallback "Administrator" / "System Admin" supaya komponen ini
    tetap aman dipakai di halaman yang kebetulan belum ada session (mis.
    saat development UI sebelum auth disambungkan).

    Pemakaian:
        @@include('components.layout.admin-profile-chip')
--}}
@php
    // FASE UI: pakai session dummy (lihat Auth\LoginController), BUKAN
    // Auth::user() bawaan Laravel — supaya komponen ini juga tidak
    // menyentuh database sama sekali.
    $adminName = session('dummy_admin_name', 'Administrator');
    $adminRole = 'System Admin';
    $initials = collect(explode(' ', trim($adminName)))
        ->map(function ($word) {
            return mb_strtoupper(mb_substr($word, 0, 1));
        })
        ->take(2)
        ->implode('');
@endphp
<div class="admin-profile-chip">
    <div class="admin-profile-chip__avatar">{{ $initials ?: 'AD' }}</div>
    <div class="admin-profile-chip__meta">
        <div class="admin-profile-chip__name">{{ $adminName }}</div>
        <div class="admin-profile-chip__role">{{ $adminRole }}</div>
    </div>
    <form method="POST" action="{{ route('logout') }}" class="admin-profile-chip__logout-form">
        @csrf
        <button type="submit" class="admin-profile-chip__logout" title="Logout">
            @include('components.ico.icon', ['name' => 'log-out', 'size' => 16])
        </button>
    </form>
</div>
