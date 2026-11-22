<?php

use App\ArsipUser;
use Illuminate\Database\Seeder;

/**
 * AdminUserSeeder
 * ---------------------------------------------------------------------
 * Seed ke App\ArsipUser/tabel `tb_arsipuser` — SATU-SATUNYA tabel login
 * yang aktif (ArsipUserProvider.php, password MD5, wajib id_udara &
 * status=1). BUKAN model App\User/tabel `users` bawaan Laravel — sudah
 * tidak dipakai untuk login sama sekali.
 *
 * firstOrCreate (key: `login`) — aman dijalankan berkali-kali
 * (php artisan db:seed) tanpa duplikat/error.
 *
 * Kredensial dummy testing:
 * - Admin   : login "admin"   / password "admin123"   (previlage Admin)
 * - Auditor : login "auditor" / password "auditor123" (previlage Auditor)
 * GANTI password ini sebelum dipakai produksi sungguhan.
 */
class AdminUserSeeder extends Seeder
{
    public function run()
    {
        ArsipUser::firstOrCreate(
            ['login' => 'admin'],
            [
                'nama_user' => 'Administrator',
                'password' => md5('admin123'),
                'status' => 1,
                'id_udara' => ArsipUser::PREVILAGE_ADMIN,
            ]
        );

        // Akun Auditor contoh — testing previlage terbatas tanpa perlu
        // INSERT manual tiap kali database di-refresh/migrate ulang.
        ArsipUser::firstOrCreate(
            ['login' => 'auditor'],
            [
                'nama_user' => 'Auditor',
                'password' => md5('auditor123'),
                'status' => 1,
                'id_udara' => ArsipUser::PREVILAGE_AUDITOR,
            ]
        );
    }
}
