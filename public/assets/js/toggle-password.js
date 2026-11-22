/**
 * toggle-password.js
 * ----------------------------------------------------------------------
 * Toggle show/hide password (ikon mata) di form login Admin -- lihat
 * components/auth/login-card.blade.php.
 *
 * Cara pasang di HTML: tombol <button data-toggle-password-target="ID">
 * -- ID itu merujuk ke atribut `id` input password yang mau di-toggle.
 * Dibuat generik (bukan hardcode #password) supaya field password lain
 * di halaman lain (mis. form ganti password) tinggal pakai atribut yang
 * sama, tanpa perlu JS baru.
 */
(function () {
    'use strict';

    function initTogglePassword(button) {
        var targetId = button.getAttribute('data-toggle-password-target');
        var input = targetId ? document.getElementById(targetId) : null;

        if (!input) {
            return;
        }

        button.addEventListener('click', function () {
            var sedangTampil = input.type === 'text';

            // Balik: kalau sekarang teks -> jadi password (bulat-bulat),
            // kalau sekarang password -> jadi teks (kelihatan).
            input.type = sedangTampil ? 'password' : 'text';

            button.classList.toggle('is-visible', !sedangTampil);
            button.setAttribute('aria-pressed', String(!sedangTampil));
            button.setAttribute(
                'aria-label',
                sedangTampil ? 'Tampilkan password' : 'Sembunyikan password'
            );

            // Fokus balik ke input setelah toggle, supaya user bisa
            // lanjut ngetik tanpa perlu klik input lagi.
            input.focus();

            // Kursor taruh di akhir teks (bukan balik ke awal) -- UX
            // kecil supaya tidak mengganggu posisi ngetik user.
            var posisiAkhir = input.value.length;
            input.setSelectionRange(posisiAkhir, posisiAkhir);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var tombolToggle = document.querySelectorAll('[data-toggle-password-target]');
        tombolToggle.forEach(initTogglePassword);
    });
})();