{{--
    components/report/icon-action-button.blade.php
    ------------------------------------------------------------------
    Tombol ikon kecil generik untuk aksi lihat/unduh/edit/hapus di tabel
    (design.md §8.3). Warna dibedakan per tipe lewat CSS
    (.icon-action-button--{view|download|edit|delete}, lihat app.css).

    Prop opsional `target` — dipakai buat aksi unduh supaya kebuka di tab
    baru (efek "pop up", permintaan langsung Mitchel) tanpa ninggalin
    halaman Riwayat Laporan yang lagi dibuka.

    Prop opsional `as` — 'link' (default, render <a>) atau 'button'
    (render <button type="submit">, dipakai untuk aksi Hapus yang harus
    submit <form method="POST"> pembungkusnya, bukan navigasi ke href).

    UPDATE (permintaan langsung Mitchel): tipe 'edit' & 'delete'
    ditambahkan (sebelumnya cuma 'view' & 'download') — dipakai di
    components/report/report-table.blade.php (Riwayat Laporan/History).
    Aksi Hapus pakai `data-confirm-delete` (bukan `data-confirm-download`)
    supaya popup konfirmasinya beda teks — lihat
    components/report/confirm-dialog.blade.php &
    public/assets/js/confirm-download.js (SATU dialog & JS dipakai ulang
    untuk unduh maupun hapus, tinggal atribut data-confirm-* yang beda).

    Pemakaian (link, tipe view/download):
        @@include('components.report.icon-action-button', [
            'type' => 'view', 'icon' => 'eye', 'href' => route('report.preview', $laporan->id), 'label' => 'Lihat laporan',
        ])
        @@include('components.report.icon-action-button', [
            'type' => 'download', 'icon' => 'download', 'href' => route('report.pdf', $laporan->id),
            'label' => 'Unduh laporan', 'target' => '_blank',
        ])

    Pemakaian (link, tipe edit):
        @@include('components.report.icon-action-button', [
            'type' => 'edit', 'icon' => 'pencil', 'href' => route('report.edit', $laporan->id), 'label' => 'Edit laporan',
        ])

    Pemakaian (button, tipe delete — WAJIB dibungkus <form method="POST"> di pemanggil):
        @@include('components.report.icon-action-button', [
            'type' => 'delete', 'icon' => 'trash-2', 'as' => 'button', 'label' => 'Hapus laporan',
        ])
--}}
@php
    $type = $type ?? 'view';
    $as = $as ?? 'link';
@endphp
@if($as === 'button')
    <button type="submit"
            class="icon-action-button icon-action-button--{{ $type }}"
            title="{{ $label ?? '' }}"
            aria-label="{{ $label ?? '' }}"
            @if($type === 'delete') data-confirm-delete data-confirm-title="Hapus Laporan?" data-confirm-message="{{ $label ?? 'Laporan ini akan dihapus secara permanen.' }}" @endif>
        @include('components.ico.icon', ['name' => $icon ?? 'eye', 'size' => 16])
    </button>
@else
    <a href="{{ $href ?? '#' }}" @if(!empty($target)) target="{{ $target }}" rel="noopener" @endif class="icon-action-button icon-action-button--{{ $type }}" title="{{ $label ?? '' }}" aria-label="{{ $label ?? '' }}" @if($type === 'download') data-confirm-download data-confirm-message="{{ $label ?? 'Unduh laporan ini sebagai PDF?' }}" @endif>
        @include('components.ico.icon', ['name' => $icon ?? 'eye', 'size' => 16])
    </a>
@endif
