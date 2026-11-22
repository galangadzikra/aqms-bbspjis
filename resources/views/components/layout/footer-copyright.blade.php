{{--
    components/layout/footer-copyright.blade.php
    ------------------------------------------------------------------
    SATU sumber teks copyright untuk SEMUA footer di aplikasi ini
    (footer.blade.php & footer-admin.blade.php sama-sama meng-@@include
    partial ini). Kalau tahun/nama instansi berubah, cukup edit di SINI
    SAJA — otomatis kepakai di seluruh halaman, tidak perlu ganti satu-satu.
--}}
<p class="app-footer__text">
    &copy; {{ date('Y') }} Balai Besar Standardisasi dan Pelayanan Jasa Industri Selulosa
    &mdash; Kementerian Perindustrian Republik Indonesia
</p>
