<?php

namespace App\Services;

use App\Models\LaporanMonitoring;
use App\Models\MasterBakuMutu;
use App\Models\MasterPerangkat;
use App\Models\MonitoringUdara;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

// Bangun payload dashboard (6 parameter card + info perangkat) dari data tb_monitoring_udara01 (koneksi raw_monitoring) — 1 sumber dipakai Guest & Admin DashboardController.
class MonitoringService
{
    // Ambang jeda alat dianggap "mati" (status live/offline, Terakhir Diperbarui, Jumlah Data Masuk, value/min/rata-rata/maks, grafik). Beda dari DURASI_MONITORING_THRESHOLD_SECONDS di bawah — jangan disatukan.
    private const DEVICE_ALIVE_THRESHOLD_SECONDS = 900;

    // Ambang jeda KHUSUS "Jam Pertama Data Masuk"/"Durasi Monitoring" (buildInfoPerangkat()) — lebih longgar dari status alive supaya jeda jaringan singkat tidak dianggap siklus monitoring baru.
    private const DURASI_MONITORING_THRESHOLD_SECONDS = 10800;

    // 6 parameter (ikon, label, unit, presisi) — urutan tetap: Suhu, Kelembapan, PM10, PM2.5, Barometer, TVOC (design.md §5.2).
    private const DEFINISI_PARAMETER = [
        'suhu' => ['icon' => 'thermometer', 'label' => 'Suhu Udara', 'unit' => '°C', 'presisi' => 2],
        'kelembaban' => ['icon' => 'droplet', 'label' => 'Kelembapan', 'unit' => '%', 'presisi' => 0],
        'pm10' => ['icon' => 'wind', 'label' => 'PM10', 'unit' => 'µg/m³', 'presisi' => 2],
        'pm25' => ['icon' => 'wind', 'label' => 'PM2.5', 'unit' => 'µg/m³', 'presisi' => 2],
        'barometer' => ['icon' => 'gauge', 'label' => 'Barometer', 'unit' => 'hPa', 'presisi' => 2],
        'tvoc' => ['icon' => 'flask-conical', 'label' => 'TVOC', 'unit' => 'ppm', 'presisi' => 2],
    ];

    private const PRESISI_RATA_RATA_KELEMBABAN = 1;

    // Query ke tb_monitoring_udara01 dibungkus try/catch — kalau gagal connect (timeout 3 detik, config/database.php), $baris dibiarkan kosong supaya card otomatis render '-' (jalur yang sama dengan "alat mati"). Error tetap dicatat ke storage/logs/laravel.log.
    /**
     * Hasil di-cache 30 detik supaya query berat ke raw DB kantor tidak
     * dijalankan ulang tiap page load/poll. Dibuang seketika
     * (Cache::forget()) tiap laporan disimpan/diubah/dihapus — lihat
     * Admin\LaporanController::bustCacheDashboard() — jadi TTL ini cuma
     * jaring pengaman kalau tidak ada perubahan lewat form.
     */
    public function ringkasanDashboard(): array
    {
        return Cache::remember('dashboard:ringkasan', 30, function () {
            return $this->buildRingkasanDashboard();
        });
    }

    private function buildRingkasanDashboard(): array
    {
        $sekarang = Carbon::now();
        $awalSiklusDurasiMonitoring = null; // default null — kalau query gagal (raw_monitoring unreachable), buildInfoPerangkat() tetap dapat argumen valid

        try {
            // 2 langkah: (1) tarik cuma id+waktu_tercatat buat cari kapan siklus nyala mulai (ringan, index-only scan), (2) baru tarik data lengkap dari titik itu saja — bukan 48 jam penuh.
            $waktuSaja = MonitoringUdara::waktuSajaTerkini($sekarang)
                ->orderBy('waktu_tercatat', 'asc')
                ->get();

            $awalSiklusIni = $this->cariAwalNyalaSaatIni($waktuSaja, self::DEVICE_ALIVE_THRESHOLD_SECONDS);

            // Pencarian kedua di Collection yang sama (tanpa query DB lagi), threshold 3 jam — khusus "Jam Pertama Data Masuk"/"Durasi Monitoring" (buildInfoPerangkat()).
            $awalSiklusDurasiMonitoring = $this->cariAwalNyalaSaatIni($waktuSaja, self::DURASI_MONITORING_THRESHOLD_SECONDS);

            $riwayat = $awalSiklusIni
                ? MonitoringUdara::where('waktu_tercatat', '>=', $awalSiklusIni->waktu_tercatat)
                    ->orderBy('waktu_tercatat', 'asc')
                    ->get()
                : collect();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal konek ke database raw_monitoring (tb_monitoring_udara01): ' . $e->getMessage());
            $riwayat = collect();
        }

        $terakhir = $riwayat->last();
        $deviceAlive = $terakhir
            && $terakhir->waktu_tercatat->diffInSeconds($sekarang) <= self::DEVICE_ALIVE_THRESHOLD_SECONDS;

        $baris = $riwayat; // sudah persis siklus nyala yang sedang berjalan (dipersempit di query di atas)

        $totalDataTampil = ($deviceAlive && $baris->count() > 0)
            ? number_format($baris->count(), 0, ',', '.')
            : '-';

        $parameters = $this->buildParameters($baris, $deviceAlive);
        $infoPerangkat = $this->buildInfoPerangkat($terakhir, $deviceAlive, $sekarang, $awalSiklusDurasiMonitoring);

        return [
            'devices' => MasterPerangkat::untukDropdown(),
            'selectedDevice' => MasterPerangkat::kodeAlatAktifPertama(),
            'totalData' => $totalDataTampil,
            'lastUpdate' => ($deviceAlive && $terakhir) ? $this->formatDurasiLalu($terakhir->waktu_tercatat, $sekarang) : '-',
            'parameters' => $parameters,
            'infoPerangkat' => $infoPerangkat,
            // $totalDataTampil diteruskan supaya "Jumlah Data Masuk" di Informasi Pemantauan selalu sama dengan yang di atas (1 sumber angka).
            'infoPemantauan' => LaporanMonitoring::infoPemantauanSaatIni($totalDataTampil),
        ];
    }

    private function buildParameters($baris, bool $deviceAlive): array
    {
        $historyTerkini = $this->buildHistoryTerkini($baris, $deviceAlive);
        $parameters = [];

        foreach (self::DEFINISI_PARAMETER as $kolom => $meta) {
            $nilai = $baris->pluck($kolom)->filter(function ($v) {
                return $v !== null;
            });

            $terkini = $baris->last();
            $presisi = $meta['presisi'];
            $bakuMutu = MasterBakuMutu::untukParameter($kolom);
            $presisiRataRata = $kolom === 'kelembaban' ? self::PRESISI_RATA_RATA_KELEMBABAN : $presisi;

            // Status dihitung dari pembacaan TERKINI, hanya untuk parameter yang punya baris di master_baku_mutu (pm10/pm25) — null kalau alat mati/tidak ada baku mutu.
            $nilaiTerkini = ($deviceAlive && $terkini) ? (float) $terkini->{$kolom} : null;
            $status = $bakuMutu ? $bakuMutu->statusUntukNilai($nilaiTerkini) : null;
            // Komponen Blade pakai konvensi status huruf kecil ('normal'/'peringatan'/'kritis'), statusUntukNilai() balikin huruf besar.
            if ($status !== null) {
                $status = strtolower($status);
            }

            $parameters[] = [
                'icon' => $meta['icon'],
                'label' => $meta['label'],
                'unit' => $meta['unit'],
                'value' => (!$deviceAlive || !$terkini) ? '-' : $this->format($terkini->{$kolom}, $presisi),
                'min' => (!$deviceAlive || $nilai->isEmpty()) ? '-' : $this->format($nilai->min(), $presisi),
                'avg' => (!$deviceAlive || $nilai->isEmpty()) ? '-' : $this->format($nilai->avg(), $presisiRataRata),
                'max' => (!$deviceAlive || $nilai->isEmpty()) ? '-' : $this->format($nilai->max(), $presisi),
                'status' => $status,
                // Ambang batas dari master_baku_mutu — dipakai parameter-chart-card.blade.php buat garis baku mutu di grafik. Null kalau parameter tidak punya baku mutu.
                'batasKritisAtas' => $bakuMutu ? $bakuMutu->batas_kritis_atas : null,
                'batasKritisBawah' => $bakuMutu ? $bakuMutu->batas_kritis_bawah : null,
                // Grafik riwayat kosong total saat alat mati (bukan menampilkan pembacaan lama) — buildHistoryTerkini() sudah balikin array kosong kalau !$deviceAlive.
                'history' => $historyTerkini[$kolom] ?? [],
                // Dikirim ke parameter-chart-card.blade.php supaya tahu harus render area grafik polos (bukan fallback garis datar) saat alat mati.
                'deviceAlive' => $deviceAlive,
            ];
        }

        return $parameters;
    }

    // 20 pembacaan mentah terakhir dari tb_monitoring_udara01 (bukan rata-rata per jam) — supaya lonjakan sesaat tetap kelihatan di grafik. Kosong total kalau alat mati.
    //
    // @return array<string, array<int, array{jam: string, v: float|null}>>
    private function buildHistoryTerkini($baris, bool $deviceAlive): array
    {
        if (!$deviceAlive) {
            $kosong = [];
            foreach (self::DEFINISI_PARAMETER as $kolom => $meta) {
                $kosong[$kolom] = [];
            }

            return $kosong;
        }

        $terakhir20 = $baris->slice(-20)->values();

        $hasil = [];

        foreach (self::DEFINISI_PARAMETER as $kolom => $meta) {
            $hasil[$kolom] = $terakhir20->map(function ($row) use ($kolom) {
                return [
                    'jam' => optional($row->waktu_tercatat)->format('H:i'),
                    'v' => $row->{$kolom},
                ];
            })->values()->all();
        }

        return $hasil;
    }

    // Beda dari Carbon::diffForHumans() bawaan (yang bulatkan ke 1 satuan terbesar saja) — di sini gabung menit+detik supaya lebih presisi, baru dibulatkan ke jam+menit setelah lewat 1 jam.
    private function formatDurasiLalu(Carbon $waktu, Carbon $sekarang): string
    {
        $detik = $waktu->diffInSeconds($sekarang);

        if ($detik < 1) {
            return 'Baru saja';
        }

        if ($detik < 60) {
            return $detik . ' detik yang lalu';
        }

        $menit = intdiv($detik, 60);
        $sisaDetik = $detik % 60;

        if ($menit < 60) {
            return $sisaDetik > 0
                ? $menit . ' menit ' . $sisaDetik . ' detik yang lalu'
                : $menit . ' menit yang lalu';
        }

        $jam = intdiv($menit, 60);
        $sisaMenit = $menit % 60;

        return $sisaMenit > 0
            ? $jam . ' jam ' . $sisaMenit . ' menit yang lalu'
            : $jam . ' jam yang lalu';
    }

    // $awalSiklusDurasiMonitoring diterima sebagai parameter (dihitung sekali di buildRingkasanDashboard() pakai threshold 3 jam) — method ini tidak hitung ulang.
    private function buildInfoPerangkat($terakhir, bool $deviceAlive, Carbon $sekarang, $awalSiklusDurasiMonitoring): array
    {
        // "Jam Pertama Data Masuk"/"Durasi Monitoring" valid selama data terakhir belum lewat 3 jam (threshold panjang) — tidak peduli status $deviceAlive (threshold pendek).
        $monitoringMasihValid = $terakhir
            && $terakhir->waktu_tercatat->diffInSeconds($sekarang) <= self::DURASI_MONITORING_THRESHOLD_SECONDS;

        $jamPertama = ($monitoringMasihValid && $awalSiklusDurasiMonitoring) ? $awalSiklusDurasiMonitoring->waktu_tercatat->format('H:i:s') . ' WIB' : '-';
        $durasi = ($monitoringMasihValid && $awalSiklusDurasiMonitoring)
            ? $awalSiklusDurasiMonitoring->waktu_tercatat->diff($sekarang)->format('%hj %im %sd')
            : '-';

        return [
            ['label' => 'Jam Pertama Data Masuk', 'value' => $jamPertama],
            ['label' => 'Durasi Monitoring', 'value' => $durasi],
            [
                'label' => 'Last Update',
                'value' => $terakhir ? $terakhir->waktu_tercatat->format('H:i:s') . ' WIB' : '-',
                'live' => $deviceAlive,
                'offline' => !$deviceAlive,
            ],
            ['label' => 'ID Perangkat', 'value' => MasterPerangkat::kodeAlatAktifPertama()],
        ];
    }

    // Jalan mundur dari baris terbaru, cari jeda > $thresholdDetik — baris setelah jeda itu = awal siklus nyala yang sedang berjalan. $thresholdDetik jadi parameter supaya bisa dipanggil 2x dengan angka beda (15 menit untuk status alat, 3 jam untuk Durasi Monitoring) tanpa query DB lagi.
    private function cariAwalNyalaSaatIni($baris, int $thresholdDetik)
    {
        if ($baris->isEmpty()) {
            return null;
        }

        $arr = $baris->values();
        $awalIndex = 0;

        for ($i = $arr->count() - 1; $i > 0; $i--) {
            $jeda = $arr[$i - 1]->waktu_tercatat->diffInSeconds($arr[$i]->waktu_tercatat);

            if ($jeda > $thresholdDetik) {
                $awalIndex = $i;
                break;
            }
        }

        return $arr[$awalIndex];
    }

    private function format($angka, int $presisi): string
    {
        return number_format((float) $angka, $presisi, ',', '.');
    }
}
