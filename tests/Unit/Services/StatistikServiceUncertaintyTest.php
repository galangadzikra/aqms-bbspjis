<?php

namespace Tests\Unit\Services;

use App\Services\StatistikService;
use PHPUnit\Framework\TestCase;

/**
 * TODO #18 (permintaan langsung Mitchel — "tulis test dasar
 * StatistikService"), dikerjakan sesuai kesepakatan langsung: "test
 * rumus matematika saja (u_presisi/U95/%RSU), tanpa database" — BUKAN
 * test end-to-end generateLaporanFinal()/hitungStatistik() (keduanya
 * WAJIB query 2 koneksi MySQL nyata & pakai fungsi SQL khusus MySQL,
 * STDDEV_POP()/DATE_FORMAT(), yang TIDAK ADA di SQLite — jadi tidak bisa
 * dites cepat tanpa database sungguhan, di luar scope "test dasar" ini).
 *
 * Target: StatistikService::hitungKetidakpastian() — rumus 5 langkah
 * dari dokumen resmi lab ("Perhitungan Statistik PM2.5 dan PM10", lihat
 * docblock lengkap hitungStatistik()), dipindah jadi method `public`
 * tersendiri KHUSUS supaya bisa dites terpisah tanpa database (lihat
 * catatan TODO #18 di method itu sendiri). Rumusnya:
 *   1. x̄  = rata-rata (parameter $rata, dari SQL AVG() di kode asli)
 *   2. s  = STDDEV_POP (parameter $sDev)
 *   3. u  = s / sqrt(n)              -> u_presisi
 *   4. U95 = 2 x u  (coverage factor k=2) -> u_95
 *   5. %RSU = (U95 / x̄) x 100        -> rsu_persen
 *
 * extends PHPUnit\Framework\TestCase POLOS (bukan Tests\TestCase
 * Laravel) — method ini pure math, tidak menyentuh Eloquent/database
 * sama sekali, jadi tidak perlu boot Laravel.
 */
class StatistikServiceUncertaintyTest extends TestCase
{
    /** @var StatistikService */
    private $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new StatistikService();
    }

    public function testRumusUPresisiDanU95DenganAngkaSederhana()
    {
        // s = 4, n = 4 -> u = 4 / sqrt(4) = 4 / 2 = 2 -> U95 = 2 x 2 = 4
        [$uPresisi, $u95, $rsuPersen] = $this->service->hitungKetidakpastian(4.0, 4, 10.0);

        $this->assertSame(2.0, $uPresisi);
        $this->assertSame(4.0, $u95);
        // %RSU = (4 / 10) x 100 = 40
        $this->assertSame(40.0, $rsuPersen);
    }

    public function testRumusDenganAngkaDesimal()
    {
        // s = 3, n = 9 -> u = 3 / sqrt(9) = 3 / 3 = 1 -> U95 = 2
        [$uPresisi, $u95, $rsuPersen] = $this->service->hitungKetidakpastian(3.0, 9, 50.0);

        $this->assertSame(1.0, $uPresisi);
        $this->assertSame(2.0, $u95);
        // %RSU = (2 / 50) x 100 = 4
        $this->assertSame(4.0, $rsuPersen);
    }

    /**
     * n <= 0 (tidak ada data mentah sama sekali di rentang itu) — WAJIB
     * balikin null semua, BUKAN pembagian dengan 0 (division by zero).
     */
    public function testJumlahDataNolMengembalikanSemuaNull()
    {
        $hasil = $this->service->hitungKetidakpastian(4.0, 0, 10.0);

        $this->assertSame([null, null, null], $hasil);
    }

    public function testJumlahDataNegatifMengembalikanSemuaNull()
    {
        $hasil = $this->service->hitungKetidakpastian(4.0, -1, 10.0);

        $this->assertSame([null, null, null], $hasil);
    }

    /**
     * s_dev null (mis. cuma 1 baris data mentah, STDDEV_POP dari 1 baris
     * hasilnya NULL di MySQL) — WAJIB balikin null semua, BUKAN error
     * "division of null".
     */
    public function testSDevNullMengembalikanSemuaNull()
    {
        $hasil = $this->service->hitungKetidakpastian(null, 5, 10.0);

        $this->assertSame([null, null, null], $hasil);
    }

    /**
     * Rata-rata (x̄) persis 0 -> %RSU WAJIB null (bukan division by zero
     * error/Infinity/NAN) — u_presisi & u_95 TETAP terhitung normal,
     * cuma %RSU-nya saja yang null karena penyebutnya 0.
     */
    public function testRataRataNolMembuatRsuPersenNullTapiUTetapTerhitung()
    {
        [$uPresisi, $u95, $rsuPersen] = $this->service->hitungKetidakpastian(4.0, 4, 0.0);

        $this->assertSame(2.0, $uPresisi);
        $this->assertSame(4.0, $u95);
        $this->assertNull($rsuPersen);
    }

    /**
     * s_dev persis 0 (semua data mentah nilainya identik, tidak ada
     * variasi sama sekali) -> u_presisi & u_95 harus 0 (bukan null),
     * %RSU juga 0 (selama rata-rata bukan 0).
     */
    public function testSDevNolMenghasilkanUPresisiDanU95Nol()
    {
        [$uPresisi, $u95, $rsuPersen] = $this->service->hitungKetidakpastian(0.0, 4, 10.0);

        $this->assertSame(0.0, $uPresisi);
        $this->assertSame(0.0, $u95);
        $this->assertSame(0.0, $rsuPersen);
    }

    /**
     * U95 SELALU harus persis 2x lipat u_presisi (coverage factor k=2,
     * dokumen resmi lab) -- dicek dengan angka acak, bukan cuma angka
     * bulat yang gampang.
     */
    public function testU95SelaluDuaKaliLipatUPresisi()
    {
        [$uPresisi, $u95] = $this->service->hitungKetidakpastian(7.3, 15, 22.1);

        $this->assertEqualsWithDelta($uPresisi * 2, $u95, 0.0000001);
    }
}
