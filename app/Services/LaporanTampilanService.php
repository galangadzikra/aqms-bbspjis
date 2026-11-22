<?php

namespace App\Services;

use App\Models\LaporanMonitoring;
use App\Models\MasterPerangkat;
use App\Models\MonitoringUdara;
use App\Models\MstPpc;
use App\Models\TbCustomer;
use Carbon\Carbon;

// Susun data laporan untuk tampilan: Riwayat Laporan, dropdown form, preview/PDF, export CSV. Controller (Admin\LaporanController) tetap urus request/routing (query filter+pagination, validasi, store/update/destroy).
class LaporanTampilanService
{
    /** @var StatistikService */
    private $statistik;

    public function __construct(StatistikService $statistik)
    {
        $this->statistik = $statistik;
    }

    /**
     * lokasi_titik_sampling dari relasi lokasi() (beda konsep dari master_perangkat.lokasi_monitoring), jam_pengambilan_sampling dari jam_mulai, id_perangkat dari MasterPerangkat.
     *
     * @param \Illuminate\Support\Collection<int, LaporanMonitoring> $items
     */
    public function petakanBarisRiwayat($items)
    {
        return $items->map(function (LaporanMonitoring $laporan) {
            return [
                'id' => $laporan->id,
                'nama_perusahaan' => optional($laporan->customer)->nmcustomer ?? '(perusahaan tidak ditemukan)',
                'tanggal_laporan' => optional($laporan->tanggal_pelaksanaan)->translatedFormat('d F Y'),
                'lokasi_titik_sampling' => optional($laporan->lokasi)->nama_lokasi ?? '-',
                'jam_pengambilan_sampling' => $laporan->jam_mulai ? substr($laporan->jam_mulai, 0, 5) : '-',
                'id_perangkat' => MasterPerangkat::kodeAlatAktifPertama(),
            ];
        });
    }

    // Tahun DISTINCT (urut terbaru dulu) yang punya laporan — isi dropdown filter Tahun di filter-panel.blade.php.
    public function tahunTersedia()
    {
        return LaporanMonitoring::selectRaw('DISTINCT YEAR(tanggal_pelaksanaan) as tahun')
            ->whereNotNull('tanggal_pelaksanaan')
            ->orderByDesc('tahun')
            ->pluck('tahun');
    }

    // Opsi dropdown Nama Perusahaan — lihat buildOptionList() untuk fix ID vs index posisi & nama duplikat.
    public function daftarPerusahaan(): array
    {
        return $this->buildOptionList(
            TbCustomer::untukPemantauanUdara()->orderBy('nmcustomer')->pluck('nmcustomer', 'id_customer')
        );
    }

    // Opsi dropdown Nama PPC 1/2 — sama seperti daftarPerusahaan().
    public function daftarPpc(): array
    {
        return $this->buildOptionList(
            MstPpc::visible()->orderBy('nama_ppc')->pluck('nama_ppc', 'id_ppc')
        );
    }

    // pluck($kolom, $key) supaya array key-nya id_customer/id_ppc asli (bukan index posisi 0,1,2...) — searchable-input.blade.php pakai key ini sebagai data-id. array_unique() buang nama duplikat (data lama, id beda tapi nama sama) supaya tidak dobel di dropdown.
    private function buildOptionList($rows): array
    {
        return array_unique($rows->all());
    }

    // Prefill components/report/report-form.blade.php saat edit — format tanggal/jam disamakan dengan atribut HTML input (date -> Y-m-d, time -> H:i).
    public function formValuesUntukEdit(LaporanMonitoring $laporan): array
    {
        return [
            'nama_perusahaan' => optional($laporan->customer)->nmcustomer,
            'nama_perusahaan_id' => $laporan->id_customer,
            'tanggal_pelaksanaan' => optional($laporan->tanggal_pelaksanaan)->format('Y-m-d'),
            'jam_mulai' => $this->formatJamUntukInput($laporan->jam_mulai),
            'jam_selesai' => $this->formatJamUntukInput($laporan->jam_selesai),
            'lokasi_titik_sampling' => optional($laporan->lokasi)->nama_lokasi,
            'titik_koordinat' => optional($laporan->lokasi)->titik_koordinat,
            'titik_uji' => $laporan->titik_uji,
            'nama_ppc_1' => optional($laporan->ppc1)->nama_ppc,
            'nama_ppc_1_id' => $laporan->id_ppc_1,
            'nama_ppc_2' => optional($laporan->ppc2)->nama_ppc,
            'nama_ppc_2_id' => $laporan->id_ppc_2,
        ];
    }

    // Sama seperti formatJam(), tapi fallback null (bukan "-") supaya <input type="time"> tidak invalid.
    private function formatJamUntukInput($jam): ?string
    {
        if (!$jam) {
            return null;
        }

        try {
            return Carbon::parse($jam)->format('H:i');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * 1 pintu untuk hitung statistik (StatistikService) sebelum baca data
     * tampilan — dipakai preview/PDF/CSV (unduhCsv() di bawah) supaya
     * urutannya konsisten di 1 tempat saja. Data selalu dari row
     * LaporanMonitoring asli (bukan dummy), dipakai bareng ketiganya.
     *
     * @return array{laporan: array, rows: array, stats: array}
     */
    public function siapkanUntukTampilan(LaporanMonitoring $laporan): array
    {
        // $peringatan membedakan "gagal konek raw_monitoring" vs "memang tidak ada data" — ditampilkan sebagai banner di report.preview-laporan saja, TIDAK ikut ke PDF (dokumen resmi tetap bersih).
        $peringatan = null;

        try {
            $this->statistik->generateLaporanFinal($laporan);
            $laporan->load(['detail', 'statistik']);

            if ($laporan->detail->isEmpty() && $laporan->statistik->isEmpty()) {
                $peringatan = 'Tidak ada data monitoring yang tercatat pada rentang tanggal & jam yang dipilih (' .
                    optional($laporan->tanggal_pelaksanaan)->format('d/m/Y') . ', ' .
                    $this->formatJam($laporan->jam_mulai) . '–' . $this->formatJam($laporan->jam_selesai) .
                    '). Cek kembali tanggal/jam laporan, atau pastikan alat memang menyala pada rentang itu.';
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal hitung statistik laporan #' . $laporan->id . ' (kemungkinan koneksi raw_monitoring): ' . $e->getMessage());
            $peringatan = 'Gagal menghitung rata-rata per jam & statistik — tidak bisa terhubung ke database sensor ' .
                '(raw_monitoring). Pastikan komputer ini berada di jaringan yang sama dengan alat pemantauan ' .
                '(atau tersambung VPN ke jaringan itu), lalu coba lagi.';
        }

        return [
            'laporan' => $this->laporanUntukTampilan($laporan),
            'rows' => $this->rowsUntukTampilan($laporan),
            'stats' => $this->statsUntukTampilan($laporan),
            'peringatan' => $peringatan,
        ];
    }

    private function laporanUntukTampilan(LaporanMonitoring $laporan): array
    {
        $tanggalMulai = $laporan->tanggal_pelaksanaan;
        $jamMulai = $this->formatJam($laporan->jam_mulai);
        $jamSelesai = $this->formatJam($laporan->jam_selesai);

        // Sesi sampling BBSPJIS selalu ~24 jam lintas hari kalender — tanggal_selesai SELALU +1 hari dari tanggal_mulai, apa pun jam_selesai-nya.
        $tanggalSelesai = $tanggalMulai ? $tanggalMulai->copy() : null;
        if ($tanggalSelesai && $laporan->jam_mulai && $laporan->jam_selesai) {
            $tanggalSelesai->addDay();
        }

        return [
            'id' => $laporan->id,
            'nama_perusahaan' => optional($laporan->customer)->nmcustomer ?? '-',
            'lokasi' => optional($laporan->lokasi)->nama_lokasi ?? '-',
            'titik_koordinat' => optional($laporan->lokasi)->titik_koordinat ?? '-',
            'titik_uji' => $laporan->titik_uji ?? '-',
            'tanggal_mulai' => $tanggalMulai ? $tanggalMulai->translatedFormat('d F Y') : '-',
            'tanggal_selesai' => $tanggalSelesai ? $tanggalSelesai->translatedFormat('d F Y') : '-',
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'ppc_1' => optional($laporan->ppc1)->nama_ppc ?? '-',
            // PPC 2 sengaja null (bukan '-') kalau tidak diisi — pdf-signature-block.blade.php yang menentukan tampilannya.
            'ppc_2' => optional($laporan->ppc2)->nama_ppc,
        ];
    }

    /**
     * Tabel SELALU tampil lengkap (1 baris/jam dari jam_mulai s.d.
     * jam_selesai, lihat jamSlots()) — baris tanpa data diisi null di
     * sini, dirender '-' per sel oleh pdf-data-table.blade.php.
     */
    private function rowsUntukTampilan(LaporanMonitoring $laporan): array
    {
        $slots = $this->jamSlots($laporan);

        // groupBy (bukan keyBy) — sesi 24 jam penuh (jam_mulai==jam_selesai) bikin label jam yang sama muncul 2x di $slots (awal & akhir sesi), keyBy akan menghilangkan salah satunya. ->values() reset key per grup jadi 0,1,2,... supaya lookup by-index di bawah aman (butuh LaporanMonitoring::detail() orderBy('id')).
        $existing = $laporan->detail->groupBy(function ($d) {
            return $this->formatJam($d->jam);
        })->map(function ($grup) {
            return $grup->values();
        });

        // Counter kemunculan tiap label jam — kemunculan ke-1 ambil baris ke-0 dari grupnya, kemunculan ke-2 (cuma terjadi di sesi 24 jam) ambil baris ke-1.
        $hitungKemunculan = [];

        return collect($slots)->map(function ($jam) use ($existing, &$hitungKemunculan) {
            $ke = $hitungKemunculan[$jam] ?? 0;
            $hitungKemunculan[$jam] = $ke + 1;

            $d = optional($existing->get($jam))->get($ke);

            return [
                'jam' => $jam,
                'pm10' => $d->pm10 ?? null,
                'pm25' => $d->pm25 ?? null,
                'suhu' => $d->suhu ?? null,
                'kelembaban' => $d->kelembaban ?? null,
                'barometer' => $d->barometer ?? null,
                'tvoc' => $d->tvoc ?? null,
            ];
        })->all();
    }

    // Daftar jam (H:i) dari jam_mulai s.d. jam_selesai — jam_selesai SELALU +1 hari (sesi selalu lintas hari kalender). Cuma bentuk tabel, aman dipanggil walau laporan_detail masih kosong.
    private function jamSlots(LaporanMonitoring $laporan): array
    {
        if (!$laporan->jam_mulai || !$laporan->jam_selesai) {
            return [];
        }

        try {
            $mulai = Carbon::parse($laporan->jam_mulai)->second(0);
            $selesai = Carbon::parse($laporan->jam_selesai)->second(0)->addDay();

            $slots = [];
            $jam = $mulai->copy();
            while ($jam->lte($selesai)) {
                $slots[] = $jam->format('H:i');
                $jam->addHour();
            }

            return $slots;
        } catch (\Throwable $e) {
            // format jam tidak terduga — tabel jadi kosong (fallback ke
            // tampilan "Belum ada data..." di pdf-data-table), jangan
            // sampai preview/PDF error.
            return [];
        }
    }

    private function statsUntukTampilan(LaporanMonitoring $laporan): array
    {
        $stats = [];

        foreach ($laporan->statistik as $s) {
            $stats[$s->parameter] = [
                'min' => $s->minimum,
                'max' => $s->maximum,
                'avg' => $s->average,
                'sdev' => $s->s_dev,
                // U-Presisi/U-95%/%RSU: cuma terisi untuk PM10 & PM2.5
                // (App\Services\StatistikService — dokumen rumus resmi
                // dari lab). Untuk parameter lain nilainya NULL di DB,
                // isset() di blade otomatis jatuh ke "-", TIDAK perlu
                // dikecualikan manual di sini.
                'u_presisi' => $s->u_presisi,
                'u_95' => $s->u_95,
                'rsu_persen' => $s->rsu_persen,
            ];
        }

        // pdf-statistics-table & pdf-uncertainty-table pakai isset() buat
        // memutuskan tampil angka atau "-" — kalau parameter belum
        // punya baris statistik sama sekali (belum digenerate), JANGAN
        // isi key-nya sama sekali (bukan diisi '-'), supaya isset()
        // tetap false dan placeholder tampil benar, bukan error
        // number_format() atas string '-'.
        return $stats;
    }

    private function formatJam($jam): string
    {
        if (!$jam) {
            return '-';
        }

        try {
            return Carbon::parse($jam)->format('H:i');
        } catch (\Throwable $e) {
            return (string) $jam;
        }
    }

    /**
     * Cuma 24 label jam, semua nilai null (dirender "-" oleh pdf-data-table.blade.php) — dipakai report-preview-panel (mini preview form create/edit) sebelum laporan_detail asli ada. Tidak dipakai preview/PDF/CSV yang sudah jadi (itu pakai siapkanUntukTampilan()).
     */
    public function dummyRows(): array
    {
        $jamSlots = [
            '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00',
            '17:00', '18:00', '19:00', '20:00', '21:00', '22:00', '23:00', '00:00',
            '01:00', '02:00', '03:00', '04:00', '05:00', '06:00', '07:00', '08:00',
        ];

        return collect($jamSlots)->map(function ($jam) {
            return [
                'jam' => $jam,
                'pm10' => null,
                'pm25' => null,
                'suhu' => null,
                'kelembaban' => null,
                'barometer' => null,
                'tvoc' => null,
            ];
        })->all();
    }

    /**
     * Export CSV per laporan, 4 bagian: info input, data mentah
     * (raw_monitoring, semua baris asli, bukan rata-rata), detail per
     * jam, statistik — 3 dari 4 bagian reuse siapkanUntukTampilan()
     * supaya konsisten dengan PDF. Delimiter titik-koma (locale Excel
     * Indonesia), angka pakai titik desimal (sama seperti PDF), BOM
     * UTF-8 (simbol satuan µg/m³, °C kebaca benar di Excel).
     *
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function unduhCsv(LaporanMonitoring $laporan)
    {
        $data = $this->siapkanUntukTampilan($laporan);
        $laporanArr = $data['laporan'];
        $rows = $data['rows'];
        $stats = $data['stats'];
        $dataMentah = $this->dataMentahUntukCsv($laporan);

        $namaFile = 'laporan-kualitas-udara-' . preg_replace('/[^A-Za-z0-9\-]+/', '-', $laporanArr['nama_perusahaan']) . '-' . $laporan->id . '.csv';

        return response()->streamDownload(function () use ($laporanArr, $dataMentah, $rows, $stats) {
            $out = fopen('php://output', 'w');
            $delim = ';';

            // BOM UTF-8 — supaya Excel baca µg/m³, °C, dst dengan benar.
            fwrite($out, "\xEF\xBB\xBF");

            // ================= BAGIAN 1: INFORMASI INPUT =================
            fputcsv($out, ['=== 1. INFORMASI INPUT ==='], $delim);
            fputcsv($out, ['Nama Perusahaan', $laporanArr['nama_perusahaan']], $delim);
            fputcsv($out, ['Lokasi', $laporanArr['lokasi']], $delim);
            fputcsv($out, ['Titik Uji', $laporanArr['titik_uji']], $delim);
            fputcsv($out, ['Titik Koordinat', $laporanArr['titik_koordinat']], $delim);
            fputcsv($out, ['Tanggal Mulai', $laporanArr['tanggal_mulai']], $delim);
            fputcsv($out, ['Jam Mulai', $laporanArr['jam_mulai']], $delim);
            fputcsv($out, ['Tanggal Selesai', $laporanArr['tanggal_selesai']], $delim);
            fputcsv($out, ['Jam Selesai', $laporanArr['jam_selesai']], $delim);
            fputcsv($out, ['PPC 1', $laporanArr['ppc_1']], $delim);
            fputcsv($out, ['PPC 2', $laporanArr['ppc_2'] ?? '-'], $delim);
            fputcsv($out, [], $delim);

            // ================= BAGIAN 2: DATA MENTAH =================
            fputcsv($out, ['=== 2. DATA MENTAH (tb_monitoring_udara01) ==='], $delim);
            fputcsv($out, ['Waktu Tercatat', 'Suhu (°C)', 'Kelembapan (%)', 'PM10 (µg/m³)', 'PM2.5 (µg/m³)', 'Barometer (hPa)', 'TVOC (ppm)'], $delim);
            foreach ($dataMentah as $baris) {
                fputcsv($out, [
                    $baris['waktu_tercatat'],
                    $this->angkaUntukCsv($baris['suhu']),
                    $this->angkaUntukCsv($baris['kelembaban']),
                    $this->angkaUntukCsv($baris['pm10']),
                    $this->angkaUntukCsv($baris['pm25']),
                    $this->angkaUntukCsv($baris['barometer']),
                    $this->angkaUntukCsv($baris['tvoc']),
                ], $delim);
            }
            fputcsv($out, [], $delim);

            // ================= BAGIAN 3: DATA LAPORAN DETAIL (per jam) =================
            fputcsv($out, ['=== 3. DATA LAPORAN DETAIL (rata-rata per jam) ==='], $delim);
            fputcsv($out, ['Jam', 'Suhu (°C)', 'Kelembapan (%)', 'PM10 (µg/m³)', 'PM2.5 (µg/m³)', 'Barometer (hPa)', 'TVOC (ppm)'], $delim);
            foreach ($rows as $baris) {
                fputcsv($out, [
                    $baris['jam'],
                    $this->angkaUntukCsv($baris['suhu']),
                    $this->angkaUntukCsv($baris['kelembaban']),
                    $this->angkaUntukCsv($baris['pm10']),
                    $this->angkaUntukCsv($baris['pm25']),
                    $this->angkaUntukCsv($baris['barometer']),
                    $this->angkaUntukCsv($baris['tvoc']),
                ], $delim);
            }
            fputcsv($out, [], $delim);

            // ================= BAGIAN 4: DATA STATISTIK =================
            fputcsv($out, ['=== 4. DATA STATISTIK ==='], $delim);
            fputcsv($out, ['Parameter', 'Minimum', 'Maximum', 'Rata-rata', 'S-Dev', 'U-Presisi', 'U-95%', '%RSU'], $delim);

            $labelParameter = [
                'suhu' => 'Suhu', 'kelembaban' => 'Kelembapan', 'pm10' => 'PM10',
                'pm25' => 'PM2.5', 'barometer' => 'Barometer', 'tvoc' => 'TVOC',
            ];

            foreach ($labelParameter as $kolom => $label) {
                if (!isset($stats[$kolom])) {
                    continue;
                }

                $s = $stats[$kolom];
                fputcsv($out, [
                    $label,
                    $this->angkaUntukCsv($s['min']),
                    $this->angkaUntukCsv($s['max']),
                    $this->angkaUntukCsv($s['avg']),
                    $this->angkaUntukCsv($s['sdev']),
                    $this->angkaUntukCsv($s['u_presisi'] ?? null),
                    $this->angkaUntukCsv($s['u_95'] ?? null),
                    $this->angkaUntukCsv($s['rsu_persen'] ?? null),
                ], $delim);
            }

            fclose($out);
        }, $namaFile, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // "Data Mentah" (bagian 2 CSV) — semua baris asli tb_monitoring_udara01, tidak dirata-rata. Rentang waktu reuse StatistikService::rentangWaktu() supaya konsisten dengan statistik.
    private function dataMentahUntukCsv(LaporanMonitoring $laporan): array
    {
        [$mulai, $selesai] = $this->statistik->rentangWaktu($laporan);

        if (!$mulai || !$selesai) {
            return [];
        }

        return MonitoringUdara::whereBetween('waktu_tercatat', [$mulai, $selesai])
            ->orderBy('waktu_tercatat')
            ->get()
            ->map(function ($row) {
                return [
                    'waktu_tercatat' => optional($row->waktu_tercatat)->format('Y-m-d H:i:s'),
                    'suhu' => $row->suhu,
                    'kelembaban' => $row->kelembaban,
                    'pm10' => $row->pm10,
                    'pm25' => $row->pm25,
                    'barometer' => $row->barometer,
                    'tvoc' => $row->tvoc,
                ];
            })
            ->all();
    }

    /**
     * Format angka untuk sel CSV — TITIK desimal, 2 desimal, KONSISTEN
     * dengan number_format() yang dipakai template PDF (lihat catatan
     * koreksi di docblock unduhCsv() di atas). null/'-' → string kosong
     * (BUKAN "0.00") supaya sel CSV kosong, gampang dibedakan dari data
     * asli yang kebetulan bernilai 0.
     */
    private function angkaUntukCsv($nilai): string
    {
        if ($nilai === null || $nilai === '-') {
            return '';
        }

        return number_format((float) $nilai, 2, '.', '');
    }
}
