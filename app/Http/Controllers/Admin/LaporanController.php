<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LaporanMonitoring;
use App\Models\MasterLokasiMonitoring;
use App\Models\MstPpc;
use App\Models\TbCustomer;
use App\Services\LaporanTampilanService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

// Request-handling untuk laporan (query filter, validasi form, redirect) — logic tampilan/CSV ada di App\Services\LaporanTampilanService.
class LaporanController extends Controller
{
    /** @var LaporanTampilanService */
    private $tampilan;

    public function __construct(LaporanTampilanService $tampilan)
    {
        $this->tampilan = $tampilan;
    }

    public function riwayat(Request $request)
    {
        $query = LaporanMonitoring::with(['customer', 'lokasi'])->orderByDesc('tanggal_pelaksanaan');

        // Cari coba di-parse sebagai tanggal dulu; kalau gagal, dianggap teks nama perusahaan.
        if ($cari = $request->input('cari')) {
            $tanggalDicari = null;
            try {
                $tanggalDicari = Carbon::parse($cari);
            } catch (\Throwable $e) {
                $tanggalDicari = null; // bukan format tanggal yang dikenali — anggap teks nama perusahaan
            }

            $query->where(function ($q) use ($cari, $tanggalDicari) {
                $q->whereHas('customer', function ($qc) use ($cari) {
                    $qc->where('nmcustomer', 'like', "%{$cari}%");
                });

                if ($tanggalDicari) {
                    $q->orWhereDate('tanggal_pelaksanaan', $tanggalDicari->toDateString());
                }
            });
        }

        // "Tahun Tertentu"/"Bulan Tertentu" jadi opsi di dropdown rentang yang sama (bukan filter terpisah) — lihat components/report/filter-panel.blade.php.
        $rentang = $request->input('rentang', 'hari-ini');
        switch ($rentang) {
            case 'hari-ini':
                $query->whereDate('tanggal_pelaksanaan', Carbon::today());
                break;
            case 'minggu-ini':
                $query->whereBetween('tanggal_pelaksanaan', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
                break;
            case 'bulan-ini':
                $query->whereMonth('tanggal_pelaksanaan', Carbon::now()->month)
                      ->whereYear('tanggal_pelaksanaan', Carbon::now()->year);
                break;
            case 'tahun-tertentu':
                // Default ke tahun berjalan kalau parameter "tahun" belum dipilih.
                $query->whereYear('tanggal_pelaksanaan', $request->input('tahun', Carbon::now()->year));
                break;
            case 'bulan-tertentu':
                // Sama seperti 'tahun-tertentu' — default ke bulan+tahun berjalan kalau belum dipilih.
                $query->whereMonth('tanggal_pelaksanaan', $request->input('bulan', Carbon::now()->month))
                      ->whereYear('tanggal_pelaksanaan', $request->input('tahun', Carbon::now()->year));
                break;
            case 'semua':
            default:
                break;
        }

        // paginate() argumen ke-3 "halaman" harus sama dengan nama parameter URL yang dipakai components/report/pagination.blade.php (bukan "page" bawaan Laravel).
        $paginated = $query->paginate(10, ['*'], 'halaman');

        // pagination.blade.php butuh currentPage & totalItems juga, bukan cuma totalPages.
        return view('report.riwayat-laporan', [
            'reports' => $this->tampilan->petakanBarisRiwayat($paginated->getCollection()),
            'currentPage' => $paginated->currentPage(),
            'totalPages' => $paginated->lastPage(),
            'totalItems' => $paginated->total(),
            'availableYears' => $this->tampilan->tahunTersedia(),
        ]);
    }

    public function create(Request $request)
    {
        // isAuditorLogin dikirim ke view supaya report-form.blade.php pilih set tombol yang benar untuk Auditor (bukan tombol Admin yang diblokir CegahAksesAuditor).
        $user = Auth::user();

        return view('report.pengaturan-laporan', [
            'previewRows' => $this->tampilan->dummyRows(),
            'companies' => $this->tampilan->daftarPerusahaan(),
            'ppcNames' => $this->tampilan->daftarPpc(),
            'isAuditorLogin' => $user && $user->isAuditor(),
        ]);
    }

    // Opsi dropdown Nama Perusahaan/PPC ada di LaporanTampilanService::daftarPerusahaan()/daftarPpc().
    public function store(Request $request)
    {
        $hasil = $this->resolveDataLaporan($request);
        if (!$hasil['ok']) {
            return $hasil['response'];
        }

        $laporan = LaporanMonitoring::create($hasil['data'] + [
            'tanggal_dibuat' => Carbon::today(),
        ]);

        $this->bustCacheDashboard();

        return $this->redirectSetelahAksi($request, $laporan, $hasil['customer'], 'disimpan');
    }

    // resolveDataLaporan() dipakai bersama store()/update() supaya aturan validasi konsisten di keduanya.
    public function update(Request $request, $id)
    {
        $laporan = LaporanMonitoring::findOrFail($id);

        $hasil = $this->resolveDataLaporan($request);
        if (!$hasil['ok']) {
            return $hasil['response'];
        }

        $laporan->update($hasil['data']);

        $this->bustCacheDashboard();

        return $this->redirectSetelahAksi($request, $laporan, $hasil['customer'], 'diperbarui');
    }

    // Buang cache 'dashboard:ringkasan' (key sama dengan MonitoringService) setelah store/update/destroy, supaya poll berikutnya langsung dapat data terbaru tanpa nunggu cache 30 detik habis.
    private function bustCacheDashboard(): void
    {
        Cache::forget('dashboard:ringkasan');
    }

    // Validasi form + resolusi relasi (customer, PPC 1/2, lokasi); dipakai bersama store()/update(). Return ['ok'=>true,'data'=>...,'customer'=>...] atau ['ok'=>false,'response'=>RedirectResponse].
    private function resolveDataLaporan(Request $request): array
    {
        $request->validate([
            'nama_perusahaan' => 'required|string',
            'tanggal_pelaksanaan' => 'required|date',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required',
            'lokasi_titik_sampling' => 'required|string',
            'titik_koordinat' => 'required|string',
            'titik_uji' => 'nullable|string',
            'nama_ppc_1' => 'required|string',
            'nama_ppc_2' => 'nullable|string',
        ]);

        // Cocokkan lewat hidden ID field dulu (bisa bedakan baris duplikat nama di tb_customer/mst_ppc); fallback ke cocokkan teks LOWER/TRIM kalau JS mati. MstPpc::visible() sengaja TIDAK dipakai di sini (cuma di dropdown pilihan) supaya edit laporan lama tetap valid walau PPC-nya belakangan di-hide.
        $customer = $request->filled('nama_perusahaan_id')
            ? TbCustomer::find($request->input('nama_perusahaan_id'))
            : null;
        if (!$customer) {
            $customer = TbCustomer::whereRaw('LOWER(TRIM(nmcustomer)) = ?', [
                mb_strtolower(trim($request->input('nama_perusahaan'))),
            ])->first();
        }
        if (!$customer) {
            return ['ok' => false, 'response' => back()
                ->withErrors(['nama_perusahaan' => 'Perusahaan "' . $request->input('nama_perusahaan') . '" tidak ditemukan. Pilih salah satu dari daftar yang tersedia.'])
                ->withInput()];
        }

        $ppc1 = $request->filled('nama_ppc_1_id')
            ? MstPpc::find($request->input('nama_ppc_1_id'))
            : null;
        if (!$ppc1) {
            $ppc1 = MstPpc::whereRaw('LOWER(TRIM(nama_ppc)) = ?', [
                mb_strtolower(trim($request->input('nama_ppc_1'))),
            ])->first();
        }
        if (!$ppc1) {
            return ['ok' => false, 'response' => back()
                ->withErrors(['nama_ppc_1' => 'PPC 1 "' . $request->input('nama_ppc_1') . '" tidak ditemukan. Pilih salah satu dari daftar yang tersedia.'])
                ->withInput()];
        }

        $ppc2 = null;
        if ($request->filled('nama_ppc_2')) {
            $ppc2 = $request->filled('nama_ppc_2_id')
                ? MstPpc::find($request->input('nama_ppc_2_id'))
                : null;
            if (!$ppc2) {
                $ppc2 = MstPpc::whereRaw('LOWER(TRIM(nama_ppc)) = ?', [
                    mb_strtolower(trim($request->input('nama_ppc_2'))),
                ])->first();
            }
            if (!$ppc2) {
                return ['ok' => false, 'response' => back()
                    ->withErrors(['nama_ppc_2' => 'PPC 2 "' . $request->input('nama_ppc_2') . '" tidak ditemukan. Pilih salah satu dari daftar yang tersedia, atau kosongkan.'])
                    ->withInput()];
            }

            // PPC 1 & PPC 2 tidak boleh orang yang sama (dibandingkan
            // lewat id_ppc yang sudah ter-resolve, konsisten dengan
            // pencocokan case-insensitive + trim di atas).
            if ($ppc1->id_ppc === $ppc2->id_ppc) {
                return ['ok' => false, 'response' => back()
                    ->withErrors(['nama_ppc_2' => 'PPC 2 tidak boleh orang yang sama dengan PPC 1.'])
                    ->withInput()];
            }
        }

        $lokasi = MasterLokasiMonitoring::firstOrCreate([
            'nama_lokasi' => $request->input('lokasi_titik_sampling'),
            'titik_koordinat' => $request->input('titik_koordinat'),
        ]);

        return [
            'ok' => true,
            'customer' => $customer,
            'data' => [
                'id_customer' => $customer->id_customer,
                'id_lokasi' => $lokasi->id,
                'titik_uji' => $request->input('titik_uji'),
                'id_ppc_1' => $ppc1->id_ppc,
                'id_ppc_2' => $ppc2 ? $ppc2->id_ppc : null,
                'tanggal_pelaksanaan' => $request->input('tanggal_pelaksanaan'),
                'jam_mulai' => $request->input('jam_mulai'),
                'jam_selesai' => $request->input('jam_selesai'),
            ],
        ];
    }

    // Redirect setelah simpan/update, tergantung tombol (aksi) yang ditekan user.
    private function redirectSetelahAksi(Request $request, LaporanMonitoring $laporan, TbCustomer $customer, string $kataKerja)
    {
        $aksi = $request->input('aksi', 'simpan');

        switch ($aksi) {
            case 'preview':
                return redirect()->route('report.preview', $laporan->id);

            case 'export':
                return redirect()->route('report.pdf', $laporan->id);

            case 'simpan':
            default:
                return redirect()->route('report.riwayat')
                    ->with('status', 'Laporan untuk ' . $customer->nmcustomer . ' berhasil ' . $kataKerja . '.');
        }
    }

    public function edit(Request $request, $id)
    {
        $laporan = LaporanMonitoring::with(['customer', 'lokasi', 'ppc1', 'ppc2'])->findOrFail($id);

        // formValuesUntukEdit() balikin flat array siap-pakai (bukan relasi Eloquent) supaya report-form.blade.php tidak perlu tahu struktur customer/lokasi/ppc1/ppc2.
        return view('report.pengaturan-laporan', [
            'laporan' => $laporan,
            'formValues' => $this->tampilan->formValuesUntukEdit($laporan),
            'previewRows' => $this->tampilan->dummyRows(),
            'companies' => $this->tampilan->daftarPerusahaan(),
            'ppcNames' => $this->tampilan->daftarPpc(),
        ]);
    }

    // Balikin JSON kalau request AJAX (baris tabel dihapus dari DOM tanpa reload); fallback redirect biasa kalau bukan AJAX.
    public function destroy(Request $request, $id)
    {
        $laporan = LaporanMonitoring::findOrFail($id);
        $namaPerusahaan = optional($laporan->customer)->nmcustomer ?? 'laporan ini';
        $laporan->delete();

        $this->bustCacheDashboard();

        $pesan = 'Laporan ' . $namaPerusahaan . ' berhasil dihapus.';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => $pesan]);
        }

        return redirect()
            ->route('report.riwayat')
            ->with('status', $pesan);
    }

    public function preview(Request $request, $id)
    {
        $laporan = LaporanMonitoring::with(['customer', 'lokasi', 'ppc1', 'ppc2', 'detail', 'statistik'])->findOrFail($id);

        // siapkanUntukTampilan() dipakai bareng preview()/generatePdf()/exportCsv() supaya ketiganya identik datanya.
        return view('report.preview-laporan', $this->tampilan->siapkanUntukTampilan($laporan));
    }

    public function generatePdf(Request $request, $id)
    {
        try {
            $laporan = LaporanMonitoring::with(['customer', 'lokasi', 'ppc1', 'ppc2', 'detail', 'statistik'])->findOrFail($id);

            $data = $this->tampilan->siapkanUntukTampilan($laporan);

            $pdf = \PDF::loadView('pdf.laporan-cetak', $data)->setPaper('a4', 'portrait');

            $namaFile = 'laporan-kualitas-udara-' . preg_replace('/[^A-Za-z0-9\-]+/', '-', $data['laporan']['nama_perusahaan']) . '-' . $id . '.pdf';

            return $pdf->download($namaFile);
        } catch (\Throwable $e) {
            \Log::error('Gagal membuat PDF laporan #' . $id . ': ' . $e->getMessage());

            return redirect()
                ->route('report.riwayat')
                ->with('error', 'Gagal membuat berkas PDF. Pastikan package barryvdh/laravel-dompdf sudah terpasang, lalu coba lagi.');
        }
    }

    // Pembuatan file CSV ada di LaporanTampilanService::unduhCsv(); try/catch di sini tetap di controller (keputusan HTTP-response, redirect + pesan error kalau gagal).
    public function exportCsv(Request $request, $id)
    {
        try {
            $laporan = LaporanMonitoring::with(['customer', 'lokasi', 'ppc1', 'ppc2', 'detail', 'statistik'])->findOrFail($id);

            return $this->tampilan->unduhCsv($laporan);
        } catch (\Throwable $e) {
            \Log::error('Gagal membuat CSV laporan #' . $id . ': ' . $e->getMessage());

            return redirect()
                ->route('report.riwayat')
                ->with('error', 'Gagal membuat berkas CSV. Coba lagi.');
        }
    }

    // Alur Auditor "Preview & Download tanpa simpan": buat baris LaporanMonitoring SEMENTARA dalam 1 DB transaction, render HTML/PDF SELAGI transaksi terbuka, lalu rollback di finally — tidak pernah ter-commit apa pun (termasuk master_lokasi_monitoring dari firstOrCreate() di resolveDataLaporan()). Return HARUS Response yang kontennya sudah jadi (render()/output() dipanggil sebelum rollback), bukan objek View/PDF lazy.
    public function previewAdHoc(Request $request)
    {
        DB::beginTransaction();
        try {
            $laporan = $this->buatLaporanSementara($request);
            if ($laporan instanceof \Illuminate\Http\RedirectResponse) {
                return $laporan;
            }

            $data = $this->tampilan->siapkanUntukTampilan($laporan);
            // isAdHoc menyembunyikan link "Unduh PDF" biasa di preview-laporan.blade.php (id baris sementara ini akan hilang setelah rollback).
            $data['isAdHoc'] = true;
            // requestDataUntukUnduh diteruskan ke view supaya tombol unduh di preview bisa submit ulang data yang sama ke report.pdf-adhoc (lihat layout/print-preview.blade.php & report/preview-laporan.blade.php).
            $data['requestDataUntukUnduh'] = $request->except('_token');
            $html = view('report.preview-laporan', $data)->render();

            return response($html);
        } finally {
            DB::rollBack();
        }
    }

    // Versi PDF dari previewAdHoc() (pola transaksi-lalu-rollback sama) — pakai ->output() (bukan ->download()) supaya rendering dipaksa selesai sebelum rollback.
    public function pdfAdHoc(Request $request)
    {
        DB::beginTransaction();
        try {
            $laporan = $this->buatLaporanSementara($request);
            if ($laporan instanceof \Illuminate\Http\RedirectResponse) {
                return $laporan;
            }

            $data = $this->tampilan->siapkanUntukTampilan($laporan);

            $pdf = \PDF::loadView('pdf.laporan-cetak', $data)->setPaper('a4', 'portrait');
            $namaFile = 'laporan-kualitas-udara-adhoc-' . preg_replace('/[^A-Za-z0-9\-]+/', '-', $data['laporan']['nama_perusahaan']) . '.pdf';
            $binary = $pdf->output();

            return response($binary, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $namaFile . '"',
            ]);
        } finally {
            DB::rollBack();
        }
    }

    // Validasi + buat baris LaporanMonitoring sementara; caller WAJIB bungkus dengan DB::beginTransaction()/rollBack() sendiri (method ini tidak mengurus transaksi).
    private function buatLaporanSementara(Request $request)
    {
        $hasil = $this->resolveDataLaporan($request);
        if (!$hasil['ok']) {
            return $hasil['response'];
        }

        return LaporanMonitoring::create($hasil['data'] + [
            'tanggal_dibuat' => Carbon::today(),
        ]);
    }
}
