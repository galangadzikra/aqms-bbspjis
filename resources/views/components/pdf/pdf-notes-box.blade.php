{{--
    components/pdf/pdf-notes-box.blade.php
    ------------------------------------------------------------------
    Kotak "Catatan:" kosong di antara tabel statistik & tanda tangan
    (halaman 2 PDF — lihat contoh gambar dari Mitchel). Sengaja dibikin
    KOSONG (bukan textarea beneran) karena ini template CETAK/PREVIEW,
    bukan form — pengisian catatan manual tulis tangan setelah dicetak,
    sama seperti kolom tanda tangan.

    Ditulis pakai elemen sederhana (bukan <textarea>) supaya aman dipakai
    ulang oleh DomPDF juga (form control kadang tidak konsisten di render
    PDF, agents.md/design.md §10).

    Pemakaian:
        @@include('components.pdf.pdf-notes-box')
--}}
<div class="pdf-notes-box">
    <p class="pdf-notes-box__label">Catatan:</p>
    <div class="pdf-notes-box__area" aria-hidden="true"></div>
</div>
