{{--
    components/report/filter-panel.blade.php
    ------------------------------------------------------------------
    Card "KONTROL FILTER & PENCARIAN" (design.md §8.1) -- dipakai di
    Riwayat Laporan. Method GET supaya filter bisa di-bookmark/di-share
    lewat URL query string.

    UI FIX (permintaan langsung Mitchel: "ketika memilih hari ini atau
    minggu ini dst auto aja gausah klik terapkan filter, lalu tombol
    terapkannya enaknya dihapus kah atau bagaimana"): dropdown "Rentang
    Waktu" sekarang auto-submit form begitu dipilih (lihat
    public/assets/js/filter-panel.js) -- TIDAK perlu klik tombol apapun.
    UI FIX (permintaan langsung Mitchel, 16 Jul 2026: "buatkan otomatis
    tanpa klik enter bagian search"): kolom pencarian SEKARANG JUGA
    auto-submit (di-debounce ~500ms sejak ketikan terakhir, lihat
    public/assets/js/filter-panel.js) -- tidak perlu tekan Enter lagi,
    sama seperti dropdown Rentang Waktu di sebelahnya. Enter tetap
    berfungsi kalau admin menekannya duluan sebelum jeda debounce habis
    (perilaku bawaan <form>, tidak dicegah).

    FITUR BARU (permintaan langsung Mitchel — "tambah filter tahun di
    Riwayat Laporan, bisa pilih tahun tertentu, disesuaikan sama filter
    rentang yang sudah ada"): ditambahkan sebagai OPSI KE-5 di dropdown
    "Rentang Waktu" yang SAMA ("Tahun Tertentu") -- BUKAN filter kedua
    yang independen/bisa dikombinasikan bebas dengan Hari Ini/Minggu Ini/
    dst, supaya perilakunya tetap konsisten & tidak membingungkan (mis.
    "Bulan Ini" + tahun 2024 tidak masuk akal digabung, karena "bulan
    ini" berarti bulan SEKARANG). Begitu "Tahun Tertentu" dipilih,
    dropdown KEDUA (nama "tahun") ikut tampil untuk memilih tahun mana --
    daftar tahunnya diambil dari data laporan yang benar-benar ada
    (App\Services\LaporanTampilanService::tahunTersedia()), bukan rentang
    ditebak. Dropdown tahun ini JUGA auto-submit (lihat
    data-filter-panel-auto-submit di bawah + public/assets/js/
    filter-panel.js yang sudah diperbarui untuk mendukung LEBIH dari 1
    select auto-submit dalam satu form), konsisten dengan dropdown
    rentang -- tidak perlu tombol "Terapkan" tambahan.

    TODO #32 (permintaan langsung Mitchel — "tambah opsi Bulan
    Tertentu"): OPSI KE-6, SEJAJAR/pola SAMA PERSIS dengan "Tahun
    Tertentu" di atas (bukan menggantikannya, "Minggu Ini" JUGA TETAP
    ADA -- dikonfirmasi langsung "jangan hapus", beda kegunaan dari
    filter bulan spesifik: "Minggu Ini" untuk cek cepat beberapa hari
    terakhir, "Bulan Tertentu" untuk lihat 1 bulan spesifik di masa
    lalu). Begitu "Bulan Tertentu" dipilih, muncul DUA dropdown
    sekaligus: "Bulan" (Januari-Desember, nama bulan lewat
    Carbon::translatedFormat('F') -- Carbon::setLocale('id') sudah
    di-set global di AppServiceProvider, JANGAN hardcode array nama
    bulan sendiri) dan "Tahun" (REUSE $availableYears & field `tahun`
    yang SAMA dengan punya "Tahun Tertentu" -- aman dipakai bersama
    karena cuma SATU dari kedua mode ini yang aktif/terlihat dalam satu
    waktu, tidak pernah tabrakan).

    Dropdown tahun disembunyikan (hidden) lewat atribut HTML biasa kalau
    rentang yang aktif BUKAN "tahun-tertentu"/"bulan-tertentu" -- render
    server-side murni berdasarkan $rangeValue, TIDAK butuh JS tambahan
    untuk show/hide-nya: begitu dropdown rentang diganti, form
    auto-submit & reload penuh (perilaku yang SUDAH ada), lalu server
    yang memutuskan visible/tidak di render berikutnya berdasarkan
    rentang yang baru dipilih.

    Pemakaian:
        @@include('components.report.filter-panel', [
            'searchValue' => request('cari'),
            'rangeValue' => request('rentang', 'hari-ini'),
            'yearValue' => request('tahun'),
            'monthValue' => request('bulan'),
            'availableYears' => $availableYears,
        ])
--}}
<div class="filter-panel">
    <p class="filter-panel__title">Kontrol Filter &amp; Pencarian</p>
    <form method="GET" action="{{ route('report.riwayat') }}" class="filter-panel__row" data-filter-panel-form>
        <div class="filter-panel__search">
            @include('components.ico.icon', ['name' => 'search', 'size' => 16])
            <input type="text" name="cari" class="form-field__input" placeholder="Cari berdasarkan tanggal atau nama perusahaan..." value="{{ $searchValue ?? '' }}">
        </div>

        <div class="filter-panel__select">
            <select name="rentang" class="form-field__select" aria-label="Rentang Waktu" data-filter-panel-auto-submit>
                <option value="hari-ini" {{ ($rangeValue ?? 'hari-ini') === 'hari-ini' ? 'selected' : '' }}>Hari Ini</option>
                <option value="minggu-ini" {{ ($rangeValue ?? '') === 'minggu-ini' ? 'selected' : '' }}>Minggu Ini</option>
                <option value="bulan-ini" {{ ($rangeValue ?? '') === 'bulan-ini' ? 'selected' : '' }}>Bulan Ini</option>
                <option value="bulan-tertentu" {{ ($rangeValue ?? '') === 'bulan-tertentu' ? 'selected' : '' }}>Bulan Tertentu</option>
                <option value="tahun-tertentu" {{ ($rangeValue ?? '') === 'tahun-tertentu' ? 'selected' : '' }}>Tahun Tertentu</option>
                <option value="semua" {{ ($rangeValue ?? '') === 'semua' ? 'selected' : '' }}>Semua</option>
            </select>
        </div>

        {{-- TODO #32: dropdown "Bulan" -- SEBELUM dropdown "Tahun" di
             bawah (urutan baca alami "Bulan X, Tahun Y"), cuma tampil
             kalau rentang aktif "bulan-tertentu". --}}
        @if (($rangeValue ?? '') === 'bulan-tertentu')
            <div class="filter-panel__select" data-filter-panel-year-wrap>
                <select name="bulan" class="form-field__select" aria-label="Bulan" data-filter-panel-auto-submit>
                    @for ($bulanOpsi = 1; $bulanOpsi <= 12; $bulanOpsi++)
                        <option value="{{ $bulanOpsi }}" {{ (string) ($monthValue ?? '') === (string) $bulanOpsi ? 'selected' : '' }}>{{ \Carbon\Carbon::create(null, $bulanOpsi, 1)->translatedFormat('F') }}</option>
                    @endfor
                </select>
            </div>
        @endif

        {{-- TODO #32: dropdown "Tahun" di sini DIPAKAI BERSAMA oleh
             "Tahun Tertentu" MAUPUN "Bulan Tertentu" (field `tahun` yang
             SAMA, $availableYears yang SAMA) -- aman karena kedua kondisi
             @if ini SALING EKSKLUSIF (rentang cuma bisa salah satu),
             tidak pernah keduanya tampil bersamaan. --}}
        @if (in_array($rangeValue ?? '', ['tahun-tertentu', 'bulan-tertentu'], true))
            <div class="filter-panel__select" data-filter-panel-year-wrap>
                <select name="tahun" class="form-field__select" aria-label="Tahun" data-filter-panel-auto-submit>
                    @forelse ($availableYears ?? [] as $tahunOpsi)
                        <option value="{{ $tahunOpsi }}" {{ (string) ($yearValue ?? '') === (string) $tahunOpsi ? 'selected' : '' }}>{{ $tahunOpsi }}</option>
                    @empty
                        {{-- Belum ada laporan sama sekali di database --
                             tidak ada tahun yang bisa ditawarkan. --}}
                        <option value="" disabled selected>Belum ada data</option>
                    @endforelse
                </select>
            </div>
        @endif

        {{-- Tombol "Terapkan Filter" & "Export PDF" DIHAPUS TOTAL di sini
             (bukan cuma disembunyikan) -- dropdown auto-submit + Enter di
             kolom cari sudah cukup untuk submit form ini. Aksi unduh PDF
             tetap ada per-laporan lewat ikon download di report-table
             (§8.2). --}}
    </form>
</div>
