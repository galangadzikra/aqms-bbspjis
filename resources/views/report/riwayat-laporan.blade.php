{{--
    report/riwayat-laporan.blade.php
    ------------------------------------------------------------------
    Riwayat Laporan — GET /riwayat-laporan (design.md §3, §8; agents.md §8).
    header--compact, footer-admin (dengan link). Breadcrumb sengaja
    dihapus dari halaman ini (beda dari Pengaturan Laporan) supaya lebih
    clean — design.md §6 belum disinkronkan (agents.md §10). <title>/<h1>
    disamakan jadi "History" mengikuti label nav compact.

    $reports = data ASLI dari `laporan_monitoring` (Admin\LaporanController
    @riwayat), bukan dummy. Pagination pakai components/report/pagination.blade.php
    disambungkan ke LengthAwarePaginator asli — $currentPage/$totalPages/
    $totalItems SEMUA dari paginator, BUKAN dihitung ulang dari $reports
    (yang cuma isi 1 halaman/maks 10 baris, bukan total keseluruhan).
--}}
@extends('layout.admin')

@section('title', 'History')

@section('content')
    <h1 class="section-title">History</h1>

    @include('components.report.filter-panel', [
        'searchValue' => request('cari'),
        'rangeValue' => request('rentang', 'hari-ini'),
        'yearValue' => request('tahun'),
        'monthValue' => request('bulan'),
        'availableYears' => $availableYears ?? [],
    ])

    @include('components.report.report-table', ['reports' => $reports])

    @include('components.report.pagination', [
        'currentPage' => $currentPage ?? 1,
        'totalPages' => $totalPages ?? 1,
        'totalItems' => $totalItems ?? count($reports),
    ])
@endsection
