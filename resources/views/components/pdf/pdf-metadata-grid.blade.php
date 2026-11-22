{{--
    components/pdf/pdf-metadata-grid.blade.php
    ------------------------------------------------------------------
    Grid 2 kolom metadata laporan (design.md §10.2): kiri = Nama
    Perusahaan/Lokasi/Titik Koordinat/Titik Uji, kanan = Tanggal/Jam
    Mulai, Tanggal/Jam Selesai, Nama PPC.

    Kolom kiri & kanan masing-masing punya <table> independen sendiri
    (dibungkus 1 <tr>/<td> di table pembungkus luar) — supaya jumlah
    baris satu kolom TIDAK memaksa tinggi baris kolom lainnya. Ditulis
    pakai <table> bersarang (bukan CSS grid) — dipakai bersama oleh
    preview layar & DomPDF (design.md §10).

    Tiap nilai dibungkus `<span data-preview-field="...">` — dipakai
    report-form-preview.js untuk live-preview di Pengaturan Laporan.
    Tidak berpengaruh ke render normal/DomPDF.

    Susunan baris:
        Kolom kiri:  Nama Perusahaan, Lokasi, Titik Koordinat, Titik Uji
        Kolom kanan: Tanggal/Jam Mulai, Tanggal/Jam Selesai, Nama PPC

    Pemakaian:
        @@include('components.pdf.pdf-metadata-grid', ['laporan' => $laporan])
        (atau mode preview kosong sebelum form terisi:)
        @@include('components.pdf.pdf-metadata-grid', ['preview' => true])
--}}
@php
    // UI FIX (permintaan langsung Mitchel, ronde ke-2: "tabel preview
    // selalu tampil, field yang belum diisi dikosongkan saja"):
    // SEBELUMNYA fallback ini memakai teks CONTOH ("PT Industri Contoh",
    // "Kawasan Industri Terpadu", dst.) supaya mini-preview tidak terlihat
    // "kosong melompong" waktu masih disembunyikan di balik placeholder.
    // Sekarang mini-preview SELALU tampil sejak awal (lihat
    // report-preview-panel.blade.php), jadi teks contoh itu MENYESATKAN --
    // terlihat seperti data yang sudah terisi padahal admin belum
    // mengetik apa pun. Diganti '' (kosong) untuk field yang murni
    // disalin apa adanya dari form.
    //
    // KHUSUS tanggal_mulai/tanggal_selesai: fallback ke '-' (BUKAN ''),
    // karena baris ini SELALU tampil berdampingan dengan jam_mulai/
    // jam_selesai yang justru SUDAH punya nilai default nyata (09:00/
    // 08:00, form) -- kalau tanggalnya dibiarkan '' jadi ", 09:00" yang
    // aneh/ambigu. '-' menandakan dengan jelas "tanggal belum dipilih"
    // tanpa merusak bagian jam yang memang sudah terisi.
    //
    // ppc_1/ppc_2 sudah default '' dari sebelumnya (permintaan lain,
    // masih relevan & konsisten dengan aturan ini) -- tidak berubah.
    $laporan = $laporan ?? [
        'nama_perusahaan' => '',
        'lokasi' => '',
        'titik_koordinat' => '',
        'titik_uji' => '',
        'tanggal_mulai' => '-',
        'tanggal_selesai' => '-',
        'jam_mulai' => '09:00',
        'jam_selesai' => '08:00',
        'ppc_1' => '',
        'ppc_2' => '',
    ];
@endphp
<table class="pdf-metadata-grid">
    <tr>
        <td class="pdf-metadata-grid__col">
            <table class="pdf-metadata-grid__inner">
                <tr>
                    <td class="meta-label">Nama Perusahaan</td>
                    <td class="meta-colon">:</td>
                    <td><span data-preview-field="nama_perusahaan">{{ $laporan['nama_perusahaan'] }}</span></td>
                </tr>
                <tr>
                    <td class="meta-label">Lokasi</td>
                    <td class="meta-colon">:</td>
                    <td><span data-preview-field="lokasi_titik_sampling">{{ $laporan['lokasi'] }}</span></td>
                </tr>
                <tr>
                    <td class="meta-label">Titik Koordinat</td>
                    <td class="meta-colon">:</td>
                    {{-- UPDATE (permintaan langsung Mitchel — REVERT dari
                         fitur auto-konversi DDM sebelumnya: "titik koordinat
                         manual saja, tampilkan persis apa yang diketik"):
                         SEBELUMNYA di sini konversi lewat
                         \App\Helpers\CoordinateHelper::toDdm($laporan['titik_koordinat'])
                         — SEKARANG tampilkan $laporan['titik_koordinat']
                         apa adanya, TIDAK diformat ulang sama sekali.
                         CoordinateHelper.php SUDAH DIHAPUS (jadi mubazir,
                         ini satu-satunya tempat yang memanggilnya). --}}
                    <td><span data-preview-field="titik_koordinat">{{ $laporan['titik_koordinat'] }}</span></td>
                </tr>
                <tr>
                    <td class="meta-label">Titik Uji</td>
                    <td class="meta-colon">:</td>
                    <td><span data-preview-field="titik_uji">{{ $laporan['titik_uji'] }}</span></td>
                </tr>
            </table>
        </td>
        <td class="pdf-metadata-grid__gap"></td>
        <td class="pdf-metadata-grid__col">
            <table class="pdf-metadata-grid__inner">
                <tr>
                    <td class="meta-label">Tanggal / Jam Mulai</td>
                    <td class="meta-colon">:</td>
                    <td><span data-preview-field="tanggal_mulai">{{ $laporan['tanggal_mulai'] }}</span>, <span data-preview-field="jam_mulai">{{ $laporan['jam_mulai'] }}</span></td>
                </tr>
                <tr>
                    <td class="meta-label">Tanggal / Jam Selesai</td>
                    <td class="meta-colon">:</td>
                    <td><span data-preview-field="tanggal_selesai">{{ $laporan['tanggal_selesai'] }}</span>, <span data-preview-field="jam_selesai">{{ $laporan['jam_selesai'] }}</span></td>
                </tr>
                <tr>
                    <td class="meta-label">Nama PPC</td>
                    <td class="meta-colon">:</td>
                    <td>
                        <span data-preview-field="nama_ppc">@if(!empty($laporan['ppc_1']))1. {{ $laporan['ppc_1'] }}@endif @if(!empty($laporan['ppc_2']))<br>2. {{ $laporan['ppc_2'] }}@endif</span>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
