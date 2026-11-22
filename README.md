# Sistem Pemantauan Kualitas Udara BBSPJIS (AQMS)
> **Air Quality Monitoring System & Automated Report Generator**  
> Proyek Praktik Kerja Lapangan / Magang di **Balai Besar Standardisasi dan Pelayanan Jasa Industri Selulosa (BBSPJIS)** — Kementerian Perindustrian Republik Indonesia.

---

## 📌 Tentang Proyek

**AQMS BBSPJIS** adalah platform aplikasi web internal yang dirancang untuk memantau data kualitas udara ambien secara *near real-time* serta mengotomatisasi penyusunan laporan monitoring resmi berformat PDF dan CSV. 

Sistem ini menghubungkan sensor IoT pemantau udara dengan dashboard analitik dan generator dokumen berbasis baku mutu lingkungan industri.

### Parameter yang Dipantau:
- **Suhu** (°C)
- **Kelembapan** (% RH)
- **Partikulat Debu PM10** (µg/m³) — Ambang baku mutu terintegrasi
- **Partikulat Debu PM2.5** (µg/m³) — Ambang baku mutu terintegrasi
- **Tekanan Udara / Barometer** (hPa)
- **Total Senyawa Organik Mudah Menguap / TVOC** (ppm)

---

## ✨ Fitur Utama

1. **Dashboard Public (Live Monitoring)**
   - Akses publik *read-only* tanpa perlu autentikasi.
   - Indikator status alat (*Online / Offline*).
   - Pembaruan otomatis berbasis AJAX polling berkala.
   - Penilaian status otomatis (*NORMAL*, *PERINGATAN*, *KRITIS*) berdasarkan ambang batas baku mutu resmi.

2. **Hak Akses & Previlage Bertingkat**
   - **Administrator**: Akses penuh ke dashboard analitik, pengelolaan data master lokasi & perangkat, riwayat laporan, serta penerbitan laporan resmi permanen.
   - **Auditor**: Akses peninjauan dashboard serta fitur pembuatan *Preview & Cetak Ad-hoc* (tanpa menyimpan data ke database arsip).

3. **Modul Pelaporan Otomatis (PDF & CSV)**
   - Perhitungan statistik otomatis per jam dan per periode (Minimum, Maksimum, Rata-rata, dan Standar Deviasi Populasi).
   - Integrasi perhitungan ketidakpastian pengukuran (*Uncertainty metrics*: U-Presisi, U-95%, %RSU).
   - Ekspor laporan cetak resmi menggunakan layout presisi tinggi dengan **DomPDF**.

4. **Keamanan & Keandalan Arsitektur**
   - Proteksi login administratif dengan verifikasi **Google reCAPTCHA v2**.
   - Pemisahan koneksi database (*Dual Database Connection*): database aplikasi (`db_aqms`) terisolasi dari database sensor IoT mentah (`raw_monitoring`, *read-only* dengan proteksi timeout koneksi).

---

## 🛠️ Tech Stack

| Komponen | Teknologi |
|---|---|
| **Framework Backend** | Laravel 6.x LTS |
| **Bahasa Pemrograman** | PHP 7.2.x |
| **Database** | MySQL (Dual connection: Aplikasi & Raw Sensor) |
| **PDF Generation** | DomPDF (`barryvdh/laravel-dompdf`) |
| **Frontend UI** | Blade Templating, Vanilla JavaScript, CSS3 Custom Tokens (Tanpa dependensi Node.js / Webpack) |
| **Keamanan** | Google reCAPTCHA v2 Checkbox |

---

## 🚀 Panduan Instalasi Lokal

### 1. Prasyarat Sistem
- PHP `>= 7.2.5` dan `< 7.3.0` (disarankan PHP 7.2.34)
- Ekstensi PHP aktif: `OpenSSL`, `PDO`, `Mbstring`, `Tokenizer`, `XML`, `Ctype`, `JSON`, `BCMath`, `GD`
- Composer (versi kompatibel dengan PHP 7.2)
- MySQL Server

### 2. Kloning Repositori
```bash
git clone https://github.com/mitchel2006/aqms-bbspjis.git
cd aqms-bbspjis
```

### 3. Instalasi Dependensi
```bash
composer install
```

### 4. Konfigurasi Lingkungan (.env)
Salin berkas konfigurasi contoh dan buat kunci aplikasi:
```bash
cp .env.example .env
php artisan key:generate
```
Buka file `.env` dan sesuaikan kredensial database Anda:
- `DB_*` : Konfigurasi database utama aplikasi (`db_aqms`).
- `RAW_DB_*` : Konfigurasi database sensor mentah (`raw_monitoring`).
- `RECAPTCHA_*` : Kunci Google reCAPTCHA v2 (opsional untuk pengembangan lokal).

### 5. Migrasi & Seeder Database
```bash
php artisan migrate
php artisan db:seed --class=AdminUserSeeder
php artisan db:seed --class=MasterBakuMutuSeeder
```
> *(Opsional)* Impor struktur master perangkat:
> ```bash
> mysql -u <username> -p db_aqms < database/sql/master_perangkat.sql
> ```

### 6. Menjalankan Server Lokal
```bash
php artisan serve
```
Akses aplikasi melalui peramban web di `http://127.0.0.1:8000`.

---

## 🔒 Catatan Keamanan

> [!WARNING]
> Berkas `.env` asli dan data arsip sensitif instansi (`Laporan/`, kredensial produksi) sengaja diabaikan melalui `.gitignore` untuk melindungi kerahasiaan data instansi. Akun contoh yang disertakan dalam `AdminUserSeeder.php` ditujukan khusus untuk keperluan pengujian dan demonstrasi lokal.

---

## 👤 Pengembang / Penulis

- **Mitchel Artica** — *Mahasiswa Magang / Praktik Kerja Lapangan (PKL)*  
  **Balai Besar Standardisasi dan Pelayanan Jasa Industri Selulosa (BBSPJIS)**  
  Kementerian Perindustrian Republik Indonesia  
  GitHub: [@mitchel2006](https://github.com/mitchel2006)

---

## 📄 Lisensi

Proyek ini dikembangkan dalam rangka kegiatan magang di instansi pemerintah BBSPJIS. Hak cipta dan kepemilikan kode mengikuti kebijakan institusi BBSPJIS Kementerian Perindustrian RI.
