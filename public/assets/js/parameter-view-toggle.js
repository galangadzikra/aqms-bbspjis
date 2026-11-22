/**
 * public/assets/js/parameter-view-toggle.js
 * ---------------------------------------------------------------------
 * Tombol "refresh" (ikon arrows-rotate) membalik ke-6 kartu parameter
 * dashboard — animasi flip 3D per kartu (CSS, app.css bagian "PARAMETER
 * FLIP CARD"), sisi belakang nampilin grafik. File ini CUMA toggle 1
 * class (`is-flipped`) di elemen root — animasi & SVG sudah dihitung di
 * CSS/Blade, tidak ada manipulasi DOM per-kartu di sini (agents.md §2).
 *
 * Dipasang di layout.public & layout.admin, berlaku otomatis di
 * Dashboard Public maupun Admin lewat komponen yang sama:
 *   - components/dashboard/summary-bar.blade.php (tombol, [data-view-toggle])
 *   - components/dashboard/parameter-view.blade.php (root [data-parameter-view])
 *   - components/dashboard/parameter-flip-card.blade.php (6 kartu)
 */
(function () {
  'use strict';

  var toggleButtons = document.querySelectorAll('[data-view-toggle]');
  if (!toggleButtons.length) {
    return; // Halaman ini tidak punya tombol switch — aman, tidak ada yang perlu dipasang.
  }

  function setFlipped(isFlipped) {
    document.querySelectorAll('[data-parameter-view]').forEach(function (root) {
      root.classList.toggle('is-flipped', isFlipped);
    });

    toggleButtons.forEach(function (btn) {
      btn.setAttribute('aria-pressed', isFlipped ? 'true' : 'false');
      btn.title = isFlipped ? 'Balik kartu (lihat angka)' : 'Balik kartu (lihat grafik)';
    });
  }

  toggleButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var isFlipped = btn.getAttribute('aria-pressed') === 'true';
      setFlipped(!isFlipped);
    });
  });
})();
