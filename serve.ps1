<#
    serve.ps1
    ---------------------------------------------------------------------
    Pengganti "php artisan serve" biasa — otomatis set PATH ke PHP 7.2
    dulu sebelum jalan, supaya tidak lagi kena error fatal:

        Return type of Collection::offsetExists() should be compatible
        with ArrayAccess::offsetExists()...

    Error itu MURNI gara-gara PATH sistem menunjuk ke PHP 8.1+ (bukan
    bug kode) — Laravel 6 (proyek ini) belum kompatibel dengan aturan
    return-type PHP 8.1+ di kelas Collection. agents .md §3 mewajibkan
    PHP 7.2.34 (terpisah dari XAMPP, di C:\php7.2) untuk setiap sesi
    terminal baru — script ini otomatis melakukan itu.

    Cara pakai (dari root project, folder yang ada file "artisan"):
        .\serve.ps1

    Kalau lokasi PHP 7.2 Anda BUKAN C:\php7.2, ubah $Php72Path di bawah.
#>

$Php72Path = "C:\php7.2"

if (-not (Test-Path (Join-Path $Php72Path "php.exe"))) {
    Write-Host "PERINGATAN: php.exe tidak ditemukan di $Php72Path" -ForegroundColor Yellow
    Write-Host "Sesuaikan `$Php72Path di bagian atas file ini ke lokasi PHP 7.2 Anda." -ForegroundColor Yellow
}

$env:Path = "$Php72Path;" + $env:Path

Write-Host "Menggunakan:" -ForegroundColor Cyan
php -v
Write-Host ""

php artisan serve
