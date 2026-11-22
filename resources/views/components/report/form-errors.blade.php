{{--
    components/report/form-errors.blade.php
    ------------------------------------------------------------------
    UI FIX (permintaan langsung Mitchel — "tombol Preview bug, klik
    malah balik ke halaman admin lagi"): AKAR MASALAH BUKAN di tombol
    "Preview" atau routing-nya (report.store/report.preview sudah
    benar) — Admin\LaporanController@store MEMANG sengaja balik ke
    form yang sama (`back()->withErrors(...)->withInput()`) kalau Nama
    Perusahaan/PPC 1/PPC 2 yang diketik tidak cocok PERSIS dengan data
    di database (lihat komentar lengkap di LaporanController@store).

    Sebelumnya TIDAK ADA satupun tempat yang menampilkan error itu ke
    user (report-form.blade.php maupun searchable-input.blade.php tidak
    ada @error sama sekali) — jadi begitu validasi gagal, user cuma
    lihat "balik ke halaman Pengaturan Laporan" tanpa penjelasan,
    persis kelihatan seperti tombol Preview tidak berfungsi/bug,
    padahal sebenarnya submit-nya jalan tapi gagal validasi secara
    senyap. Ini kenapa "sudah diperbaiki beberapa kali tidak ada
    perubahan" — perbaikan sebelumnya kemungkinan menyasar tombol/JS,
    padahal masalahnya di sisi server yang tidak memberi feedback sama
    sekali.

    Komponen ini menampilkan SEMUA pesan error validasi (baik dari
    aksi "simpan", "preview", maupun "export" — ketiganya submit ke
    controller yang sama) dalam 1 banner di atas form, supaya user
    langsung tahu field mana yang perlu diperbaiki (mis. "Perusahaan
    tidak ditemukan. Pilih salah satu dari daftar yang tersedia.").

    Pemakaian:
        @@include('components.report.form-errors')
--}}
@if ($errors->any())
    <div class="form-alert form-alert--error" role="alert">
        @include('components.ico.icon', ['name' => 'circle-alert', 'size' => 18])
        <div class="form-alert__body">
            <strong>Data belum bisa diproses:</strong>
            <ul class="form-alert__list">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
