<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Ambang batas KRITIS per parameter (master_baku_mutu) — cuma pm10 (>74) & pm25 (>54) yang punya baris, parameter lain sengaja tidak punya baku mutu.
class MasterBakuMutu extends Model
{
    protected $table = 'master_baku_mutu';

    protected $fillable = [
        'parameter',
        'batas_kritis_bawah',
        'batas_peringatan_bawah',
        'batas_peringatan_atas',
        'batas_kritis_atas',
        'satuan',
    ];

    protected $casts = [
        'batas_kritis_bawah' => 'float',
        'batas_peringatan_bawah' => 'float',
        'batas_peringatan_atas' => 'float',
        'batas_kritis_atas' => 'float',
    ];

    // Cache per-request — 6 parameter x 1 load dashboard tidak query DB 6x.
    private static $cacheParameter = null;

    public static function untukParameter(string $kodeParameter): ?self
    {
        if (self::$cacheParameter === null) {
            self::$cacheParameter = static::all()->keyBy('parameter')->all();
        }

        return self::$cacheParameter[$kodeParameter] ?? null;
    }

    // Null di kolom ambang = belum berlaku (bukan 0). Cek KRITIS dulu, baru PERINGATAN, sisanya NORMAL.
    public function statusUntukNilai(?float $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        if ($this->batas_kritis_bawah !== null && $nilai < $this->batas_kritis_bawah) {
            return 'KRITIS';
        }

        if ($this->batas_kritis_atas !== null && $nilai > $this->batas_kritis_atas) {
            return 'KRITIS';
        }

        if ($this->batas_peringatan_bawah !== null && $nilai < $this->batas_peringatan_bawah) {
            return 'PERINGATAN';
        }

        if ($this->batas_peringatan_atas !== null && $nilai > $this->batas_peringatan_atas) {
            return 'PERINGATAN';
        }

        return 'NORMAL';
    }
}
