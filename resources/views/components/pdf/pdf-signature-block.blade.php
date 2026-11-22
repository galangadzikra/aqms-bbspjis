{{--
    components/pdf/pdf-signature-block.blade.php
    ------------------------------------------------------------------
    2 kolom tanda tangan Petugas Pengambil Contoh 1 & 2 (design.md §10.6).

    KEPUTUSAN FINAL (hardcode, permintaan Mitchel): kolom PPC 1 TIDAK
    ADA tulisan "Bandung, ....." sama sekali (baris kosong beneran,
    bukan disembunyikan CSS); kolom PPC 2 tetap ADA "Bandung, ....."
    sebagai titik-titik statis (BUKAN tanggal otomatis — $tanggalCetak
    sudah tidak dipakai).

    TETAP pakai <table> 4 baris (bukan 2 <td>+<br>): supaya baris kosong
    PPC 1 sejajar tinggi dengan baris "Bandung, ....." PPC 2, jadi label
    jabatan kedua kolom tetap sejajar. JANGAN hapus <td></td> kosong itu
    walau kelihatan tidak berguna — pernah jadi bug alignment.

    ppc1/ppc2 dari LaporanMonitoring::ppc1()/ppc2() (tabel mst_ppc). PPC
    1 wajib diisi (validasi @store), fallback '-' cuma jaga-jaga. PPC 2
    opsional (design.md §9.1) -> "-" kalau kosong.

    Pemakaian:
        @@include('components.pdf.pdf-signature-block', ['ppc1' => $laporan['ppc_1'], 'ppc2' => $laporan['ppc_2']])
--}}
<table class="pdf-signature-block">
    <tr>
        <td></td>
        <td>Bandung, .........................</td>
    </tr>
    <tr>
        <td>Petugas Pengambil Contoh 1,</td>
        <td>Petugas Pengambil Contoh 2,</td>
    </tr>
    <tr>
        <td><span class="sig-space"></span></td>
        <td><span class="sig-space"></span></td>
    </tr>
    <tr>
        <td>({{ $ppc1 ?? '-' }})</td>
        <td>({{ $ppc2 ?? '-' }})</td>
    </tr>
</table>
