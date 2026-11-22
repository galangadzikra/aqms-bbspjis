{{--
    components/report/report-preview-panel.blade.php
    ------------------------------------------------------------------
    Panel kanan "Pratinjau Halaman Laporan" (design.md §9.2). Live-preview
    di-update di SISI KLIEN (JS murni, tanpa request server) begitu form
    kiri diisi -- lihat public/assets/js/report-form-preview.js, supaya
    "otomatis update" terasa instan sesuai desain.

    UI FIX (permintaan langsung Mitchel, ronde ke-2 -- MEMBALIK keputusan
    sebelumnya): SEBELUMNYA panel ini menyembunyikan tabel di balik
    placeholder abu-abu "Lengkapi form untuk melihat pratinjau" sampai
    ada field yang diisi (ini tadinya keputusan final yang didokumentasikan
    di design.md §14 lama). Sekarang DIBALIK: tabel pratinjau SELALU
    tampil sejak halaman dimuat, tidak pernah disembunyikan lagi --
    field yang belum diisi user cukup tampil KOSONG (blank) di selnya,
    KECUALI baris Tanggal/Jam Mulai & Selesai yang levelnya campuran
    (Jam sudah ada default 09:00/08:00 dari form, tapi Tanggal belum) --
    untuk baris itu bagian tanggalnya tampil "-" selama Tanggal
    Pelaksanaan belum dipilih (lihat pdf-metadata-grid.blade.php).
    NB: design.md §14 masih menyebutkan perilaku LAMA (placeholder) --
    Mitchel yang akan meng-update catatan itu sendiri (agents.md §10:
    hanya Mitchel yang mengubah agents.md/design.md).

    Konsekuensinya #preview-placeholder & logic show/hide di JS sudah
    tidak diperlukan lagi -- dihapus dari sini maupun dari
    report-form-preview.js supaya tidak ada dead code/markup yang
    ditinggal.

    UPDATE (permintaan langsung Mitchel, lampiran contoh UI): ikon unduh
    di pojok kanan atas panel ini DIHAPUS -- panel ini sekarang murni
    pratinjau (read-only), tanpa aksi apapun di headernya. Unduh PDF
    tetap bisa lewat tombol "Export PDF" di panel form kiri
    (components/report/report-form.blade.php), yang submit ke aksi yang
    sama (design.md §9.2, agents.md §8) -- tidak ada endpoint yang hilang,
    cuma jalur pintas ikon di panel ini yang dicabut.

    FIX (permintaan langsung Mitchel, lampiran contoh UI): panel ini
    SEBELUMNYA cuma menampilkan header + metadata, tanpa tabel data sama
    sekali (beda dari contoh gambar yang dilampirkan). Sekarang
    `pdf-data-table` ikut disertakan supaya pratinjau menggambarkan
    keseluruhan layout halaman 1 laporan, sama seperti yang nanti benar-
    benar tampil di Preview Laporan & PDF asli. Karena data pengukuran
    per jam baru ADA setelah laporan disimpan (bergantung sesi & alat --
    lihat agents.md §4 poin 1 & 13), tabel di sini memakai BARIS CONTOH
    (dummy, sama dengan Admin\LaporanController@dummyRows) murni sebagai
    gambaran format/kolom -- bukan data pemantauan sungguhan. Jangan
    mengganti ini jadi data asli sebelum backend statistik per jam selesai
    (agents.md §9).

    Pemakaian:
        @@include('components.report.report-preview-panel')
--}}
@php
    // Fallback kalau komponen ini di-include tanpa data dari controller
    // (seharusnya tidak terjadi -- Admin\LaporanController@create SEKARANG
    // selalu kirim SEMUA 24 baris dummyRows()). Disamakan dengan
    // dummyRows() yang sekarang juga cuma label jam + nilai NULL (dirender
    // "-" oleh pdf-data-table.blade.php) -- permintaan langsung Mitchel:
    // "kalau data belum ada isi tabel dengan (-)", bukan angka karangan.
    $previewRows = $previewRows ?? [
        ['jam' => '09:00', 'pm10' => null, 'pm25' => null, 'suhu' => null, 'kelembaban' => null, 'barometer' => null, 'tvoc' => null],
        ['jam' => '10:00', 'pm10' => null, 'pm25' => null, 'suhu' => null, 'kelembaban' => null, 'barometer' => null, 'tvoc' => null],
        ['jam' => '11:00', 'pm10' => null, 'pm25' => null, 'suhu' => null, 'kelembaban' => null, 'barometer' => null, 'tvoc' => null],
    ];
@endphp
<div class="card-panel" id="report-preview-panel">
    <p class="report-preview-panel__title">Pratinjau Halaman Laporan</p>
    <p class="report-panel__subtitle">Tampilan draf laporan berdasarkan format resmi BBSPJIS.</p>

    <div class="report-preview-panel__body">
        <div class="pdf-preview-mini" id="preview-live">
            @include('components.pdf.pdf-report-header')
            @include('components.pdf.pdf-metadata-grid', ['preview' => true])
            @include('components.pdf.pdf-data-table', ['rows' => $previewRows])
            <p class="text-secondary" style="font-size: var(--pdf-footer-size); padding: var(--space-xs) 0 0;">
                Contoh format tabel -- data pengukuran per jam sesungguhnya tampil setelah laporan disimpan.
            </p>
        </div>
    </div>
</div>
