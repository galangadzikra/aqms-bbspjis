{{--
    components/report/searchable-input.blade.php
    ------------------------------------------------------------------
    Input teks dengan dropdown pencarian (permintaan langsung Mitchel:
    "Nama Perusahaan & Nama PPC selain diklik ada searchable dropdown,
    jadi kalau ketik 'a' cuma yang ada huruf 'a' yang tertampil").

    UPDATE (permintaan langsung Mitchel: "tampilan dropdown masih
    berantakan, kalau muncul harus di bawah aja jangan di samping, dan
    ada desain jangan polos"): <datalist> HTML5 native diganti komponen
    combobox kustom (vanilla JS, TANPA library eksternal — agents.md
    §2). Panel dropdown SELALU absolute persis di bawah input, full
    di-style ikut desain aplikasi. Logic filter/pilih ada di
    public/assets/js/searchable-select.js.

    FIX PENTING (Mitchel: "Perusahaan tidak ditemukan" padahal sudah
    pilih dari daftar, kadang bisa kadang tidak): AKAR MASALAHNYA versi
    sebelumnya cuma mengandalkan KECOCOKAN TEKS PERSIS antara nilai
    input & baris di database (Admin\LaporanController@store:
    `TbCustomer::where('nmcustomer', $request->input('nama_perusahaan'))`)
    — rawan gagal karena spasi tersembunyi/beda kapitalisasi di data
    lama, atau race condition mousedown/blur di JS. Sekarang komponen
    ini SEKALIGUS mengirim ID asli lewat hidden input tersembunyi
    ({name}_id) begitu opsi dipilih dari dropdown — controller bisa
    langsung cari pakai ID itu (jauh lebih pasti daripada cocokkan
    teks), teks cuma buat ditampilkan/dicari. Lihat store() di
    controller untuk logic pemakaiannya (tetap ada fallback ke teks
    kalau hidden ID kosong, jaga-jaga JS mati).

    Prop:
        $id           — dipakai untuk id input & id panel ({id}-listbox)
        $name         — atribut name untuk form submit (teks tampilan)
        $label        — teks label
        $placeholder  — placeholder input
        $options      — array asosiatif [id => label] (id asli dari
                        database, dipakai isi hidden field & data-id di
                        tiap opsi). WAJIB asosiatif (bukan list biasa),
                        karena key-nya itulah yang dikirim ke hidden
                        field — controller (Admin\LaporanController)
                        sudah menyiapkan $companies/$ppcNames dalam
                        bentuk ini lewat ->pluck('nama', 'id').
        $value        — nilai teks terisi (opsional, biasanya old())
        $selectedId   — ID yang sudah terpilih (opsional, dipakai saat
                        prefill form edit)

    Pemakaian:
        @@include('components.report.searchable-input', [
            'id' => 'nama_perusahaan', 'name' => 'nama_perusahaan',
            'label' => 'Nama Perusahaan', 'placeholder' => 'PT ABC Indonesia',
            'options' => $companies, 'value' => old('nama_perusahaan'),
            'selectedId' => old('nama_perusahaan_id'),
        ])
--}}
<div class="form-field">
    <label for="{{ $id }}" class="form-field__label">{{ $label }}</label>
    <div class="searchable-select" data-searchable-select>
        <input
            type="text"
            id="{{ $id }}"
            name="{{ $name }}"
            class="form-field__input searchable-select__input"
            placeholder="{{ $placeholder ?? '' }}"
            value="{{ $value ?? '' }}"
            autocomplete="off"
            role="combobox"
            aria-expanded="false"
            aria-autocomplete="list"
            aria-controls="{{ $id }}-listbox"
            data-searchable-select-input
        >
        <input type="hidden" name="{{ $name }}_id" value="{{ $selectedId ?? '' }}" data-searchable-select-hidden>
        @include('components.ico.icon', ['name' => 'chevron-down', 'size' => 16, 'class' => 'ico searchable-select__chevron'])

        <ul class="searchable-select__panel" id="{{ $id }}-listbox" role="listbox" hidden data-searchable-select-panel>
            @foreach($options ?? [] as $optionId => $optionLabel)
                <li class="searchable-select__option" role="option" data-value="{{ $optionLabel }}" data-id="{{ $optionId }}">{{ $optionLabel }}</li>
            @endforeach
            <li class="searchable-select__empty" hidden data-searchable-select-empty>Tidak ada hasil yang cocok.</li>
        </ul>
    </div>
</div>
