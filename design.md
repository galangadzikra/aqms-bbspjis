design.md — Sistem Pemantauan Kualitas Udara BBSPJIS (AQMS)

Status: acuan visual tunggal, mencerminkan kondisi UI saat ini. Dokumen terkait: `agents.md` (instruksi kerja AI + pemetaan route/controller/view).

---

## 1. Konteks & Prinsip Desain

Dashboard monitoring instansi pemerintah (BBSPJIS — Kementerian Perindustrian RI). Prinsip: kejelasan di atas gaya, tenang bukan ramai (warna dipakai untuk makna/status, bukan dekorasi), konsisten antar halaman, jujur terhadap data (format angka & satuan mengikuti sumber asli).

---

## 2. Design Tokens

### 2.1 Warna

| Token | Hex | Penggunaan |
|---|---|---|
| `--color-primary` | `#1E6FD9` | Header brand, tombol utama, link, nav aktif |
| `--color-primary-dark` | `#144D99` | Hover/active tombol primary |
| `--color-bg` | `#F5F7FA` | Background halaman |
| `--color-surface` | `#FFFFFF` | Background card/panel |
| `--color-border` | `#E5E9F0` | Border card, divider |
| `--color-text-primary` | `#1A2332` | Judul, angka besar |
| `--color-text-secondary` | `#6B7684` | Label kecil, caption, satuan |
| `--color-status-normal-bg` / `-text` | `#E7F7EE` / `#1E8A4C` | Badge NORMAL |
| `--color-status-warning-bg` / `-text` | `#FFF3E0` / `#B96A00` | Badge PERINGATAN |
| `--color-status-critical-bg` / `-text` | `#FDE8E8` / `#D22F2F` | Badge KRITIS + angka kritis + garis baku mutu di grafik |
| `--color-live-dot` | `#1E8A4C` | Indikator LIVE |
| `--color-offline` | `#9AA3AF` | Indikator alat/koneksi offline |
| `--color-chip-bg` | `#EEF2F7` | Background chip profil admin di header |

Status badge tanpa ikon — cukup warna + teks (`NORMAL`/`PERINGATAN`/`KRITIS`).

### 2.2 Tipografi
`--text-display` (angka besar), `--text-h1` (judul aplikasi), `--text-h2` (judul kartu), `--text-body` (teks umum), `--text-label` (label kapital kecil), `--text-caption` (sub-judul/footer). Font: `'Inter', 'Segoe UI', sans-serif`.

### 2.3 Breakpoint

| Nama | Lebar | Perilaku |
|---|---|---|
| Desktop | ≥1024px | Grid kartu 3 kolom, split-view 2 kolom penuh (Pengaturan Laporan) |
| Tablet | 640–1023px | Grid kartu 2 kolom, split-view tumpuk vertikal |
| Mobile | <640px | Grid kartu 1 kolom, tabel di Riwayat Laporan scroll horizontal |
| Minimum | ≥360px | Wajib tetap terbaca tanpa horizontal scroll di luar tabel |

---

## 3. Peta Halaman → Layout

| Halaman | Layout/Header | Butuh Login? |
|---|---|---|
| Dashboard Public | `layout.public` + `header--expanded` | Tidak |
| Login | `layout.auth` (tanpa header/footer standar) | Tidak |
| Dashboard Administrator/Auditor | `layout.admin` + `header--compact` | Ya |
| Riwayat Laporan | `layout.admin` + `header--compact` + `breadcrumb` | Ya (Admin saja) |
| Pengaturan Laporan | `layout.admin` + `header--compact` + `breadcrumb` | Ya |
| Preview Laporan (full page) | `layout.print-preview` (minimal, tanpa nav) | Ya |
| PDF Cetak | Template DomPDF terpisah, tidak pakai CSS web sama sekali | — |

---

## 4. Dua Varian Header

### 4.1 `header--expanded` (Dashboard Public)
Logo + judul aplikasi (2 baris: judul besar + subjudul instansi) di kiri — tanggal/waktu real-time + tombol "Login Admin" di kanan.

### 4.2 `header--compact` (semua halaman Administrator/Auditor)
1 baris: Logo + judul aplikasi (tanpa subjudul) di kiri — menu nav inline HOME / ADMIN / HISTORY di tengah — profil (`admin-profile-chip`) + tombol logout di kanan. Menu HISTORY disembunyikan untuk previlage Auditor (lihat `agents.md` §4).

### 4.3 `admin-profile-chip`
Nama + label peran rata kanan, avatar bulat berisi inisial dengan background `--color-chip-bg`, tombol ikon logout di ujung kanan.

### 4.4 `layout.auth` (Login)
Independen, tanpa header/footer standar — background `--color-bg` polos, satu card putih di tengah layar.

---

## 5. Komponen — Dashboard (Public & Administrator)

Lokasi: `resources/views/components/dashboard/`

### 5.1 `status-badge`
Pill warna sesuai §2.1, tanpa ikon. Kalau status `null`/kosong, tampilkan pill netral "-".

### 5.2 `parameter-card` / `parameter-chart-card` / `parameter-flip-card`
Kartu bisa dibalik (flip): sisi depan angka (`parameter-card`, ikon+nama+badge, angka besar+satuan, baris MIN/RATA-RATA/MAKS), sisi belakang grafik (`parameter-chart-card`, 20 titik terakhir, garis baku mutu putus-putus untuk PM10/PM2.5, titik kosong = celah bukan 0).

Urutan 6 kartu: Suhu Udara → Kelembapan → PM10 → PM2.5 → Barometer → TVOC.

Satuan: Suhu °C, Kelembapan %, PM10/PM2.5 µg/m³, Barometer hPa, TVOC ppm.

### 5.3 `summary-bar`
Dashboard Public: dropdown pemilih perangkat (tampil 1 opsi, multi-alat belum dibangun). Dashboard Admin: ikon + teks statis "Ringkasan Pemantauan". Info kanan (kedua halaman): "Jumlah Data Masuk" + "Terakhir Diperbarui" — keduanya jadi "-" kalau alat sedang mati.

### 5.4 `info-panel`
Dua panel: "Informasi Perangkat" (Jam Pertama Data Masuk, Durasi Monitoring, Last Update dengan indikator live/offline, ID Perangkat) dan "Informasi Pemantauan" (Lokasi Monitoring, Jumlah Data Masuk — sama persis dengan summary-bar, PPC 1, PPC 2). Sama di Public & Administrator.

---

## 6. Komponen — Layout Bersama

Lokasi: `resources/views/components/layout/`

| Komponen | File | Dipakai di |
|---|---|---|
| Header (2 varian) | `header.blade.php` | Semua halaman kecuali Login & Preview Laporan |
| Footer standar | `footer.blade.php` | Semua halaman |
| Footer admin (tidak dipakai) | `footer-admin.blade.php` | Tidak dipakai di mana pun sekarang, disimpan untuk nanti |
| Profil admin | `admin-profile-chip.blade.php` | Bagian dari `header--compact` |
| Breadcrumb | `breadcrumb.blade.php` | Riwayat Laporan, Pengaturan Laporan |
| Toast | `toast.blade.php` | Semua halaman `layout.admin` — pengganti `alert()`, sumber pesan `session('status')`/`session('status_type')` |

---

## 7. Komponen — Autentikasi

Lokasi: `resources/views/components/auth/`

### 7.1 `login-card`
Card putih terpusat, berisi: logo instansi, judul aplikasi + "Login Administrator", field Username & Password, checkbox "Ingat Saya" (aktif & fungsional), tombol "Masuk" (primary, full-width), tombol "Kembali ke Dashboard" (outline), footer copyright kecil. Tidak ada fitur "Lupa Password" (dihapus total, bukan cuma disembunyikan).

---

## 8. Komponen — Riwayat Laporan

Lokasi: `resources/views/components/report/`

### 8.1 `filter-panel`
Card "KONTROL FILTER & PENCARIAN": input pencarian, dropdown "Rentang Waktu", tombol "Terapkan Filter", tombol "Export PDF".

### 8.2 `report-table`
Kolom: No, Nama Perusahaan, ID Perangkat (statis), Tanggal Laporan, Aksi (Lihat, Unduh PDF, Export CSV, Edit, Hapus).

### 8.3 `icon-action-button`
Tombol ikon kecil generik untuk aksi di tabel.

---

## 9. Komponen — Pengaturan Laporan

Lokasi: `resources/views/components/report/`

### 9.1 `report-form`
Field: Nama Perusahaan (dropdown/searchable-input dari `tb_customer`), Tanggal Pelaksanaan (date picker), Jam Mulai + Jam Selesai (side-by-side), Titik Sampling (dropdown/searchable-input dari `master_lokasi_monitoring`), Titik Koordinat (teks bebas, ditampilkan APA ADANYA di preview & PDF, tidak diformat ulang), Titik Uji (teks bebas), Nama PPC 1 & 2 (dropdown/searchable-input dari `mst_ppc`).

Tombol: "Simpan Data" (primary), "Preview" (outline), "Export PDF" (outline, full-width). Untuk previlage Auditor, submit form TIDAK menyimpan apa pun ke database — lihat `agents.md` §4 & §8 untuk alur ad-hoc-nya.

"Tanggal Selesai"/"Jam Selesai" di preview & PDF dihitung otomatis +1 hari dari Tanggal Pelaksanaan.

### 9.2 `report-preview-panel`
Panel kanan "Pratinjau Halaman Laporan" — live preview kecil dari `pdf-report-header` + `pdf-metadata-grid` + `pdf-data-table`, update otomatis saat form kiri diisi. Ikon download di pojok kanan atas trigger unduh langsung.

Split-view: desktop 2 kolom berdampingan, mobile/tablet tumpuk vertikal (form dulu, preview di bawahnya).

---

## 10. Komponen — Preview Laporan & Template PDF

Lokasi: `resources/views/components/pdf/`

Dipakai di 3 konteks: mini preview (sidebar Pengaturan Laporan), preview halaman penuh, dan PDF asli (DomPDF) — styling dijaga semirip mungkin, tapi DomPDF tidak dukung flexbox/grid kompleks/clip-path/skew, pakai `<table>` based layout.

### 10.1 `pdf-report-header`
Logo BBSPJIS di kiri (dengan jarak dari tepi, tidak mepet) — judul "LAPORAN HASIL" (baris 1) / "PEMANTAUAN KUALITAS UDARA" (baris 2) di kanan, teks center di dalam kolomnya. Tidak ada logo Kemenperin, tidak ada subtitle nama instansi panjang.

### 10.2 `pdf-metadata-grid`
Grid 2 kolom: kiri (Nama Perusahaan, Lokasi, Titik Koordinat — apa adanya tanpa konversi format, Titik Uji), kanan (Tanggal, Jam Mulai, Jam Selesai, Nama PPC).

### 10.3 `pdf-data-table`
Tabel data per jam. Kolom: No, Jam, lalu 6 parameter urutan PM10 → PM2.5 → Suhu → Kelembapan → Barometer → TVOC (beda dari urutan kartu dashboard — disengaja, jangan disamakan). Header kolom mencantumkan satuan, mis. `PM10 (µg/m³)`.

### 10.4 `pdf-page-footer`
Teks kecil terpusat "Halaman X dari Y".

### 10.5 `pdf-statistics-table` (Halaman 2 PDF)
Judul "RINGKASAN STATISTIK PEMANTAUAN". Baris: Minimum, Maximum, Average, S-Dev (standar deviasi populasi) — semua sudah dihitung. U-Presisi, U-95%, %RSU — rumus belum final, render `-`, jangan mengarang.

### 10.6 `pdf-signature-block`
Baris "Bandung, ....................." (hardcode "Bandung", tidak ikut lokasi monitoring) sebagai baris tersendiri di atas, membentang di atas 2 kolom tanda tangan sejajar: "Petugas Pengambil Contoh 1,"/"Petugas Pengambil Contoh 2," + nama PPC di bawahnya.

---

## 11. Format Angka & Presisi Data

Presisi mengikuti data asli di `tb_monitoring_udara01`:

| Parameter | Kolom DB | Presisi tampil |
|---|---|---|
| Suhu | `suhu` | 2 desimal |
| Kelembapan | `kelembaban` | bilangan bulat |
| PM10 | `pm10` | 2 desimal |
| PM2.5 | `pm25` | 2 desimal |
| Barometer | `barometer` | 2 desimal |
| TVOC | `tvoc` | 2 desimal |

RATA-RATA boleh menghasilkan desimal walau kolom sumber integer.

---

## 12. Satuan Parameter

| Parameter | Satuan Dashboard | Satuan PDF |
|---|---|---|
| Suhu | °C | °C |
| Kelembapan | % | % |
| PM10 | µg/m³ | µg/m³ |
| PM2.5 | µg/m³ | µg/m³ |
| Barometer | hPa | hPa |
| TVOC | ppm | ppm |

---

## 13. Aksesibilitas & Kualitas Minimum

Kontras teks minimal rasio 4.5:1. Fokus keyboard terlihat jelas (outline `--color-primary`). Layout responsif sampai 360px; tabel boleh scroll horizontal di mobile. Tidak ada animasi mengganggu; transisi angka update polling <300ms. Tunduk ke `prefers-reduced-motion`.

---

## 14. State Tambahan (Loading, Kosong, Error/Offline)

Skeleton saat load pertama, teks netral saat data kosong, indikator LIVE→OFFLINE kalau data terakhir >10 menit. Kalau koneksi ke `raw_monitoring` gagal total, Dashboard tetap render normal dengan kartu/panel menampilkan "-" — tidak boleh menampilkan halaman error Laravel ke pengguna (error asli tetap dicatat ke `storage/logs/laravel.log`).

`filter-panel`: hasil filter kosong → 1 baris pesan "Tidak ada laporan ditemukan untuk filter ini."
`report-preview-panel`: form belum lengkap → placeholder "Lengkapi form untuk melihat pratinjau".

---

## 15. Icon Set

Lucide, disimpan di `public/assets/icons/`. Ikon yang dipakai: parameter (termometer, tetes air, partikel, angin, barometer, tabung uji), status, kaca pembesar (search), filter, dokumen/export, mata (lihat), panah-bawah/download, checkmark, chevron-down, avatar/user, logout, printer, `circle-alert` (toast gagal).

---

## 16. Isu Terbuka

Rumus U-Presisi, U-95%, %RSU — menunggu pihak lab BBSPJIS, jangan diimplementasikan menebak. Render placeholder `-` sampai dikonfirmasi.

---

## 17. Micro-interactions & State Transisi

Semua tunduk `prefers-reduced-motion` (§13).

- **Toast** (§6): slide-in kanan-bawah + fade, auto-hide ~4 detik.
- **Confirm-dialog**: fade + scale (0.95→1), durasi 150ms.
- **Tekan tombol**: `scale(0.97)` saat `:active` pada `.btn`, global.
- **Hover baris tabel**: highlight tipis (`--color-bg`) di `report-table`.
- **Skeleton loading**: `report-table` tampilkan skeleton sesaat sebelum filter submit.
- **Fade-in konten**: `.page-main` fade-in halus (opacity + translateY kecil), 180ms.
- **Underline nav aktif**: `header--compact` — underline "geser masuk" (scaleX dari tengah), 200ms, juga saat hover.
