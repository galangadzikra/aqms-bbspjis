<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Guest\DashboardController as GuestDashboardController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Pemetaan route mengikuti agents.md §8. Path preview/PDF SENGAJA di bawah
| prefix /pengaturan-laporan (persis seperti tabel §8), BUKAN di bawah
| /riwayat-laporan — meski secara nalar preview juga diakses dari halaman
| Riwayat Laporan (link "lihat" di report-table mengarah ke route yang
| sama ini, cuma prefix URL-nya ikut dokumen).
|
*/

// -- Dashboard Public (tanpa login) -----------------------------------
Route::get('/', [GuestDashboardController::class, 'index'])->name('dashboard.public');
Route::get('/dashboard/poll', [GuestDashboardController::class, 'poll'])->name('guest.dashboard.poll');

// -- Auth bawaan Laravel (Login Administrator) ------------------------
Auth::routes(['register' => false, 'verify' => false, 'reset' => false]);

// -- Area Administrator (middleware `auth`, terhubung ke tb_arsipuser
// via ArsipUserProvider, agents.md §7.3) ------------------------------
Route::middleware('auth')->group(function () {
    Route::get('/admin', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin/poll', [AdminDashboardController::class, 'poll'])->name('admin.dashboard.poll');

    Route::get('/pengaturan-laporan', [LaporanController::class, 'create'])->name('report.pengaturan');

    // Alur Auditor "Preview & Download PDF tanpa simpan" — TIDAK pakai
    // {id} (laporan tidak pernah tersimpan, data dari body request yang
    // sama dengan form Pengaturan Laporan, lihat @previewAdHoc/@pdfAdHoc
    // pendekatan transaksi-lalu-rollback). SENGAJA TANPA middleware
    // cegah.auditor — ini jalur UTAMA Auditor (Admin juga boleh pakai).
    Route::post('/pengaturan-laporan/preview-adhoc', [LaporanController::class, 'previewAdHoc'])->name('report.preview-adhoc');
    Route::post('/pengaturan-laporan/pdf-adhoc', [LaporanController::class, 'pdfAdHoc'])->name('report.pdf-adhoc');

    // Route di bawah beroperasi atas laporan yang SUDAH TERSIMPAN
    // (listing/edit/hapus/lihat-lama) — diblokir 403 untuk Auditor lewat
    // middleware cegah.auditor (App\Http\Middleware\CegahAksesAuditor).
    // report.store ikut masuk grup ini juga (bukan cuma yang tersirat
    // dari nama route-nya).
    Route::middleware('cegah.auditor')->group(function () {
        Route::get('/riwayat-laporan', [LaporanController::class, 'riwayat'])->name('report.riwayat');
        Route::post('/pengaturan-laporan', [LaporanController::class, 'store'])->name('report.store');
        Route::get('/pengaturan-laporan/{id}/preview', [LaporanController::class, 'preview'])->name('report.preview');
        Route::get('/pengaturan-laporan/{id}/pdf', [LaporanController::class, 'generatePdf'])->name('report.pdf');
        // Export CSV per laporan, reuse data yang sama dengan PDF (@exportCsv).
        Route::get('/pengaturan-laporan/{id}/csv', [LaporanController::class, 'exportCsv'])->name('report.csv');
        // Ikon Edit & Hapus di kolom Aksi Riwayat Laporan (report-table.blade.php)
        // — dikelompokkan di prefix /pengaturan-laporan/{id} yang sama
        // dengan preview & pdf, walau link-nya tampil di Riwayat Laporan.
        Route::get('/pengaturan-laporan/{id}/edit', [LaporanController::class, 'edit'])->name('report.edit');
        // Fix bug: tombol "Edit"->"Simpan Data" dulu selalu INSERT baris
        // baru (route ini belum ada, form Edit submit lewat report.store
        // yang sama dengan form baru). Lihat @update & report-form.blade.php ($isEdit).
        Route::put('/pengaturan-laporan/{id}', [LaporanController::class, 'update'])->name('report.update');
        Route::delete('/pengaturan-laporan/{id}', [LaporanController::class, 'destroy'])->name('report.delete');
    });
});
