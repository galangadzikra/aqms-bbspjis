<?php

namespace App;

use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Model login Administrator/Auditor AQMS, mapping ke tabel
 * `tb_arsipuser` (tabel hasil import, bukan tabel `users` bawaan
 * Laravel).
 *
 * Tabel aslinya punya 25+ kolom (id_struktural, dualogin, bidang, dst)
 * milik sistem lain â€” model ini cuma "melihat" kolom yang relevan buat
 * AQMS lewat $fillable, kolom lain tetap ada tapi tidak disentuh.
 *
 * Aturan login (dijaga di ArsipUserProvider):
 * - id_udara harus terisi (bukan NULL) â€” penanda akun boleh akses AQMS
 * - status harus = 1 â€” akun aktif
 * - password di kolom `password` formatnya MD5 (bukan bcrypt Laravel)
 */
class ArsipUser extends Authenticatable
{
    use Notifiable;

    protected $connection = 'sil2020';
    protected $table = 'tb_arsipuser';
    protected $primaryKey = 'id_user';
    public $timestamps = false; // tabel lama, tidak punya created_at/updated_at

    /**
     * Satu-satunya tempat angka previlage didefinisikan â€” jangan tulis
     * 1/2 mentah-mentah di tempat lain, pakai konstanta ini.
     */
    const PREVILAGE_ADMIN = 1;
    const PREVILAGE_AUDITOR = 2;

    protected $fillable = [
        'login',
        'password',
        'nama_user',
        'status',
        'id_udara',
    ];

    protected $hidden = [
        'password',
    ];

    /**
     * Helper baca previlage dari id_udara â€” dipakai middleware &
     * view (sembunyikan menu History untuk Auditor).
     */
    public function isAdmin(): bool
    {
        return (int) $this->id_udara === self::PREVILAGE_ADMIN;
    }

    public function isAuditor(): bool
    {
        return (int) $this->id_udara === self::PREVILAGE_AUDITOR;
    }

    /**
     * FIX (login gagal â€” "Unknown column 'remember_token'"): tabel
     * tb_arsipuser (server sil2020, tabel ASLI milik sistem kantor lain)
     * TIDAK punya kolom remember_token, beda dengan tabel `users` bawaan
     * Laravel yang defaultnya punya kolom itu.
     *
     * Trait Authenticatable (parent class ini) defaultnya assume nama
     * kolom remember token itu 'remember_token'. Setiap kali SessionGuard
     * login dengan $remember = true (checkbox "Ingat Saya" dicentang),
     * Laravel otomatis coba UPDATE kolom itu -> gagal dengan
     * QueryException "Unknown column 'remember_token' in 'field list'"
     * karena kolomnya memang tidak ada di tabel ini.
     *
     * Override ini bikin getRememberTokenName()/getRememberToken()/
     * setRememberToken() semuanya no-op (lihat implementasi trait
     * Authenticatable: semua method itu dibungkus
     * `if (! empty($this->getRememberTokenName()))`, jadi return string
     * kosong di sini otomatis mematikan seluruh mekanismenya, tanpa perlu
     * ubah kode di SessionGuard/ArsipUserProvider).
     *
     * Konsekuensi: checkbox "Ingat Saya" di form login TIDAK benar-benar
     * mengingat sesi lintas browser-restart (sesi tetap jalan normal
     * lewat cookie session biasa selama browser tidak ditutup) â€” itu
     * trade-off yang disengaja, karena tb_arsipuser adalah tabel
     * legacy milik sistem lain dan kita tidak menambah kolom baru ke
     * tabel itu.
     */
    public function getRememberTokenName()
    {
        return '';
    }
}