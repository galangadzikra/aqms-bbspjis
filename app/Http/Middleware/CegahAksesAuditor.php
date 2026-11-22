<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

// Blokir 403 untuk role Auditor ke route yang beroperasi atas laporan tersimpan (Riwayat, Edit, Hapus, Preview/PDF/CSV by {id}, store) — Auditor tetap pakai report.preview-adhoc/pdf-adhoc (tanpa middleware ini) dan HOME/form Pengaturan Laporan (GET) tetap terbuka.
class CegahAksesAuditor
{
    public function handle($request, Closure $next)
    {
        $user = Auth::user();

        if ($user && $user->isAuditor()) {
            abort(403, 'Halaman ini khusus Administrator. Sebagai Auditor, Anda bisa membuat Preview & mengunduh PDF langsung dari halaman Pengaturan Laporan tanpa menyimpan data.');
        }

        return $next($request);
    }
}
