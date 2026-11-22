{{--
    components/report/pagination.blade.php
    ------------------------------------------------------------------
    Navigasi halaman untuk report-table di Riwayat Laporan — SEKARANG
    disambungkan ke LengthAwarePaginator asli
    (Admin\LaporanController@riwayat, `laporan_monitoring`). Tetap markup
    kustom (bukan `{{ $reports->links() }}` bawaan Laravel) supaya gaya
    tombolnya konsisten dengan .btn/.pagination_link lain di proyek ini.

    PENTING: parameter nomor halaman di URL bernama "halaman" (BUKAN
    "page" bawaan Laravel) — controller sudah diset pakai
    `paginate(10, ['*'], 'halaman')` supaya cocok dengan link di bawah.
    Kalau nanti ada yang menambah pagination lain di proyek ini, samakan
    nama parameternya jadi "halaman" juga, jangan campur "page" & "halaman".

    Prop (SEMUA wajib diisi dari hasil paginator, bukan dihitung ulang
    dari isi $reports di view — $reports cuma isi 1 halaman/maks 10 baris):
        $currentPage — $paginated->currentPage()
        $totalPages  — $paginated->lastPage()
        $totalItems  — $paginated->total()
        $perPage     (int, default 10)

    Pemakaian:
        @@include('components.report.pagination', [
            'currentPage' => $currentPage, 'totalPages' => $totalPages, 'totalItems' => $totalItems,
        ])
--}}
@php
    $currentPage = $currentPage ?? 1;
    $totalPages = max(1, $totalPages ?? 1);
    $perPage = $perPage ?? 10;
    $totalItems = $totalItems ?? 0;

    $rangeStart = $totalItems > 0 ? (($currentPage - 1) * $perPage) + 1 : 0;
    $rangeEnd = min($totalItems, $currentPage * $perPage);

    // Catatan PHP 7.2 (agents.md §2): pakai closure biasa, BUKAN arrow
    // function `fn() => ...` — itu sintaks PHP 7.4+ dan tidak jalan di
    // PHP 7.2 yang dipakai proyek ini.
    $queryWithoutPage = collect(request()->query())->except('halaman')->all();
    $pageUrl = function (int $page) use ($queryWithoutPage) {
        return route('report.riwayat', array_merge($queryWithoutPage, ['halaman' => $page]));
    };
@endphp
<nav class="pagination" aria-label="Navigasi halaman Riwayat Laporan">
    <p class="pagination__info">
        @if($totalItems > 0)
            Menampilkan {{ $rangeStart }}–{{ $rangeEnd }} dari {{ $totalItems }} laporan
        @else
            Tidak ada laporan untuk ditampilkan
        @endif
    </p>

    <div class="pagination__pages">
        <a href="{{ $pageUrl(max(1, $currentPage - 1)) }}" class="pagination__link {{ $currentPage <= 1 ? 'is-disabled' : '' }}" aria-label="Halaman sebelumnya">&laquo;</a>

        @for($page = 1; $page <= $totalPages; $page++)
            <a href="{{ $pageUrl($page) }}" class="pagination__link {{ $page === $currentPage ? 'is-active' : '' }}" @if($page === $currentPage) aria-current="page" @endif>{{ $page }}</a>
        @endfor

        <a href="{{ $pageUrl(min($totalPages, $currentPage + 1)) }}" class="pagination__link {{ $currentPage >= $totalPages ? 'is-disabled' : '' }}" aria-label="Halaman berikutnya">&raquo;</a>
    </div>
</nav>
