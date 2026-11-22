{{--
    components/report/report-form.blade.php
    ------------------------------------------------------------------
    Panel kiri "Pengaturan Laporan" (design.md Â§9.1). Field id/name di sini
    dipakai juga oleh report-form-preview.js untuk live-update panel kanan
    (report-preview-panel) tanpa reload â€” jangan ganti nama field tanpa
    update JS-nya juga (public/assets/js/report-form-preview.js).

    Tombol "Export PDF" & ikon unduh di preview panel memanggil endpoint
    `generatePdf` yang sama (design.md Â§9.2, agents.md Â§8) â€” belum di-wire
    ke DomPDF karena package-nya belum terpasang (butuh konfirmasi
    composer, agents.md Â§7.6).

    UPDATE (permintaan langsung Mitchel): Nama Perusahaan & Nama PPC 1/2
    pakai components/report/searchable-input.blade.php — combobox kustom
    (ketik untuk memfilter, klik salah satu opsi, panel dropdown
    mengikuti desain aplikasi, BUKAN <datalist> bawaan browser). Tiap
    combobox submit 2 nilai: teks (`nama_perusahaan` dst., buat
    ditampilkan/live-preview) & ID asli tersembunyi (`nama_perusahaan_id`
    dst., INI yang dipakai Admin\LaporanController buat cari baris
    database — lihat resolveDataLaporan()). $companies/$ppcNames dikirim
    dari @create/@edit dalam bentuk [id => label], sudah dibuang
    duplikatnya kalau ada nama yang sama (lihat buildOptionList()).

    BARU (fix bug "Edit selalu bikin laporan baru"): komponen ini
    sekarang punya 2 mode, ditentukan dari ada/tidaknya variabel
    $laporan yang dikirim controller --
      - CREATE (Admin\LaporanController@create): $laporan tidak ada,
        $isEdit false, form submit ke report.store (POST, bikin baris
        baru), field kosong/default.
      - EDIT (Admin\LaporanController@edit): $laporan ADA, $isEdit true,
        form submit ke report.update (PUT, method-spoofed lewat
        @@method('PUT')) dengan {{ $laporan->id }}, field diisi dari
        $formValues (disiapkan controller lewat formValuesUntukEdit(),
        lihat komentar di sana). old() tetap diprioritaskan di atas
        $formValues supaya kalau validasi gagal & redirect back(), input
        terakhir user tidak hilang (bukan balik ke data lama sebelum
        diedit).
    Blade ini SENGAJA cuma baca $formValues (flat array), TIDAK
    mengakses relasi $laporan->customer/lokasi/ppc1/ppc2 langsung, biar
    tetap reusable & tidak tergantung struktur Eloquent.

    Pemakaian:
        @@include('components.report.report-form')
--}}
@php
    $isEdit = isset($laporan);
    $fv = $formValues ?? [];
    // TODO #26 (permintaan langsung Mitchel — alur Auditor "Preview &
    // Download PDF tanpa simpan"): FORM INI TETAP SAMA PERSIS untuk
    // Auditor (field-nya, bukan bikin form kedua) — cuma TOMBOLnya yang
    // beda, lihat blok @if($isAuditorLogin) di bawah. Auditor TIDAK
    // PERNAH melihat mode Edit ($isEdit) karena route report.edit sudah
    // diblokir middleware cegah.auditor (TODO #25), jadi aman anggap
    // Auditor = SELALU mode create di sini.
    $isAuditorLogin = auth()->check() && auth()->user()->isAuditor();
@endphp
<div class="card-panel" id="report-form-panel">
    <p class="report-form__title">Pengaturan Laporan</p>
    <p class="report-panel__subtitle">Masukkan detail untuk menghasilkan laporan PDF resmi.</p>

    @include('components.report.form-errors')

    <form method="POST" action="{{ $isEdit ? route('report.update', $laporan->id) : route('report.store') }}" id="report-form">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        @include('components.report.searchable-input', [
            'id' => 'nama_perusahaan', 'name' => 'nama_perusahaan',
            'label' => 'Nama Perusahaan', 'placeholder' => 'Ketik untuk mencari nama perusahaan...',
            'options' => $companies ?? [], 'value' => old('nama_perusahaan', $fv['nama_perusahaan'] ?? null),
            'selectedId' => old('nama_perusahaan_id', $fv['nama_perusahaan_id'] ?? null),
        ])

        <div class="form-field">
            <label for="tanggal_pelaksanaan" class="form-field__label">Tanggal Pelaksanaan</label>
            <input type="date" id="tanggal_pelaksanaan" name="tanggal_pelaksanaan" class="form-field__input" value="{{ old('tanggal_pelaksanaan', $fv['tanggal_pelaksanaan'] ?? '') }}">
        </div>

        <div class="form-field form-field-row">
            <div>
                <label for="jam_mulai" class="form-field__label">Jam Mulai</label>
                <input type="time" id="jam_mulai" name="jam_mulai" class="form-field__input" value="{{ old('jam_mulai', $fv['jam_mulai'] ?? '09:00') }}">
            </div>
            <div>
                <label for="jam_selesai" class="form-field__label">Jam Selesai</label>
                <input type="time" id="jam_selesai" name="jam_selesai" class="form-field__input" value="{{ old('jam_selesai', $fv['jam_selesai'] ?? '08:00') }}">
            </div>
        </div>

        <div class="form-field">
            <label for="lokasi_titik_sampling" class="form-field__label">Titik Sampling</label>
            <input type="text" id="lokasi_titik_sampling" name="lokasi_titik_sampling" class="form-field__input" placeholder="" value="{{ old('lokasi_titik_sampling', $fv['lokasi_titik_sampling'] ?? '') }}">
        </div>

        <div class="form-field">
            <label for="titik_koordinat" class="form-field__label">Titik Koordinat</label>
            <input type="text" id="titik_koordinat" name="titik_koordinat" class="form-field__input" placeholder="" value="{{ old('titik_koordinat', $fv['titik_koordinat'] ?? '') }}">
        </div>

        <div class="form-field">
            <label for="titik_uji" class="form-field__label">Titik Uji</label>
            <input type="text" id="titik_uji" name="titik_uji" class="form-field__input" placeholder="" value="{{ old('titik_uji', $fv['titik_uji'] ?? '') }}">
        </div>

        @include('components.report.searchable-input', [
            'id' => 'nama_ppc_1', 'name' => 'nama_ppc_1',
            'label' => 'Nama PPC 1', 'placeholder' => 'Nama PPC Pertama',
            'options' => $ppcNames ?? [], 'value' => old('nama_ppc_1', $fv['nama_ppc_1'] ?? null),
            'selectedId' => old('nama_ppc_1_id', $fv['nama_ppc_1_id'] ?? null),
        ])

        @include('components.report.searchable-input', [
            'id' => 'nama_ppc_2', 'name' => 'nama_ppc_2',
            'label' => 'Nama PPC 2', 'placeholder' => 'Nama PPC Kedua',
            'options' => $ppcNames ?? [], 'value' => old('nama_ppc_2', $fv['nama_ppc_2'] ?? null),
            'selectedId' => old('nama_ppc_2_id', $fv['nama_ppc_2_id'] ?? null),
        ])

        {{-- Ketiga tombol submit dengan nilai `aksi` berbeda, ke controller
             yang sesuai mode form ($isEdit -- lihat action <form> di atas):
             @store (buat baru) atau @update (edit). Setelah baris
             laporan_monitoring tersimpan/ter-update, redirect mengikuti
             `aksi`: simpan -> Riwayat Laporan, preview -> halaman Preview,
             export -> generatePdf (lihat redirectSetelahAksi() di
             controller). --}}
        {{-- TODO #26 (permintaan langsung Mitchel): untuk Auditor, TIDAK
             ADA tombol "Simpan Data" sama sekali (Auditor memang tidak
             boleh insert ke laporan_monitoring, lihat TODO #25/#26) —
             Preview & Export PDF pakai `formaction` supaya submit form
             yang SAMA ini langsung ke report.preview-adhoc/report.pdf-adhoc
             (bukan report.store), tanpa perlu field `aksi` sama sekali
             (masing2 route sudah jelas fungsinya sendiri-sendiri). Untuk
             Admin, 3 tombol asli (simpan/preview/export lewat field
             `aksi`, ditangani redirectSetelahAksi()) TIDAK berubah. --}}
        @if($isAuditorLogin)
            <div class="btn-row" style="margin-bottom: var(--space-sm);">
                <button type="submit" formaction="{{ route('report.preview-adhoc') }}" class="btn btn--outline btn--block">
                    @include('components.ico.icon', ['name' => 'eye', 'size' => 16])
                    Preview
                </button>
            </div>
            <button type="submit" formaction="{{ route('report.pdf-adhoc') }}" formtarget="_blank" class="btn btn--outline btn--block" data-confirm-download data-confirm-message="Unduh laporan ini sebagai PDF?">
                @include('components.ico.icon', ['name' => 'download', 'size' => 16])
                Export PDF
            </button>
        @else
            <div class="btn-row" style="margin-bottom: var(--space-sm);">
                <button type="submit" name="aksi" value="simpan" class="btn btn--primary">
                    @include('components.ico.icon', ['name' => 'save', 'size' => 16])
                    {{ $isEdit ? 'Perbarui Data' : 'Simpan Data' }}
                </button>
                <button type="submit" name="aksi" value="preview" class="btn btn--outline">
                    @include('components.ico.icon', ['name' => 'eye', 'size' => 16])
                    Preview
                </button>
            </div>
            <button type="submit" name="aksi" value="export" formtarget="_blank" class="btn btn--outline btn--block" data-confirm-download data-confirm-message="Simpan dan unduh laporan ini sebagai PDF?">
                @include('components.ico.icon', ['name' => 'download', 'size' => 16])
                Export PDF
            </button>
        @endif
    </form>
</div>
