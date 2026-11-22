<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanStatistik extends Model
{
    protected $table = 'laporan_statistik';

    protected $fillable = [
        'id_laporan',
        'parameter',
        'minimum',
        'maximum',
        'average',
        's_dev',
        'u_presisi',
        'u_95',
        'rsu_persen',
    ];

    public function laporan()
    {
        return $this->belongsTo(LaporanMonitoring::class, 'id_laporan');
    }
}