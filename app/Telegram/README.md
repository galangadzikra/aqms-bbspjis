# Panduan Serah Terima Fitur Telegram AQMS

Panduan ini menjelaskan menu Telegram AQMS, pengambilan data per menu, serta cara menjalankan bot dengan data simulasi atau data sensor.

## 1. Kondisi proyek ini

- Sumber data aktif: `DummyMonitoringDataSource`; seluruh menu memakai data simulasi.
- `AqmsMonitoringDataSource` tersedia untuk membaca database AQMS setelah koneksi sensor dikonfirmasi.
- Bot berjalan dengan Telegram long polling melalui perintah `php artisan telegram:poll`.
- Belum ada package Composer khusus Telegram.
- Nama database `raw_monitoring` pada contoh konfigurasi bukan jaminan database sensor di server memakai nama tersebut. Pada konfigurasi lokal yang pernah diuji, database itu tidak ditemukan. Minta nama schema yang benar dari pengelola database.

## 2. File dan folder yang dipindahkan

Salin kode ke proyek Laravel Mas Arda dengan mempertahankan struktur folder berikut:

```text
app/
├── Telegram/
│   ├── Contracts/
│   │   ├── MonitoringDataSource.php
│   │   └── TelegramApiClient.php
│   ├── AqmsMonitoringDataSource.php
│   ├── DummyMonitoringDataSource.php
│   ├── TelegramBotApiClient.php
│   └── TelegramBotService.php
├── Console/Commands/
│   └── TelegramPollCommand.php
└── Http/Controllers/
    └── TelegramWebhookController.php
config/
└── telegram.php
```

### Konsep alur bot

```mermaid
flowchart TD
    U([Pesan atau klik tombol Telegram]) --> M{Mode penerimaan}

    M -->|Polling| P[telegram:poll<br/>getUpdates]
    P --> UP[Update Telegram]
    M -->|Webhook| W[POST /api/telegram/webhook]
    W --> S{Secret webhook valid?}
    S -->|Tidak| DENY[HTTP 403 / 503]
    S -->|Ya| J{Payload JSON valid?}
    J -->|Tidak| BAD[HTTP 400]
    J -->|Ya| UP

    UP --> H[TelegramBotService.handleUpdate]
    H --> C{Ada chat ID?}
    C -->|Tidak| IGNORE[Abaikan update]
    C -->|Ya| K{Jenis update}
    K -->|Tombol| ACK[Jawab callback Telegram]
    ACK --> A[Ambil callback_data]
    K -->|Pesan teks| T{Teks perintah valid?}
    T -->|Tidak| IGNORE
    T -->|Ya| A2[Ambil nama perintah]
    A --> R{Pilih aksi}
    A2 --> R

    R -->|start / menu| MENU[Kirim menu tombol]
    R -->|help| HELP[Kirim bantuan]
    R -->|live| LIVE[Monitoring]
    R -->|anomaly| ANOM[Anomali]
    R -->|parameter_analysis| PARAM[Korelasi parameter]
    R -->|ten_minute_report| TEN[Laporan 10 menit]
    R -->|hourly_report| HOUR[Laporan 1 jam]
    R -->|device_uptime| UPTIME[Status dan durasi aktif]
    R -->|history| HIST[Riwayat 24 jam]
    R -->|ai| AI[Analisis AI]
    R -->|report / daily_report| REPORT[Laporan hari ini atau rentang tanggal]
    R -->|Perintah lain| UNKNOWN[Kirim pesan perintah tidak dikenal]

    PARAM --> DS
    TEN --> DS
    HOUR --> DS
    UPTIME --> DS
    LIVE --> DS{Sumber data aktif<br/>di AppServiceProvider}
    HIST --> DS
    ANOM --> DS
    AI --> DS
    REPORT --> DS
    DS -->|Dummy| DUMMY[DummyMonitoringDataSource<br/>data contoh]
    DS -->|AQMS| AQMS[AqmsMonitoringDataSource]
    DUMMY --> RESULT[Format hasil menu]
    AQMS --> Q{Metode AQMS sesuai menu}
    Q -->|live / history / report| DB[(tb_monitoring_udara01)]
    Q -->|parameter_analysis| CORR[Korelasi Pearson dan Spearman<br/>24 jam terakhir]
    Q -->|10-minute / 1-hour report| WINDOWS[Data sensor sesuai rentang waktu]
    Q -->|device_uptime| SESSION[Urutan waktu pembacaan<br/>dan jeda maksimal 15 menit]
    Q -->|anomaly| ANOMDB[(Data sensor terbaru)]
    ANOMDB --> MASTER[(master_baku_mutu)]
    Q -->|ai| EMPTY[Hasil kosong<br/>belum terhubung AI]
    DB --> RESULT
    MASTER --> RESULT
    EMPTY --> RESULT
    CORR --> RESULT
    WINDOWS --> RESULT
    SESSION --> RESULT
    RESULT --> SEND[TelegramBotApiClient.sendMessage]
    MENU --> SEND
    HELP --> SEND
    UNKNOWN --> SEND
    SEND --> OUT([Balasan tampil di Telegram])

    DB -. QueryException .-> DBERR[Log peringatan<br/>dan pesan data belum terbaca]
    ANOMDB -. QueryException .-> DBERR
    MASTER -. QueryException .-> DBERR
    DBERR --> SEND
```

Polling dan webhook adalah dua cara berbeda untuk menerima update; gunakan salah satu saja. Keduanya menyerahkan update ke `TelegramBotService` yang sama. Tombol menu mengirim `callback_data`, sedangkan pesan seperti `/live` dibaca sebagai perintah. `AppServiceProvider` memilih sumber data; konfigurasi bawaan memakai AQMS, sedangkan sumber dummy hanya untuk demo.

### Tanggung jawab file

| File | Fungsi |
|---|---|
| `app/Providers/AppServiceProvider.php` | Mendaftarkan `TelegramApiClient` ke `TelegramBotApiClient`, memilih `DummyMonitoringDataSource` atau `AqmsMonitoringDataSource`, lalu membuat `TelegramBotService` dengan dua dependency tersebut. |
| `app/Telegram/Contracts/TelegramApiClient.php` | Kontrak operasi Telegram yang dibutuhkan aplikasi: mengirim pesan, mengakui klik tombol, dan mengambil update. |
| `app/Telegram/Contracts/MonitoringDataSource.php` | Kontrak fungsi pembacaan data menu. Kedua sumber data harus menyediakan fungsi yang sama agar pilihan dummy/AQMS tidak mengubah alur bot. |
| `app/Telegram/TelegramBotService.php` | Otak bot: memproses update, mengenali perintah/callback, memilih fungsi menu, membuat menu/bantuan, dan meminta API client mengirim jawaban. Tidak menjalankan query database secara langsung. |
| `app/Telegram/DummyMonitoringDataSource.php` | Menghasilkan contoh data menu tanpa membaca database. Output diberi label simulasi. |
| `app/Telegram/AqmsMonitoringDataSource.php` | Membaca data live, anomali, korelasi parameter, histori 10 menit/1 jam, uptime perangkat, dan laporan dari database AQMS. Analisis AI terpisah (`/ai`) belum terhubung. |
| `app/Telegram/TelegramBotApiClient.php` | Implementasi komunikasi HTTPS ke Telegram Bot API menggunakan cURL; mengirim pesan, menjawab callback, dan mengambil update. |
| `app/Console/Commands/TelegramPollCommand.php` | Proses yang terus meminta update ke Telegram saat menjalankan `php artisan telegram:poll`, lalu menyerahkannya ke `TelegramBotService`. |
| `app/Http/Controllers/TelegramWebhookController.php` | Penerima update via HTTP POST; memeriksa secret-token webhook sebelum meneruskan update ke `TelegramBotService`. |
| `config/telegram.php` | Membaca token bot dan secret webhook dari environment/config Laravel. |
| `routes/api.php` | Mendaftarkan URL webhook `/api/telegram/webhook`; hanya dipakai jika memilih webhook. |

Implementasi menu digabung per mode supaya file tetap ringkas: `DummyMonitoringDataSource.php` untuk simulasi dan `AqmsMonitoringDataSource.php` untuk database. Pilih salah satunya di `AppServiceProvider.php`; tidak perlu memindahkan subfolder sumber data tambahan.

### Data yang dipakai setiap menu

| Menu Telegram | Data yang dipakai saat AQMS aktif |
|---|---|
| Live Monitoring (`/live`) | Baris terbaru dari `tb_monitoring_udara01`: `waktu_tercatat`, suhu, kelembapan, PM10, PM2.5, barometer, dan TVOC. Status online jika data berumur maksimal 15 menit. |
| View Anomalies (`/anomaly`) | AQMS: nilai PM10/PM2.5 terbaru dibandingkan dengan ambang `master_baku_mutu`. Dummy: menampilkan narasi ilustratif Sesi 50 tentang pola parameter dan penyimpangan PM2.5/PM10. |
| Parameter Analysis (`/parameter_analysis`) | Mengirim grafik PNG tren 24 jam dan ringkasan teks. Setiap parameter dinormalisasi ke skala 0–100 secara terpisah (bukan perbandingan nilai satuan). AQMS: data 24 jam terakhir dan korelasi Pearson/Spearman antara PM2.5 dengan PM10, suhu, kelembapan, barometer, serta TVOC. Dummy: grafik ilustratif Sesi 50 dengan penanda penyimpangan sekitar pukul 14:30. |
| 10-Minute Report (`/ten_minute_report`) | Maksimal 10 pembacaan sensor terbaru dalam 10 menit terakhir: waktu, PM10, PM2.5, dan suhu. |
| 1-Hour Report (`/hourly_report`) | Maksimal 10 pembacaan sensor terbaru dalam satu jam terakhir: waktu, PM10, PM2.5, dan suhu. |
| Device Uptime (`/device_uptime`) | Status berdasarkan umur data terakhir (online jika maksimal 15 menit), waktu data terakhir, waktu mulai sesi, dan durasi sesi aktif terakhir. Sesi dimulai kembali setelah jeda data lebih dari 15 menit; pencarian riwayat dibatasi 48 jam. |
| Riwayat tambahan (`/history`) | Maksimal 10 baris sensor dalam 24 jam terakhir. |
| Laporan tambahan (`/report`) | Tanpa argumen: data hari ini. Dengan rentang tanggal: data dari awal tanggal mulai sampai akhir tanggal akhir. Menghitung jumlah pembacaan dan rata-rata semua parameter. |
| Analisis AI (`/ai`) | Belum terhubung ke layanan atau tabel AI. Dummy menampilkan contoh narasi Sesi 50 (28–29 Oktober 2026), pola keterkaitan parameter, dan penyimpangan sekitar pukul 14:35–14:38; narasi tersebut bukan hasil model AI atau data sensor aktual. |

Semua menu AQMS membaca model `MonitoringUdara` pada koneksi `raw_monitoring`. Data batas anomali dibaca oleh model `MasterBakuMutu` pada koneksi database utama. Kolom/tabel mengikuti model aplikasi saat ini; konfirmasikan nama schema dan struktur database dengan pengelola sebelum menyambungkan server tujuan.

Gabungkan perubahan berikut secara manual. Jangan langsung menimpa file proyek Mas Arda:

- `app/Providers/AppServiceProvider.php`: daftarkan Telegram API client, bot service, dan sumber data. AQMS adalah binding bawaan; pilih dummy hanya untuk demo.
- `routes/api.php`: tambahkan route webhook jika mode webhook akan digunakan.
- `.env.example`: tambahkan nama variabel yang dibutuhkan tanpa mengisi token, password, atau secret.
- `config/database.php` serta model database: pastikan koneksi dan model yang dibutuhkan sumber AQMS tersedia.
- `tests/Unit/TelegramBotServiceTest.php` dan file README ini boleh disalin sebagai tes dan panduan.

Jangan pindahkan `.env`, `vendor/`, cache, atau kredensial dari komputer ini.

### Kebutuhan instalasi

- Gunakan PHP yang kompatibel dengan versi Laravel pada proyek tujuan. Versi yang pernah digunakan di laptop ini adalah PHP 7.2.34.
- Ekstensi `curl` diperlukan untuk menghubungi Telegram Bot API dan mengirim grafik. Ekstensi `gd` diperlukan untuk membuat grafik PNG.
- Ekstensi `pdo_mysql` diperlukan jika memakai database MySQL.
- Tidak ada package Composer tambahan untuk fitur Telegram. Jika folder `vendor` belum tersedia, jalankan `composer install` dari folder utama proyek dengan versi PHP yang sesuai proyek.
- Migration baru tidak diperlukan.

## 3. Menjalankan bot dengan data dummy

Jalankan perintah dari **folder utama proyek Laravel** (folder yang berisi `artisan`).

### 3.1 Atur token bot

Buat bot melalui `@BotFather`, lalu isi token sendiri di `.env` lokal:

```dotenv
TELEGRAM_BOT_TOKEN=token_bot_dari_botfather
```

Jangan commit atau membagikan token tersebut.

### 3.2 Periksa PHP dan ekstensi

Di PowerShell:

```powershell
php -v
php -m | findstr /I "curl"
php -m | findstr /I "gd"
php -m | findstr /I "pdo_mysql"
```

Pastikan versi PHP sesuai proyek. Modul `curl` dan `gd` harus muncul; `pdo_mysql` diperlukan untuk koneksi database MySQL. Pada laptop ini, executable PHP 7.2 berada di `C:\xampp7\php\php.exe`. Jika `php` di terminal mengarah ke versi lain, gunakan path executable yang benar.

### 3.3 Pastikan binding masih memakai dummy

Di `app/Providers/AppServiceProvider.php`, pastikan import dan binding sumber data berikut aktif:

```php
use App\Telegram\DummyMonitoringDataSource;
```

```php
$this->app->bind(MonitoringDataSource::class, DummyMonitoringDataSource::class);
```

### 3.4 Jalankan polling

Perintah standar:

```powershell
php artisan config:clear
php artisan telegram:poll
```

Contoh lengkap untuk PHP 7.2 pada laptop ini:

```powershell
$php = 'C:\xampp7\php\php.exe'
& $php -d extension_dir='C:\xampp7\php\ext' -d extension=php_curl.dll -d extension=php_gd2.dll -d extension=php_pdo_mysql.dll -d curl.cainfo='C:\xampp\apache\bin\curl-ca-bundle.crt' artisan config:clear
& $php -d extension_dir='C:\xampp7\php\ext' -d extension=php_curl.dll -d extension=php_gd2.dll -d extension=php_pdo_mysql.dll -d curl.cainfo='C:\xampp\apache\bin\curl-ca-bundle.crt' artisan telegram:poll
```

Jika lokasi PHP atau CA bundle berbeda, sesuaikan path-nya. Jangan mematikan verifikasi sertifikat HTTPS. Polling berjalan terus di terminal; hentikan dengan `Ctrl+C`. Jalankan hanya satu proses polling untuk satu bot.

Di Telegram, kirim `/start`, lalu coba `/live`, `/anomaly`, `/parameter_analysis`, `/ten_minute_report`, `/hourly_report`, atau `/device_uptime`. Perintah tambahan `/history`, `/ai`, dan `/report` juga masih tersedia. Untuk laporan khusus periode, kirim dua tanggal berformat `YYYY-MM-DD`, misalnya:

```text
/report 2026-11-01 2026-11-07
```

Rentang mencakup seluruh tanggal mulai dan tanggal akhir. `/report` tanpa tanggal tetap menampilkan laporan hari ini. Saat sumber dummy aktif, laporan khusus periode tetap berupa angka simulasi.

## 4. Menghubungkan sumber data AQMS

Lakukan langkah-langkah berikut berurutan.

### Langkah 1 — Minta detail database yang benar

Minta Mas Arda atau pengelola server memberikan:

- Host dan port database sensor.
- Nama database yang berisi tabel `tb_monitoring_udara01`.
- Username dan password akun baca-saja.
- Host/schema database AQMS yang berisi tabel `master_baku_mutu`.
- Informasi jaringan/VPN yang diperlukan untuk mengakses kedua database.

Jangan menebak nama database. Nilai contoh `raw_monitoring` tidak boleh dipakai sebelum pengelola memastikan tabel sensor memang berada di sana.

### Langkah 2 — Isi koneksi database di `.env`

Isi nilai nyata di `.env` lokal/server. Jangan menaruhnya di source code atau commit:

```dotenv
# Database aplikasi/AQMS, termasuk master_baku_mutu
DB_HOST=host_database_aqms
DB_PORT=3306
DB_DATABASE=nama_database_aqms
DB_USERNAME=akun_aqms
DB_PASSWORD=password_aqms

# Database sensor, termasuk tb_monitoring_udara01
RAW_DB_HOST=host_database_sensor
RAW_DB_PORT=3306
RAW_DB_DATABASE=nama_database_sensor
RAW_DB_USERNAME=akun_sensor_read_only
RAW_DB_PASSWORD=password_sensor
```

Koneksi `raw_monitoring` di `config/database.php` membaca variabel `RAW_DB_*`. Pastikan user database memiliki hak baca ke tabel yang diperlukan.

### Langkah 3 — Periksa tabel dan kolom sensor

Jalankan query ini pada database sensor menggunakan alat database yang disediakan pengelola:

```sql
SELECT waktu_tercatat, suhu, kelembaban, pm10, pm25, barometer, tvoc
FROM tb_monitoring_udara01
ORDER BY waktu_tercatat DESC
LIMIT 1;
```

Jika query gagal, pastikan schema dan nama tabel/kolom benar sebelum melanjutkan. Jangan ubah tabel database untuk menyesuaikan contoh ini.

### Langkah 4 — Ganti binding ke sumber AQMS

Setelah koneksi sensor dikonfirmasi, ubah binding di `app/Providers/AppServiceProvider.php` dari dummy ke AQMS:

```php
use App\Telegram\AqmsMonitoringDataSource;
$this->app->bind(MonitoringDataSource::class, AqmsMonitoringDataSource::class);
```

Implementasi seluruh menu AQMS ada di `app/Telegram/AqmsMonitoringDataSource.php`. Pastikan model dan koneksi database yang dibutuhkan juga ada di proyek Mas Arda.

### Langkah 5 — Bersihkan cache dan mulai ulang bot

Hentikan polling lama dengan `Ctrl+C`, lalu dari folder utama proyek jalankan:

```powershell
php artisan config:clear
php artisan telegram:poll
```

Mulai ulang proses setelah mengganti sumber atau konfigurasi agar aplikasi memuat perubahan terbaru.

### Langkah 6 — Uji data asli

Kirim perintah berikut ke bot:

| Perintah | Yang perlu diperiksa |
|---|---|
| `/live` | Data terakhir dan status online/offline |
| `/history` | Maksimal 10 pembacaan dalam 24 jam terakhir |
| `/parameter_analysis` | Korelasi Pearson dan Spearman PM2.5 dengan parameter lain selama 24 jam terakhir |
| `/ten_minute_report` | Maksimal 10 pembacaan pada 10 menit terakhir |
| `/hourly_report` | Maksimal 10 pembacaan pada satu jam terakhir |
| `/device_uptime` | Status sensor, waktu pembaruan terakhir, dan durasi sesi aktif |
| `/report` | Jumlah pembacaan dan rata-rata parameter hari ini |
| `/report YYYY-MM-DD YYYY-MM-DD` | Ringkasan jumlah pembacaan dan rata-rata parameter pada rentang tanggal inklusif |
| `/anomaly` | PM10/PM2.5 dibandingkan dengan `master_baku_mutu` |

Jika muncul label `SIMULASI`, binding memakai `DummyMonitoringDataSource` atau proses bot belum dimulai ulang. Jika data tidak terbaca, periksa host, schema, kredensial, hak akses, jaringan/VPN, serta nama tabel dan kolom.

## 5. Beralih kembali ke dummy

Untuk kembali ke mode demo, di `AppServiceProvider.php`:

1. Ganti import `AqmsMonitoringDataSource` kembali menjadi `DummyMonitoringDataSource`.
2. Ganti binding kembali menjadi:

   ```php
   $this->app->bind(MonitoringDataSource::class, DummyMonitoringDataSource::class);
   ```

3. Hentikan proses bot, jalankan `php artisan config:clear`, lalu mulai lagi dengan `php artisan telegram:poll`.

## 6. Catatan integrasi

- Bot saat ini tidak memakai admin/anggota/allowlist. Siapa pun yang menemukan bot dapat meminta data; jangan tampilkan data rahasia tanpa persetujuan pemiliknya.
- Implementasi menu dummy berada di `DummyMonitoringDataSource.php`, sedangkan implementasi menu AQMS ada di `AqmsMonitoringDataSource.php`.
- `/ai` pada sumber dummy hanya contoh. Metode AI di `AqmsMonitoringDataSource.php` belum terhubung ke AI 1, AI 2, atau tabel analisis.
- `/report` dibuat ketika diminta, baik untuk hari ini maupun rentang tanggal; pengiriman laporan otomatis terjadwal belum tersedia.
- Notifikasi proaktif harus diberi chat ID tujuan oleh pemanggil. Bot belum menyimpan daftar chat dan belum mendukung broadcast.
- Menu dan hasil monitoring memakai HTML Telegram. Bila mengubah format sumber data, escape teks dinamis sebelum dimasukkan ke markup. Hasil AI diperlakukan sebagai teks biasa dan di-escape oleh bot.

## 7. Polling dan webhook

Pilih salah satu mode saja. Jangan jalankan polling saat webhook aktif.

- **Polling** cocok untuk uji lokal; jalankan `php artisan telegram:poll`. Jika bot sebelumnya memakai webhook, hapus webhook terlebih dahulu melalui Telegram Bot API `deleteWebhook`.
- **Webhook** membutuhkan URL HTTPS publik. Isi `TELEGRAM_WEBHOOK_SECRET`, daftarkan `https://alamat-server/api/telegram/webhook` melalui Telegram Bot API `setWebhook`, dan kirim secret yang sama. Controller memeriksa header `X-Telegram-Bot-Api-Secret-Token`. Jangan jalankan `telegram:poll` saat webhook digunakan.

Token dan secret hanya boleh disimpan di `.env` server/lokal dan tidak boleh dimasukkan ke README atau commit.
