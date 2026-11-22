<?php

namespace Tests\Unit\Services;

use App\Services\MonitoringService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

/**
 * TODO #18 (permintaan langsung Mitchel — "tulis test dasar
 * MonitoringService (deteksi siklus alat nyala/mati)").
 *
 * Target: MonitoringService::cariAwalNyalaSaatIni() — method ini SENGAJA
 * dipilih karena ini logika PALING KRITIS & PALING RAWAN SALAH di
 * MonitoringService (menentukan "kapan siklus nyala SEKARANG ini
 * dimulai", dipakai untuk "Jam Pertama Data Masuk" & "Durasi Monitoring"
 * di info panel dashboard — lihat docblock lengkap method itu sendiri),
 * DAN kebetulan murni logika (cuma mengolah Collection yang diberikan,
 * TIDAK query database sendiri) — jadi bisa dites TANPA database sama
 * sekali, tanpa perlu koneksi ke raw_monitoring/mysql, tanpa perlu
 * migration apa pun. Method ini `private`, dipanggil lewat Reflection
 * (bukan bug, memang sengaja privat karena cuma dipakai internal oleh
 * buildInfoPerangkat()).
 *
 * extends PHPUnit\Framework\TestCase POLOS (BUKAN Tests\TestCase Laravel)
 * — SENGAJA, supaya test ini TIDAK ikut boot seluruh framework Laravel
 * (yang berarti TIDAK ada percobaan konek database sama sekali, bahkan
 * tidak sengaja). Ini "test dasar" yang harus bisa jalan di komputer
 * siapa pun, kapan pun, tanpa VPN kantor/koneksi ke raw_monitoring.
 */
class MonitoringServiceCycleDetectionTest extends TestCase
{
    /**
     * Panggil method private cariAwalNyalaSaatIni() lewat Reflection.
     */
    private function panggilCariAwalNyala($baris)
    {
        $service = new MonitoringService();
        $method = new \ReflectionMethod(MonitoringService::class, 'cariAwalNyalaSaatIni');
        $method->setAccessible(true);

        return $method->invoke($service, $baris);
    }

    /**
     * Bikin 1 baris palsu — cuma butuh properti `waktu_tercatat` (Carbon),
     * satu-satunya yang dibaca method ini. stdClass cukup, tidak perlu
     * Eloquent model/database sungguhan.
     */
    private function baris(string $waktu)
    {
        $b = new \stdClass();
        $b->waktu_tercatat = Carbon::parse($waktu);

        return $b;
    }

    public function testKoleksiKosongMengembalikanNull()
    {
        $hasil = $this->panggilCariAwalNyala(collect([]));

        $this->assertNull($hasil);
    }

    public function testSatuBarisMengembalikanBarisItuSendiri()
    {
        $baris = $this->baris('2026-01-01 09:00:00');

        $hasil = $this->panggilCariAwalNyala(collect([$baris]));

        $this->assertSame($baris, $hasil);
    }

    /**
     * Alat nyala TERUS-MENERUS tanpa jeda berarti (tiap baris berjarak
     * wajar, jauh di bawah DEVICE_ALIVE_THRESHOLD_SECONDS/10 menit) —
     * hasilnya harus baris PALING AWAL (awal window 48 jam), BUKAN
     * baris lain — sama seperti perilaku $baris->first() versi lama
     * (lihat docblock method: "kalau tidak ada jeda, hasilnya otomatis
     * sama seperti $baris->first()").
     */
    public function testTanpaJedaMengembalikanBarisPalingAwal()
    {
        $baris = collect([
            $this->baris('2026-01-01 09:00:00'),
            $this->baris('2026-01-01 09:01:00'),
            $this->baris('2026-01-01 09:02:00'),
            $this->baris('2026-01-01 09:03:00'),
        ]);

        $hasil = $this->panggilCariAwalNyala($baris);

        $this->assertTrue($hasil->waktu_tercatat->equalTo(Carbon::parse('2026-01-01 09:00:00')));
    }

    /**
     * Kasus inti "deteksi siklus nyala/mati" (docblock method: alat mati
     * jam 12:00, nyala lagi jam 14:00 -> "Jam Pertama Data Masuk" harus
     * jam 14:00, BUKAN 09:00). Jeda 2 jam (7200 detik) JAUH di atas
     * DEVICE_ALIVE_THRESHOLD_SECONDS (600 detik/10 menit) — harus
     * terdeteksi sebagai "alat sempat mati", baris SETELAH jeda itu yang
     * jadi awal siklus nyala SAAT INI.
     */
    public function testJedaBesarDiTengahMengembalikanBarisSetelahJeda()
    {
        $barisSetelahJeda = $this->baris('2026-01-01 14:00:00');

        $baris = collect([
            $this->baris('2026-01-01 09:00:00'),
            $this->baris('2026-01-01 10:00:00'),
            $this->baris('2026-01-01 12:00:00'),
            $barisSetelahJeda, // jeda 2 jam sebelum ini -> alat dianggap sempat mati
            $this->baris('2026-01-01 14:05:00'),
            $this->baris('2026-01-01 14:10:00'),
        ]);

        $hasil = $this->panggilCariAwalNyala($baris);

        $this->assertTrue($hasil->waktu_tercatat->equalTo(Carbon::parse('2026-01-01 14:00:00')));
    }

    /**
     * Beberapa jeda berturut-turut (alat mati-nyala-mati-nyala lagi) —
     * yang dipakai harus jeda yang PALING BARU (siklus nyala yang
     * SEDANG BERJALAN SEKARANG), bukan jeda pertama yang ditemukan.
     */
    public function testBeberapaJedaMengembalikanBarisSetelahJedaTerakhir()
    {
        $barisSetelahJedaTerakhir = $this->baris('2026-01-01 18:00:00');

        $baris = collect([
            $this->baris('2026-01-01 09:00:00'),
            $this->baris('2026-01-01 10:00:00'), // jeda 1: mati 10:00 -> nyala 13:00
            $this->baris('2026-01-01 13:00:00'),
            $this->baris('2026-01-01 13:05:00'), // jeda 2: mati 13:05 -> nyala 18:00 (TERBARU)
            $barisSetelahJedaTerakhir,
            $this->baris('2026-01-01 18:05:00'),
        ]);

        $hasil = $this->panggilCariAwalNyala($baris);

        $this->assertTrue($hasil->waktu_tercatat->equalTo(Carbon::parse('2026-01-01 18:00:00')));
    }

    /**
     * Jeda TEPAT PAS di ambang batas (persis 600 detik) TIDAK boleh
     * dianggap "alat mati" — method aslinya pakai perbandingan `>` (lebih
     * besar), bukan `>=`, jadi jeda yang PERSIS SAMA dengan ambang batas
     * masih dianggap wajar/alat tetap hidup.
     */
    public function testJedaTepatDiAmbangBatasTidakDianggapMati()
    {
        $awal = $this->baris('2026-01-01 09:00:00');

        $baris = collect([
            $awal,
            $this->baris('2026-01-01 09:10:00'), // persis 600 detik setelah baris pertama
        ]);

        $hasil = $this->panggilCariAwalNyala($baris);

        $this->assertTrue($hasil->waktu_tercatat->equalTo(Carbon::parse('2026-01-01 09:00:00')));
    }

    /**
     * Jeda 1 detik DI ATAS ambang batas (601 detik) HARUS dianggap alat
     * sempat mati — batas antara "wajar" dan "mati" persis di titik ini.
     */
    public function testJedaSatuDetikDiAtasAmbangBatasDianggapMati()
    {
        $baris = collect([
            $this->baris('2026-01-01 09:00:00'),
            $this->baris('2026-01-01 09:10:01'), // 601 detik setelah baris pertama
        ]);

        $hasil = $this->panggilCariAwalNyala($baris);

        $this->assertTrue($hasil->waktu_tercatat->equalTo(Carbon::parse('2026-01-01 09:10:01')));
    }
}
