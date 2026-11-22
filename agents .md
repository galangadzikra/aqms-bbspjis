agents.md — Panduan Kerja AI Coding Assistant

Status: mencerminkan kondisi kode saat ini. Dokumen ini ditulis ulang bersih — isinya deskripsi keadaan sekarang, bukan riwayat perubahan. Baca penuh sebelum menulis/mengubah kode. Dokumen terkait: `design.md` (token visual, komponen).

---

## 1. Deskripsi Proyek

Sistem Pemantauan Kualitas Udara BBSPJIS (AQMS) — aplikasi web internal Tim Udara BBSPJIS (Kementerian Perindustrian RI) untuk memantau kualitas udara near real-time dan menyusun laporan resmi PDF.

Tiga jenis pengguna:
- **Dashboard Public** — akses tanpa login, read-only.
- **Administrator** (previlage Admin) — kelola master data, riwayat laporan, generate PDF permanen.
- **Auditor** (previlage terbatas) — akses Dashboard + Pengaturan Laporan, tapi HANYA bisa preview & download PDF ad-hoc (tidak tersimpan ke database), tidak bisa akses Riwayat Laporan sama sekali.

Parameter dipantau: Suhu, Kelembapan, PM10, PM2.5, Barometer, TVOC.

Modul laporan mencakup statistik (Minimum/Maximum/Average/Standar Deviasi populasi) plus metrik uncertainty (U-Presisi, U-95%, %RSU) yang rumusnya belum final — render `-` sampai dikonfirmasi, jangan mengarang.

---

## 2. Stack Teknis & Batasan

| Komponen | Versi/Pilihan |
|---|---|
| PHP | 7.2.x (lokal: 7.2.34, terpisah dari XAMPP di `C:\php7.2` — pakai `serve.ps1` atau `set PATH=C:\php7.2;%PATH%` tiap sesi terminal baru) |
| Laravel | 6.x LTS |
| Database | MySQL — `db_aqms` (data aplikasi) + `raw_monitoring` (data sensor mentah, koneksi terpisah) |
| Frontend | Blade + Vanilla JavaScript (tidak ada Vue/React, tidak ada Node build) |
| PDF Generator | DomPDF (`barryvdh/laravel-dompdf`, sudah aktif dipakai) — keterbatasan CSS DomPDF (tidak dukung clip-path/skew/flexbox kompleks), lihat `design.md` §10 |
| Update dashboard | Polling AJAX 10 detik untuk periode awal (60 detik pertama sejak halaman dibuka), lalu settle ke interval 1 menit konstan. DITAMBAH reload penuh halaman (`window.location.reload()`) tiap 10 menit, khusus halaman yang punya `[data-polling-endpoint]` (Dashboard Public/Admin) — lihat `public/assets/js/dashboard-polling.js` |

Aturan keras:
- Jangan pasang package yang butuh PHP ≥ 7.3, atau tulis syntax PHP 7.3+ (termasuk typed property, arrow function).
- Jangan ubah struktur/nama kolom tabel `tb_monitoring_udara01` (raw_monitoring).
- Jangan pasang WebSocket/Pusher/broadcasting driver.
- Jangan mengarang rumus U-Presisi/U-95%/%RSU — render `-` sampai dikonfirmasi.
- Satuan Barometer = hPa, TVOC = ppm (final, di dashboard maupun PDF).
- JANGAN MENEBAK skema tabel/kolom yang belum eksplisit — tanya dulu.

---

## 3. Setup & Menjalankan Project

```bash
# Setiap sesi terminal baru (CMD di luar VS Code):
set PATH=C:\php7.2;%PATH%
php -v          # harus 7.2.34
composer -V     # harus menunjukkan C:\php7.2\php.exe
```

VS Code sudah dikonfigurasi otomatis lewat `.vscode/settings.json`. `serve.ps1` di root project adalah wrapper `php artisan serve` yang otomatis set PATH ke PHP 7.2 dulu.

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed --class=AdminUserSeeder
php artisan serve
```

`.env` — wajib diisi manual: `DB_DATABASE`/`DB_USERNAME`/`DB_PASSWORD` (koneksi `db_aqms`), kredensial koneksi kedua untuk `raw_monitoring`, `APP_TIMEZONE=Asia/Jakarta` (wajib, kalau tidak Laravel default UTC).

Asset frontend: tidak pakai Laravel Mix/Node build. CSS & JS ditulis langsung di `public/assets/css/` dan `public/assets/js/`. Folder `resources/js/`/`resources/sass/` bawaan Laravel tidak dipakai.

---

## 4. Autentikasi & Previlage

Login TIDAK pakai tabel `users` bawaan Laravel — model aktifnya `App\ArsipUser` (tabel `tb_arsipuser`, koneksi `db_aqms`), didaftarkan sebagai provider auth di `config/auth.php`. `App\User` (tabel `users`) masih ada di codebase tapi TIDAK dipakai untuk login sungguhan — hanya `RegisterController`/`VerificationController` (Auth scaffolding bawaan Laravel, route-nya dimatikan lewat `Auth::routes(['register' => false, 'verify' => false])`) yang masih mereferensikannya.

`tb_arsipuser` adalah salinan lokal hasil import (bukan tabel live sistem lain) — kolom `id_udara` dan `remember_token` sudah ditambahkan lewat ALTER TABLE, aman diubah lagi kalau perlu.

Previlage ditentukan dari kolom `id_udara`, lewat konstanta di `App\ArsipUser`:
- `ArsipUser::PREVILAGE_ADMIN` (1) — akses penuh: Dashboard, Riwayat Laporan, Pengaturan Laporan (simpan permanen + generate PDF).
- `ArsipUser::PREVILAGE_AUDITOR` (2) — akses Dashboard + Pengaturan Laporan, TAPI submit form-nya lewat alur ad-hoc (route `report.preview-adhoc`/`report.pdf-adhoc`, lihat §8) yang TIDAK menyimpan apa pun ke `laporan_monitoring`/`laporan_detail`/`laporan_statistik`. Tidak bisa akses Riwayat Laporan sama sekali (diblokir middleware `cegah.auditor`, link menu-nya juga disembunyikan).

Akun hanya bisa login kalau `status = 1` DAN `id_udara IS NOT NULL` (lihat `ArsipUserProvider`). Password di-hash pakai `md5()` (bukan bcrypt — mengikuti format tabel lama), bukan bug, jangan diganti ke `Hash::make()`.

---

## 5. Struktur Database (ringkasan)

| Tabel | Koneksi | Fungsi |
|---|---|---|
| `tb_monitoring_udara01` | `raw_monitoring` | Data mentah sensor — jangan diubah strukturnya. Model: `App\Models\MonitoringUdara` (read-only) |
| `tb_arsipuser` | `db_aqms` | Akun login + previlage (`id_udara`), lihat §4 |
| `tb_customer` | `db_aqms` | Data perusahaan klien — tabel campuran lintas layanan BBSPJIS |
| `mst_ppc` | `db_aqms` | Data petugas pengambil contoh (PPC) |
| `master_lokasi_monitoring` | `db_aqms` | Lokasi monitoring |
| `master_baku_mutu` | `db_aqms` | Ambang batas KRITIS per parameter. Model: `App\Models\MasterBakuMutu`. Sejauh ini HANYA pm10 (>74) & pm25 (>54) yang punya baris — parameter lain tidak punya baku mutu, status-nya selalu `-` |
| `laporan_monitoring` | `db_aqms` | Metadata laporan (customer, lokasi, PPC 1 & 2, tanggal, jam) |
| `laporan_detail` | `db_aqms` | Data per jam per laporan, dihitung oleh `StatistikService` |
| `laporan_statistik` | `db_aqms` | MIN/MAX/AVG/S-Dev (populasi) + kolom uncertainty (masih NULL) per parameter per laporan |
| `master_perangkat` | `db_aqms` | Daftar alat pemantauan. Model: `App\Models\MasterPerangkat`. Dropdown pemilih alat (Dashboard) & kolom "ID Perangkat" ambil dari sini — sejauh ini baru 1 baris aktif |

---

## 6. Struktur Folder

```
project-root/
├── app/
│   ├── ArsipUser.php                  → model auth aktif (lihat §4), TETAP di app/ langsung
│   ├── User.php                       → model lama, tidak dipakai login (lihat §4)
│   ├── Helpers/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/                 → DashboardController, LaporanController
│   │   │   ├── Auth/                  → LoginController (+ Register/Verification, mati)
│   │   │   └── Guest/                 → DashboardController (dashboard publik)
│   │   ├── Middleware/
│   │   │   └── CegahAksesAuditor.php  → alias 'cegah.auditor', blokir previlage Auditor
│   │   │                                 dari route berbasis laporan tersimpan
│   │   └── Kernel.php
│   ├── Models/                        → LaporanMonitoring, LaporanDetail, LaporanStatistik,
│   │                                     TbCustomer, MstPpc, MasterLokasiMonitoring,
│   │                                     MasterBakuMutu, MonitoringUdara (read-only)
│   └── Services/                      → MonitoringService (dashboard Public & Admin, 1 sumber),
│                                         StatistikService (hitung detail per jam & statistik),
│                                         LaporanTampilanService (susun data untuk preview/PDF/CSV)
├── database/
│   ├── migrations/  seeds/            → AdminUserSeeder (seed akun admin + auditor ke tb_arsipuser)
│   └── sql/                           → proposal SQL mentah untuk tabel yang dibuat manual/phpMyAdmin
├── public/assets/
│   ├── css/                           → variables.css, app.css (web), pdf.css (khusus DomPDF)
│   ├── js/                            → dashboard-polling.js, parameter-chart-live.js,
│   │                                     parameter-view-toggle.js, report-form-preview.js,
│   │                                     confirm-download.js, filter-panel.js,
│   │                                     searchable-select.js, toast.js
│   ├── logo/  fonts/  icons/
│   └── pdf/                            → asset khusus dirender DomPDF, bukan arsip PDF hasil generate
├── resources/views/
│   ├── dashboard/  admin/  auth/  report/  pdf/
│   └── components/
│       ├── dashboard/                 → status-badge, parameter-card, parameter-chart-card,
│       │                                 parameter-flip-card, parameter-view, summary-bar, info-panel
│       ├── layout/                    → header, footer, footer-admin (disimpan, tidak dipakai),
│       │                                 admin-profile-chip, breadcrumb, toast
│       ├── auth/                      → login-card
│       ├── report/                    → filter-panel, report-table, report-form,
│       │                                 report-preview-panel, searchable-input
│       └── pdf/                       → pdf-report-header, pdf-metadata-grid, pdf-data-table,
│                                         pdf-statistics-table, pdf-uncertainty-table,
│                                         pdf-notes-box, pdf-signature-block, pdf-page-footer
├── routes/web.php
├── serve.ps1
├── storage/app/laporan/                → arsip PDF (belum dipakai — generatePdf() selalu render ulang)
└── tests/                              → Feature/Unit test untuk StatistikService, MonitoringService, export CSV
```

### 6.1 Instruksi Penempatan File
- Jangan buat folder baru di `app/`, `resources/views/`, `resources/views/components/`, atau `public/assets/` kalau sudah ada folder yang cocok. Kalau belum ada kategori yang pas, tanya dulu.
- Model baru → `app/Models/`.
- Logic bisnis/perhitungan → `app/Services/`, dipanggil dari Controller.
- Partial Blade dipakai >1 halaman → `resources/views/components/{dashboard|layout|auth|report|pdf}/`.
- Controller Dashboard Public → namespace `App\Http\Controllers\Guest`.

---

## 7. Konvensi Kode

### 7.1 Penamaan
Tabel & kolom DB `snake_case` (boleh Bahasa Indonesia). Class PHP `PascalCase`. Route `kebab-case`. File Blade component sama persis dengan nama komponen.

### 7.2 Blade & CSS
- Semua warna/font/spacing wajib pakai CSS variable dari `design.md` §2.1.
- `header.blade.php` dikontrol lewat parameter `variant` (`expanded`/`compact`).
- Komponen kategori `pdf/` render lewat `app.css` (mini preview) DAN `pdf.css` (DomPDF, angka mentah bukan var) — kalau ubah satu, WAJIB ubah keduanya bersamaan.
- Icon set Lucide, di `public/assets/icons/`.
- 1 file JS per fitur, jangan inline besar di Blade.
- Controller yang mem-flash `session('status')` untuk toast wajib juga kirim `session('status_type')` (`'success'`/`'error'`, default `'success'`).

### 7.3 Grafik Parameter
Grafik riwayat (kartu belakang dashboard) pakai 20 pembacaan mentah terakhir dari `tb_monitoring_udara01` (bukan rata-rata per jam), label sumbu X format `HH:MM`. Rumus koordinat SVG cuma ada di 1 tempat: `public/assets/js/parameter-chart-live.js` (`computePoints()`/`redrawChart()`) — dipakai untuk render pertama (dipanggil sekali begitu halaman selesai dimuat) MAUPUN redraw saat live-update. `parameter-chart-card.blade.php` cuma kirim data mentah (history, threshold, unit) lewat atribut `data-*`, tidak ikut menghitung SVG.

Titik dengan nilai kosong (alat mati) TIDAK digambar sama sekali (garis putus, sumbu tetap tampil) — bukan dianggap 0.

### 7.4 Validasi & Keamanan
- Semua form wajib `@csrf` + validasi di controller.
- Semua route Administrator/Auditor dibungkus middleware `auth`. Route berbasis laporan tersimpan (riwayat, preview, pdf, csv, edit, update, delete by id) ditambah middleware `cegah.auditor`.
- Captcha (Google reCAPTCHA) aktif di halaman login — site key/secret key di `.env` (lihat `.env.example`). Rate-limit percobaan login gagal SENGAJA tidak dipasang (potensi diakses beberapa orang sekaligus, keputusan langsung).

### 7.5 File yang Tidak Boleh Disentuh Otomatis
`.env`, migration yang sudah dijalankan, `composer.lock`/`package-lock.json`, `.vscode/settings.json`, dan `agents.md`/`design.md` itu sendiri — perubahan pada dokumen ini WAJIB berdasarkan permintaan eksplisit di sesi kerja yang sama, bukan inisiatif AI.

### 7.6 File/Struktur Krusial — Wajib Tanya Dulu
`routes/web.php` (hapus/ubah route lama), `config/*.php`, `app/Http/Kernel.php`, `composer.json`, `public/index.php`/`.htaccess`, struktur tabel yang sudah berisi data. Kalau perlu diubah, jelaskan alasannya dulu dan tunggu konfirmasi.

---

## 8. Pemetaan Halaman → Route → Controller

| Halaman | Route | Controller | Middleware |
|---|---|---|---|
| Dashboard Public | `GET /` | `Guest\DashboardController@index` | — |
| Login | `GET/POST /login` | `Auth\LoginController` | `guest` |
| Dashboard Admin/Auditor | `GET /admin` | `Admin\DashboardController@index` | `auth` |
| Riwayat Laporan | `GET /riwayat-laporan` | `Admin\LaporanController@riwayat` | `auth`, `cegah.auditor` |
| Pengaturan Laporan (form) | `GET /pengaturan-laporan` | `Admin\LaporanController@create` | `auth` |
| Simpan permanen | `POST /pengaturan-laporan` | `Admin\LaporanController@store` | `auth`, `cegah.auditor` |
| Preview/PDF/CSV/Edit/Update/Delete (by id) | `.../{id}/...` | `Admin\LaporanController` | `auth`, `cegah.auditor` |
| Preview ad-hoc (Auditor) | `POST /pengaturan-laporan/preview-sementara` | `Admin\LaporanController@previewAdHoc` | `auth` |
| Download PDF ad-hoc (Auditor) | `POST /pengaturan-laporan/unduh-sementara` | `Admin\LaporanController@unduhAdHoc` | `auth` |

Alur ad-hoc (Auditor): request dibungkus transaksi database yang sengaja selalu di-rollback — baris `laporan_monitoring`/`laporan_detail`/`laporan_statistik` dibuat sungguhan di dalam transaksi (supaya bisa pakai ulang 100% logic `LaporanTampilanService`/`StatistikService` yang sudah teruji), lalu di-rollback sebelum response dikirim. Konsekuensi yang diterima: auto-increment id di `laporan_monitoring` akan "melompat" (kosmetik, tidak memengaruhi data).

---

## 9. Cara Kerja yang Diharapkan dari AI Assistant

Prinsip utama: **tanya dulu, jangan menebak** — berlaku untuk apa pun yang ambigu, terutama skema database, logic bisnis baru, atau keputusan visual yang belum tercantum eksplisit di sini/`design.md`. Kalau ketemu bagian yang butuh keputusan begitu, berhenti dan tanya, jangan pilih interpretasi sendiri.

Dokumen ini diupdate hanya berdasarkan permintaan eksplisit di sesi kerja yang sama tempat perubahan kode terkait dikerjakan.

---

## 10. TODO Terbuka (ringkas)

- Rate-limit percobaan login gagal — sengaja dilewati (potensi diakses beberapa orang sekaligus).
- Rapikan komentar riwayat ("permintaan langsung Mitchel"/"UPDATE") di sisa file yang belum tersentuh — progresif, bukan sekali borongan.
- Filter "Bulan Tertentu" di Riwayat Laporan, tombol download di preview ad-hoc Auditor, teks notifikasi unduh Auditor — cek status terbaru sebelum menganggap ini semua selesai.
- Rumus U-Presisi/U-95%/%RSU (menunggu pihak lab BBSPJIS).
- Skema `master_perangkat` baru mendukung 1 alat aktif — perluasan multi-alat sungguhan (>1 baris aktif bersamaan) belum diuji end-to-end.

---

## 11. Checklist Sebelum Anggap Satu Halaman "Selesai"

- [ ] Warna & tipografi pakai token `design.md`, bukan nilai baru
- [ ] File Blade & komponen ditempatkan sesuai §6
- [ ] Format angka & satuan mengikuti `design.md` §11–12 (Barometer hPa, TVOC ppm)
- [ ] Status badge tanpa ikon
- [ ] Responsif sampai ~360px, tabel boleh scroll horizontal di mobile
- [ ] Loading/empty/offline/error state dipertimbangkan
- [ ] Form baru pakai `@csrf` + validasi
- [ ] Tidak menyentuh struktur `tb_monitoring_udara01`
- [ ] Tidak mengarang rumus U-Presisi/U-95%/%RSU
- [ ] Kompatibel PHP 7.2.x
