<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MstPpc extends Model
{
    protected $connection = 'sil2020';
    protected $table = 'mst_ppc';
    protected $primaryKey = 'id_ppc';
    public $timestamps = false;

    protected $fillable = [
        'nama_ppc',
    ];

    // Filter dropdown PPC ke showhide='show' — PPC lama yang di-hide tetap bisa diakses lewat relasi ppc1()/ppc2(), cuma tidak ditawarkan lagi untuk laporan baru.
    public function scopeVisible($query)
    {
        return $query->where('showhide', 'show');
    }
}