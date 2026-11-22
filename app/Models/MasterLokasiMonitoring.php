<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterLokasiMonitoring extends Model
{
    protected $table = 'master_lokasi_monitoring';

    protected $fillable = [
        'nama_lokasi',
        'titik_koordinat',
    ];
}