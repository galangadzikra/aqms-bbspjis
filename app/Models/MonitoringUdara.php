<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Read-only, data sensor mentah (tb_monitoring_udara01, koneksi raw_monitoring) — jangan diubah strukturnya, tidak ada $fillable/insert/update/delete.
class MonitoringUdara extends Model
{
    protected $connection = 'raw_monitoring';
    protected $table = 'tb_monitoring_udara01';
    protected $primaryKey = 'id_monitoring_udara';
    public $timestamps = false;

    protected $casts = [
        'suhu' => 'float',
        'kelembaban' => 'float',
        'pm10' => 'float',
        'pm25' => 'float',
        'barometer' => 'float',
        'tvoc' => 'float',
        'waktu_tercatat' => 'datetime',
    ];

    // Select 2 kolom saja (id + waktu_tercatat) — cukup buat deteksi jeda di MonitoringService::cariAwalNyalaSaatIni(), tanpa tarik 8 kolom penuh.
    public function scopeWaktuSajaTerkini($query, \Carbon\Carbon $sekarang, int $jamLookback = 48)
    {
        return $query
            ->select('id_monitoring_udara', 'waktu_tercatat')
            ->where('waktu_tercatat', '>=', $sekarang->copy()->subHours($jamLookback));
    }
}
