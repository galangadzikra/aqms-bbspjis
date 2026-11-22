<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TbCustomer extends Model
{
    protected $connection = 'sil2020';
    protected $table = 'tb_customer';
    protected $primaryKey = 'id_customer';
    public $timestamps = false;

    protected $fillable = [
        'nmcustomer',
    ];

    // tb_customer dipakai lintas semua layanan BBSPJIS — filter ke showhide='show', id_layanan=1 (Pemantauan Kualitas Udara), dan buang baris placeholder ("--Pilih--" dsb).
    public function scopeUntukPemantauanUdara($query)
    {
        return $query->where('showhide', 'show')
            ->where('id_layanan', 1)
            ->whereNotNull('nmcustomer')
            ->where('nmcustomer', '!=', '')
            ->where('nmcustomer', 'not like', '--%')
            ->where('nmcustomer', 'not like', '%--')
            ->where('nmcustomer', 'not like', '%pilih%');
    }
}