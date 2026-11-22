<?php

use App\Models\MasterBakuMutu;
use Illuminate\Database\Seeder;

/**
 * MasterBakuMutuSeeder
 * ---------------------------------------------------------------------
 * Baku mutu terkonfirmasi (Mitchel):
 *   - pm10 nilai > 74  => KRITIS
 *   - pm25 nilai > 54  => KRITIS
 * Cuma 1 ambang masing-masing — TIDAK ada tingkat PERINGATAN terpisah
 * (kolom peringatan & batas bawah sengaja NULL).
 *
 * Parameter lain (suhu, kelembaban, barometer, tvoc) SENGAJA tidak
 * disentuh — belum punya baku mutu (agents.md §5). Jangan tambah row
 * untuk parameter lain tanpa konfirmasi baru.
 *
 * Idempotent (updateOrCreate), aman dijalankan berkali-kali:
 *   php artisan db:seed --class=MasterBakuMutuSeeder
 */
class MasterBakuMutuSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'parameter' => 'pm10',
                'batas_kritis_bawah' => null,
                'batas_peringatan_bawah' => null,
                'batas_peringatan_atas' => null,
                'batas_kritis_atas' => 74,
                'satuan' => 'µg/m³',
            ],
            [
                'parameter' => 'pm25',
                'batas_kritis_bawah' => null,
                'batas_peringatan_bawah' => null,
                'batas_peringatan_atas' => null,
                'batas_kritis_atas' => 54,
                'satuan' => 'µg/m³',
            ],
        ];

        foreach ($data as $baris) {
            MasterBakuMutu::updateOrCreate(
                ['parameter' => $baris['parameter']],
                $baris
            );
        }
    }
}
