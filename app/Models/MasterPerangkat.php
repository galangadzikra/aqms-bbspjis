<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Daftar alat pemantauan dari tabel master_perangkat. Tabel dibuat
 * manual (bukan migration) — lihat database/sql/master_perangkat.sql.
 * Fallback ke 'BBSPJIS-AQM-01' kalau tabel kosong/belum ada.
 */
class MasterPerangkat extends Model
{
    protected $table = 'master_perangkat';

    protected $fillable = [
        'kode_alat',
        'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    private const KODE_ALAT_FALLBACK = 'BBSPJIS-AQM-01';

    // Cache per-request — dropdown & kolom "ID Perangkat" bisa dibaca berkali-kali tanpa hit DB berkali-kali.
    private static $cacheAktif = null;

    // Semua alat aktif, urut berdasarkan id.
    public static function semuaAktif(): \Illuminate\Support\Collection
    {
        if (self::$cacheAktif === null) {
            try {
                self::$cacheAktif = static::where('aktif', 1)->orderBy('id')->get();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning(
                    'Gagal baca tabel master_perangkat (kemungkinan tabelnya belum dibuat, ' .
                    'lihat database/sql/master_perangkat.sql): ' . $e->getMessage()
                );
                self::$cacheAktif = collect();
            }
        }

        return self::$cacheAktif;
    }

    // Dropdown pemilih alat, format ['id' => ..., 'name' => ...].
    public static function untukDropdown(): array
    {
        $aktif = self::semuaAktif();

        if ($aktif->isEmpty()) {
            return [
                ['id' => self::KODE_ALAT_FALLBACK, 'name' => self::KODE_ALAT_FALLBACK],
            ];
        }

        $devices = [];
        foreach ($aktif as $perangkat) {
            $devices[] = ['id' => $perangkat->kode_alat, 'name' => $perangkat->kode_alat];
        }

        return $devices;
    }

    // Kode alat aktif pertama — dipakai sebagai selectedDevice dashboard dan kolom "ID Perangkat".
    public static function kodeAlatAktifPertama(): string
    {
        $pertama = self::semuaAktif()->first();

        return $pertama ? $pertama->kode_alat : self::KODE_ALAT_FALLBACK;
    }
}
