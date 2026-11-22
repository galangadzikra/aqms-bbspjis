<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanDetail extends Model
{
    protected $table = 'laporan_detail';

    protected $fillable = [
        'id_laporan',
        'jam',
        'pm10',
        'pm25',
        'suhu',
        'kelembaban',
        'barometer',
        'tvoc',
    ];

    public function laporan()
    {
        return $this->belongsTo(LaporanMonitoring::class, 'id_laporan');
    }
}