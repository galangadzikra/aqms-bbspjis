{{--
    components/layout/footer.blade.php
    ------------------------------------------------------------------
    Footer standar — dipakai di Dashboard Public & Dashboard Administrator
    (design.md §6). Teks copyright ditarik dari footer-copyright.blade.php
    (satu sumber, lihat file itu) supaya semua footer di aplikasi ini
    ISINYA SELALU SAMA tanpa perlu diketik ulang di banyak tempat.

    Pemakaian:
        @@include('components.layout.footer')
--}}
<footer class="app-footer">
    @include('components.layout.footer-copyright')
</footer>
