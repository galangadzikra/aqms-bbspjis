<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanMonitoring extends Model
{
    protected $table = 'laporan_monitoring';

    protected $fillable = [
        'id_customer',
        'id_lokasi',
        'titik_uji',
        'id_ppc_1',
        'id_ppc_2',
        'tanggal_pelaksanaan',
        'jam_mulai',
        'jam_selesai',
        'tanggal_dibuat',
        'file_pdf_path',
    ];

    protected $casts = [
        'tanggal_pelaksanaan' => 'date',
        'tanggal_dibuat' => 'date',
    ];

    public function customer()
    {
        return $this->belongsTo(TbCustomer::class, 'id_customer', 'id_customer');
    }

    public function lokasi()
    {
        return $this->belongsTo(MasterLokasiMonitoring::class, 'id_lokasi', 'id');
    }

    public function ppc1()
    {
        return $this->belongsTo(MstPpc::class, 'id_ppc_1', 'id_ppc');
    }

    public function ppc2()
    {
        return $this->belongsTo(MstPpc::class, 'id_ppc_2', 'id_ppc');
    }

    public function statistik()
    {
        return $this->hasMany(LaporanStatistik::class, 'id_laporan');
    }

    // orderBy('id') — dipakai LaporanTampilanService bedakan jam duplikat di sesi 24 jam.
    public function detail()
    {
        return $this->hasMany(LaporanDetail::class, 'id_laporan')->orderBy('id');
    }

    // Cari laporan yang jam_mulai-jam_selesai-nya mencakup waktu sekarang (termasuk lintas tengah malam), dibatasi tanggal_pelaksanaan hari ini/kemarin.
    public static function sesiAktifSaatIni()
    {
        $now = now();

        $kandidat = static::with(['lokasi', 'customer', 'ppc1', 'ppc2'])
            ->whereIn('tanggal_pelaksanaan', [today(), today()->subDay()])
            ->get();

        foreach ($kandidat as $laporan) {
            if (!$laporan->tanggal_pelaksanaan || !$laporan->jam_mulai || !$laporan->jam_selesai) {
                continue;
            }

            try {
                $mulai = $laporan->tanggal_pelaksanaan->copy()->setTimeFromTimeString($laporan->jam_mulai);
                $selesai = $laporan->tanggal_pelaksanaan->copy()->setTimeFromTimeString($laporan->jam_selesai);

                if ($selesai->lt($mulai)) {
                    $selesai->addDay();
                }

                if ($now->between($mulai, $selesai)) {
                    return $laporan;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return null;
    }

    /**
     * $jumlahDataTampil diterima dari MonitoringService supaya sama dengan angka di summary-bar (1 sumber angka).
     *
     * @param string $jumlahDataTampil Sudah diformat siap-tampil (mis. "1.234" atau "-").
     */
    public static function infoPemantauanSaatIni(string $jumlahDataTampil): array
    {
        $sesi = static::sesiAktifSaatIni();

        if (!$sesi) {
            return [
                ['label' => 'Lokasi Monitoring', 'value' => '-'],
                ['label' => 'Jumlah Data Masuk', 'value' => $jumlahDataTampil],
                ['label' => 'PPC 1', 'value' => '-'],
                ['label' => 'PPC 2', 'value' => '-'],
            ];
        }

        // Lokasi Monitoring pakai nama perusahaan (nmcustomer), bukan nama lokasi.
        $lokasi = optional($sesi->customer)->nmcustomer ?? '-';

        return [
            ['label' => 'Lokasi Monitoring', 'value' => $lokasi],
            ['label' => 'Jumlah Data Masuk', 'value' => $jumlahDataTampil],
            ['label' => 'PPC 1', 'value' => optional($sesi->ppc1)->nama_ppc ?? '-'],
            ['label' => 'PPC 2', 'value' => optional($sesi->ppc2)->nama_ppc ?? '-'],
        ];
    }
}