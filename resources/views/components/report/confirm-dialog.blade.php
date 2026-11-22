{{--
    components/report/confirm-dialog.blade.php
    ------------------------------------------------------------------
    Popup konfirmasi kecil "Ya/Tidak" — awalnya khusus sebelum mengunduh
    PDF (permintaan langsung Mitchel), SEKARANG dipakai ulang juga untuk
    konfirmasi Hapus Laporan (components/report/icon-action-button.blade.php
    tipe 'delete'). SATU modal generik dipakai ulang di semua tempat yang
    butuh konfirmasi Ya/Tidak — bukan bikin popup terpisah per aksi
    (agents.md §6.1: partial dipakai >1 halaman/aksi masuk komponen).

    Cara pakai: taruh @@include ini SEKALI per layout (sudah ditaruh di
    layout.admin & layout.print-preview), lalu di elemen pemicu tambahkan:
      - `data-confirm-download` (+ `data-confirm-message`) untuk unduh PDF, ATAU
      - `data-confirm-delete` (+ `data-confirm-message`, opsional
        `data-confirm-title`) untuk hapus laporan.
    Judul dialog default "Unduh Laporan PDF?" (aksi unduh) — override lewat
    `data-confirm-title` (dipakai icon-action-button tipe delete supaya
    judulnya jadi "Hapus Laporan?"). Logic klik/konfirmasi ada di
    public/assets/js/confirm-download.js (JS murni, tanpa framework —
    sesuai agents.md §2).

    Pemakaian elemen pemicu:
        <a href="..." data-confirm-download data-confirm-message="Unduh laporan PT ABC?">...</a>
        <button type="submit" name="aksi" value="export" data-confirm-download>...</button>
        <button type="submit" data-confirm-delete data-confirm-title="Hapus Laporan?" data-confirm-message="Laporan PT ABC akan dihapus.">...</button>

    Pemakaian include (sekali per layout):
        @@include('components.report.confirm-dialog')
--}}
<div class="confirm-dialog" id="confirm-dialog" hidden aria-hidden="true">
    <div class="confirm-dialog__backdrop" data-confirm-cancel></div>
    <div class="confirm-dialog__box" role="alertdialog" aria-modal="true" aria-labelledby="confirm-dialog-title">
        <p class="confirm-dialog__title" id="confirm-dialog-title">Unduh Laporan PDF?</p>
        <p class="confirm-dialog__message" id="confirm-dialog-message">Berkas PDF akan diunduh ke perangkat Anda.</p>
        <div class="confirm-dialog__actions">
            <button type="button" class="btn btn--outline" data-confirm-cancel>Tidak</button>
            <button type="button" class="btn btn--primary" id="confirm-dialog-accept" data-confirm-accept>Ya, Unduh</button>
        </div>
    </div>
</div>
