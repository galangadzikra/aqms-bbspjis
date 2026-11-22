<?php

namespace App\Providers;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable as UserContract;

/**
 * ArsipUserProvider
 * ---------------------------------------------------------------------
 * Extend provider Eloquent bawaan Laravel, dengan 2 penyesuaian buat
 * tabel tb_arsipuser:
 *
 * 1. retrieveByCredentials()
 *    Query akun cuma dicari di antara baris yang id_udara-nya TERISI
 *    dan status-nya aktif (=1). Kalau akun tidak penuhi syarat ini,
 *    dianggap "tidak ditemukan" sama sekali — bukan "ditemukan tapi
 *    password salah". Ini mencegah orang brute-force akun sistem lain
 *    yang kebetulan ada di tabel yang sama.
 *
 * 2. validateCredentials()
 *    Password di tb_arsipuser disimpan pakai MD5 (bukan bcrypt seperti
 *    default Laravel), jadi verifikasinya pakai md5() biasa, bukan
 *    Hash::check().
 */
class ArsipUserProvider extends EloquentUserProvider
{
    public function retrieveByCredentials(array $credentials)
    {
        if (empty($credentials) || (count($credentials) === 1 && array_key_exists('password', $credentials))) {
            return null;
        }

        $query = $this->createModel()->newQuery()
            ->whereNotNull('id_udara')
            ->where('status', 1);

        foreach ($credentials as $key => $value) {
            if ($key === 'password') {
                continue;
            }
            $query->where($key, $value);
        }

        return $query->first();
    }

    public function validateCredentials(UserContract $user, array $credentials)
    {
        $plain = $credentials['password'];

        return md5($plain) === $user->getAuthPassword();
    }
}
