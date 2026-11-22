<?php

namespace Tests\Unit\Services;

use App\Services\LaporanTampilanService;
use App\Services\StatistikService;
use PHPUnit\Framework\TestCase;

/**
 * TODO #18 (permintaan langsung Mitchel — "tulis test dasar ... CSV
 * export").
 *
 * Target: LaporanTampilanService::angkaUntukCsv() — dipilih karena ini
 * bagian CSV yang PALING gampang salah tanpa ketahuan (TODO #11: sempat
 * ada revisi "angka pakai TITIK bukan koma" setelah dicek ulang ke kode
 * PDF asli, lihat docblock unduhCsv()) DAN murni fungsi format angka
 * (tidak query database) — jadi bisa dites TANPA database sama sekali.
 * unduhCsv() SENDIRI (4 bagian CSV lengkap) TIDAK dites di sini karena
 * butuh data laporan+raw_monitoring asli dari database — di luar scope
 * "test dasar" (dikonfirmasi langsung Mitchel, lihat percakapan).
 *
 * Method ini `private`, dipanggil lewat Reflection.
 *
 * extends PHPUnit\Framework\TestCase POLOS (bukan Tests\TestCase Laravel)
 * — sama seperti MonitoringServiceCycleDetectionTest, supaya TIDAK boot
 * Laravel/tidak ada percobaan konek database sama sekali.
 */
class LaporanTampilanServiceCsvFormatTest extends TestCase
{
    private function panggilAngkaUntukCsv($nilai): string
    {
        $service = new LaporanTampilanService(new StatistikService());
        $method = new \ReflectionMethod(LaporanTampilanService::class, 'angkaUntukCsv');
        $method->setAccessible(true);

        return $method->invoke($service, $nilai);
    }

    /**
     * TODO #11 (koreksi langsung Mitchel — dicek ulang ke kode PDF asli):
     * angka CSV WAJIB pakai TITIK desimal, BUKAN koma, supaya konsisten
     * dengan number_format() yang dipakai template PDF — ini aturan yang
     * PALING PENTING dites di sini, karena inilah yang sempat salah
     * diasumsikan sebelum dikoreksi.
     */
    public function testAngkaMemakaiTitikDesimalBukanKoma()
    {
        $this->assertSame('74.50', $this->panggilAngkaUntukCsv(74.5));
        $this->assertSame('1234.56', $this->panggilAngkaUntukCsv(1234.56));
    }

    public function testSelaluDuaDesimalWalauBilanganBulat()
    {
        $this->assertSame('10.00', $this->panggilAngkaUntukCsv(10));
        $this->assertSame('0.00', $this->panggilAngkaUntukCsv(0));
    }

    public function testPembulatanTigaDesimalKeAtas()
    {
        // number_format membulatkan ke 2 desimal — 12.345 harus jadi
        // 12.35 (bukan 12.34), memastikan bukan cuma dipotong (truncate).
        $this->assertSame('12.35', $this->panggilAngkaUntukCsv(12.345));
    }

    public function testAngkaNegatifTetapDidukung()
    {
        $this->assertSame('-5.25', $this->panggilAngkaUntukCsv(-5.25));
    }

    /**
     * null & string placeholder '-' (dipakai di tempat lain di codebase
     * untuk "belum ada data") HARUS jadi string KOSONG di sel CSV — BUKAN
     * "0.00" (supaya gampang dibedakan dari data asli yang kebetulan
     * bernilai 0, lihat docblock method aslinya).
     */
    public function testNullMenjadiStringKosongBukanNolKoma()
    {
        $this->assertSame('', $this->panggilAngkaUntukCsv(null));
    }

    public function testStripPlaceholderMenjadiStringKosong()
    {
        $this->assertSame('', $this->panggilAngkaUntukCsv('-'));
    }

    public function testAngkaBernilaiNolTetapDitampilkanBukanKosong()
    {
        // Beda dari test null/placeholder di atas: 0 SUNGGUHAN (bukan
        // "tidak ada data") harus tetap tampil "0.00", TIDAK ikut
        // dianggap kosong.
        $this->assertSame('0.00', $this->panggilAngkaUntukCsv(0));
        $this->assertNotSame('', $this->panggilAngkaUntukCsv(0));
    }

    public function testStringAngkaIkutDiformat()
    {
        // MonitoringUdara/agregat kadang mengembalikan angka sebagai
        // string (hasil query mysql) — method harus tetap bisa cast ke
        // float dengan benar, bukan cuma menerima tipe float/int murni.
        $this->assertSame('42.10', $this->panggilAngkaUntukCsv('42.1'));
    }
}
