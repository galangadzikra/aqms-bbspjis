{{--
    components/layout/flash-banner.blade.php
    ------------------------------------------------------------------
    Banner notifikasi sukses/gagal dari flash session Laravel —
    session('status') (hijau) & session('error') (merah). Ditambahkan
    karena banyak aksi Admin (Simpan/Hapus/Export PDF) sudah nge-flash
    pesan tapi tidak ada yang menampilkannya — user klik tombol, ke-
    redirect, tidak tahu hasilnya, kelihatan seperti tombol "tidak
    berfungsi" padahal jalan (permintaan Mitchel: "semua tombol
    pastikan berfungsi tanpa error").

    Sengaja ringan (CSS-only, tanpa auto-hide/animasi) — ditutup manual
    lewat tombol ×. Sudah di-include sekali di layout.admin, tidak perlu
    ditaruh manual di tiap halaman.

    Pemakaian di controller:
        return redirect()->route(...)->with('status', 'Data berhasil disimpan.');
        return redirect()->route(...)->with('error', 'Gagal menyimpan data.');
--}}
@if(session('status') || session('error'))
    <div class="flash-banner {{ session('error') ? 'flash-banner--error' : 'flash-banner--success' }}">
        @include('components.ico.icon', ['name' => session('error') ? 'alert-circle' : 'check', 'size' => 18])
        <span>{{ session('error') ?: session('status') }}</span>
        <button type="button" class="flash-banner__close" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi">&times;</button>
    </div>
@endif
