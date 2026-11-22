<?php

namespace App\Services;

use App\Models\LaporanDetail;
use App\Models\LaporanMonitoring;
use App\Models\LaporanStatistik;
use App\Models\MonitoringUdara;
use Carbon\Carbon;

// Hitung & simpan laporan_detail (rata-rata per jam) + laporan_statistik (MIN/MAX/AVG/S-Dev/uncertainty) dari data mentah. Dipanggil sebelum baca relasi detail/statistik di LaporanController@generatePdf().
class StatistikService
{
    // Nama kolom parameter di tb_monitoring_udara01, sekaligus nilai laporan_statistik.parameter — 1 sumber dipakai generateDetailPerJam() & hitungStatistik().
    private const PARAMETER = ['suhu', 'kelembaban', 'pm10', 'pm25', 'barometer', 'tvoc'];

    // Parameter yang dihitung U-Presisi/U-95%/%RSU-nya (rumus resmi lab cuma untuk PM10/PM2.5, bukan 6 parameter).
    private const PARAMETER_UNCERTAINTY = ['pm10', 'pm25'];

    // Satu-satunya method yang dipanggil dari luar (Admin\LaporanController@generatePdf).
    public function generateLaporanFinal(LaporanMonitoring $laporan): void
    {
        $this->generateDetailPerJam($laporan);
        $this->hitungStatistik($laporan);
    }

    // Ambil data mentah, GROUP BY jam, simpan 1 baris/jam ke laporan_detail. Idempotent — baris lama dihapus dulu sebelum insert ulang.
    public function generateDetailPerJam(LaporanMonitoring $laporan): void
    {
        [$mulai, $selesai] = $this->rentangWaktu($laporan);
        if (!$mulai || !$selesai) {
            return;
        }

        $perJam = MonitoringUdara::query()
            ->selectRaw(
                "DATE_FORMAT(waktu_tercatat, '%Y-%m-%d %H:00:00') as jam_grup,
                 AVG(suhu) as suhu, AVG(kelembaban) as kelembaban,
                 AVG(pm10) as pm10, AVG(pm25) as pm25,
                 AVG(barometer) as barometer, AVG(tvoc) as tvoc"
            )
            ->whereBetween('waktu_tercatat', [$mulai, $selesai])
            ->groupBy('jam_grup')
            ->orderBy('jam_grup')
            ->get();

        LaporanDetail::where('id_laporan', $laporan->id)->delete();

        foreach ($perJam as $baris) {
            LaporanDetail::create([
                'id_laporan' => $laporan->id,
                'jam' => Carbon::parse($baris->jam_grup)->format('H:i:s'),
                'pm10' => $baris->pm10,
                'pm25' => $baris->pm25,
                'suhu' => $baris->suhu,
                'kelembaban' => $baris->kelembaban,
                'barometer' => $baris->barometer,
                'tvoc' => $baris->tvoc,
            ]);
        }
    }

    // MIN/MAX/AVG/S-Dev dihitung LANGSUNG dari data mentah (bukan dari rata-rata per jam) supaya presisi. S-Dev pakai AVEDEV/simpangan rata-rata (mean absolute deviation), BUKAN STDDEV_POP — 2 rumus itu beda matematis. Idempotent sama seperti generateDetailPerJam().
    public function hitungStatistik(LaporanMonitoring $laporan): void
    {
        [$mulai, $selesai] = $this->rentangWaktu($laporan);
        if (!$mulai || !$selesai) {
            return;
        }

        LaporanStatistik::where('id_laporan', $laporan->id)->delete();

        foreach (self::PARAMETER as $kolom) {
            $agregat = MonitoringUdara::query()
                ->whereBetween('waktu_tercatat', [$mulai, $selesai])
                ->selectRaw("MIN({$kolom}) as minimum, MAX({$kolom}) as maximum, AVG({$kolom}) as average, COUNT({$kolom}) as jumlah_data")
                ->first();

            if (!$agregat || $agregat->minimum === null) {
                continue; // gak ada data mentah di rentang ini — jangan insert baris kosong
            }

            // AVEDEV: MySQL tidak punya fungsi bawaan, jadi AVG(ABS(kolom - rata-rata)) — MySQL yang hitung, bukan tarik semua baris ke PHP.
            $sDev = MonitoringUdara::query()
                ->whereBetween('waktu_tercatat', [$mulai, $selesai])
                ->whereNotNull($kolom)
                ->selectRaw("AVG(ABS({$kolom} - ?)) as mad", [$agregat->average])
                ->value('mad');

            $uPresisi = null;
            $u95 = null;
            $rsuPersen = null;

            if (in_array($kolom, self::PARAMETER_UNCERTAINTY, true)) {
                [$uPresisi, $u95, $rsuPersen] = $this->hitungKetidakpastian(
                    $sDev,
                    (int) $agregat->jumlah_data,
                    (float) $agregat->average
                );
            }

            LaporanStatistik::create([
                'id_laporan' => $laporan->id,
                'parameter' => $kolom,
                'minimum' => $agregat->minimum,
                'maximum' => $agregat->maximum,
                'average' => $agregat->average,
                's_dev' => $sDev,
                'u_presisi' => $uPresisi,
                'u_95' => $u95,
                'rsu_persen' => $rsuPersen,
            ]);
        }
    }

    /**
     * Dipisah dari hitungStatistik() (yang wajib query MySQL) supaya bisa
     * dites tanpa database. Rumus: u = s/√n, U95 = 2u, %RSU = (U95/x̄)×100.
     *
     * @param float|null $sDev AVEDEV dari data mentah, null kalau tidak ada data.
     * @param int $jumlahData COUNT() baris data mentah di rentang itu.
     * @param float $rata AVG() dari data mentah.
     * @return array{0: float|null, 1: float|null, 2: float|null} [u_presisi, u_95, rsu_persen]
     */
    public function hitungKetidakpastian($sDev, int $jumlahData, float $rata): array
    {
        if ($jumlahData <= 0 || $sDev === null) {
            return [null, null, null];
        }

        $uPresisi = $sDev / sqrt($jumlahData); // u = s / √n
        $u95 = 2 * $uPresisi; // U95 = 2 × u (coverage factor k=2)

        $rsuPersen = null;
        if ($rata !== 0.0) {
            $rsuPersen = ($u95 / $rata) * 100; // %RSU = (U95 / x̄) × 100
        }

        return [$uPresisi, $u95, $rsuPersen];
    }

    /**
     * tanggal_pelaksanaan + jam_mulai/jam_selesai -> [Carbon $mulai, Carbon $selesai].
     * $selesai SELALU +1 hari — sesi selalu lintas hari kalender. Dipakai
     * juga oleh LaporanTampilanService (jamSlots(), export CSV) supaya
     * rentang selalu konsisten di statistik/tabel/CSV.
     *
     * @return array{0: Carbon|null, 1: Carbon|null}
     */
    public function rentangWaktu(LaporanMonitoring $laporan): array
    {
        if (!$laporan->tanggal_pelaksanaan || !$laporan->jam_mulai || !$laporan->jam_selesai) {
            return [null, null];
        }

        try {
            $tanggal = $laporan->tanggal_pelaksanaan->toDateString();
            $mulai = Carbon::parse($tanggal . ' ' . $laporan->jam_mulai);
            $selesai = Carbon::parse($tanggal . ' ' . $laporan->jam_selesai)->addDay();

            return [$mulai, $selesai];
        } catch (\Throwable $e) {
            return [null, null];
        }
    }
}
