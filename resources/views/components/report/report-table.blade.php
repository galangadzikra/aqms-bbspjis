{{--
    components/report/report-table.blade.php
    ------------------------------------------------------------------
    Tabel Riwayat Laporan: No, Nama Perusahaan, Titik Sampling,
    Jam Sampling, ID Perangkat, Tanggal Laporan, Aksi (design.md §8.2).
    Kalau hasil filter kosong, tampilkan 1 baris pesan (design.md §14),
    bukan tabel kosong tanpa keterangan.

    UPDATE (permintaan langsung Mitchel): kolom Aksi sebelumnya cuma 2
    ikon (Lihat, Unduh) — ditambah Edit & Hapus (4 ikon total), lebar
    kolom & gap antar ikon dirapatkan supaya tetap rapi
    (icon-action-button--edit/--delete, lihat app.css §12). Aksi Hapus
    WAJIB dibungkus <form method="POST"> (bukan <a>) karena harus
    submit ke report.delete (DELETE) + popup konfirmasi (data-confirm-delete,
    lihat components/report/confirm-dialog.blade.php).

    UI FIX (kolom Aksi "belum rapi"): lebar kolom dilonggarkan
    (150px -> 176px) & rata tengah (th + td sama-sama text-align:center)
    supaya 4 ikon tidak lagi pas-pasan/mepet, sejajar rapi sama seperti
    kolom Tanggal Laporan menampilkan isinya — lihat juga aturan
    .report-table__actions & .report-table__delete-form di app.css §12
    yang mencegah ikon pecah baris.

    UI FIX (TODO #4, Fase 3, permintaan langsung Mitchel):
    - 2 kolom baru: "Titik Sampling" & "Jam Sampling" (label diperbarui
      lagi di TODO #2 — sebelumnya "Lokasi Titik Sampling" & "Jam
      Pengambilan Sampling", key array TIDAK ikut berubah, masih
      `lokasi_titik_sampling`/`jam_pengambilan_sampling`, lihat
      Admin\LaporanController@riwayat untuk asal datanya).
    - Nama Perusahaan yang panjang DIPOTONG pakai CSS ellipsis
      (.report-table__truncate, app.css) — nama LENGKAPNYA tetap ada
      lewat atribut title="" di <span>, jadi kebaca kalau di-hover
      (tooltip native browser, tanpa JS tambahan).

    UI FIX (TODO #2, permintaan langsung Mitchel): kolom "ID Perangkat"
    ditambahkan. REVISI TODO #3: nilainya sekarang lewat
    Admin\LaporanController@riwayat (key 'id_perangkat' di $reports),
    BUKAN hardcode langsung di blade ini lagi — konsisten dengan pola
    lokasi_titik_sampling/jam_pengambilan_sampling di atas. Isinya MASIH
    statis "BBSPJIS-AQM-01" untuk semua baris (sistem baru dukung 1
    alat, sama seperti App\Services\MonitoringService dashboard).
    JANGAN diubah jadi query beneran sebelum ada tabel `master_perangkat`
    (agents.md §4/§5 — jangan menebak skema itu).

    Pemakaian:
        @@include('components.report.report-table', ['reports' => $reports])
    $reports = koleksi/array of ['id', 'nama_perusahaan', 'tanggal_laporan',
                                  'lokasi_titik_sampling', 'jam_pengambilan_sampling',
                                  'id_perangkat']
--}}
<div class="card-panel table-scroll">
    <table class="report-table">
        <thead>
            <tr>
                <th style="width:48px;">No</th>
                <th>Nama Perusahaan</th>
                <th>Titik Sampling</th>
                <th style="width:120px;">Jam Sampling</th>
                <th style="width:140px;">ID Perangkat</th>
                <th>Tanggal Laporan</th>
                <th style="width:176px; text-align:center;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reports as $i => $report)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>
                        <span class="report-table__truncate" title="{{ $report['nama_perusahaan'] }}">{{ $report['nama_perusahaan'] }}</span>
                    </td>
                    <td>{{ $report['lokasi_titik_sampling'] ?? '-' }}</td>
                    <td>{{ $report['jam_pengambilan_sampling'] ?? '-' }}</td>
                    <td>{{ $report['id_perangkat'] ?? '-' }}</td>
                    <td>{{ $report['tanggal_laporan'] }}</td>
                    <td style="text-align:center;">
                        <div class="report-table__actions">
                            @include('components.report.icon-action-button', [
                                'type' => 'view', 'icon' => 'eye',
                                'href' => route('report.preview', $report['id']),
                                'label' => 'Lihat laporan',
                            ])
                            @include('components.report.icon-action-button', [
                                'type' => 'download', 'icon' => 'download',
                                'href' => route('report.pdf', $report['id']),
                                'label' => 'Unduh laporan',
                                'target' => '_blank',
                            ])
                            {{-- TODO #11 (permintaan langsung Mitchel): export CSV per laporan --}}
                            @include('components.report.icon-action-button', [
                                'type' => 'csv', 'icon' => 'table',
                                'href' => route('report.csv', $report['id']),
                                'label' => 'Export CSV',
                                'target' => '_blank',
                            ])
                            @include('components.report.icon-action-button', [
                                'type' => 'edit', 'icon' => 'pencil',
                                'href' => route('report.edit', $report['id']),
                                'label' => 'Edit laporan',
                            ])
                            <form method="POST" action="{{ route('report.delete', $report['id']) }}" class="report-table__delete-form">
                                @csrf
                                @method('DELETE')
                                @include('components.report.icon-action-button', [
                                    'type' => 'delete', 'icon' => 'trash-2',
                                    'as' => 'button',
                                    'label' => 'Hapus laporan ' . $report['nama_perusahaan'],
                                ])
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="report-table__empty">Tidak ada laporan ditemukan untuk filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
