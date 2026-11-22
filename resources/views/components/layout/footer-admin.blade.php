{{--
    components/layout/footer-admin.blade.php
    ------------------------------------------------------------------
    Footer varian Administrator (Riwayat Laporan, Pengaturan Laporan) —
    design.md §6. Teks copyright SAMA PERSIS dengan footer.blade.php
    karena keduanya meng-@@include footer-copyright.blade.php yang sama,
    ditambah baris link Privacy Policy / Terms of Service / Technical
    Support yang cuma ada di varian admin ini.

    Pemakaian:
        @@include('components.layout.footer-admin')
--}}
<footer class="app-footer">
    @include('components.layout.footer-copyright')
    <div class="app-footer__links">
        <a href="#">Privacy Policy</a>
        <a href="#">Terms of Service</a>
        <a href="#">Technical Support</a>
    </div>
</footer>
