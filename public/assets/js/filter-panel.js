/**
 * public/assets/js/filter-panel.js
 * ---------------------------------------------------------------------
 * Dropdown "Rentang Waktu" (components/report/filter-panel.blade.php)
 * auto-submit form begitu opsi diganti — tidak perlu klik tombol
 * (tombol "Terapkan Filter" sudah dihapus dari component itu).
 *
 * Kolom pencarian JUGA auto-submit (bukan cuma lewat Enter), TAPI
 * di-debounce ~500ms sejak ketikan terakhir supaya tidak reload tiap 1
 * huruf. Filter tanggal ikut ke-submit bersamaan (satu <form> yang sama).
 *
 * Dropdown "Tahun" (muncul saat rentang = "Tahun Tertentu") juga auto-
 * submit lewat atribut yang sama (data-filter-panel-auto-submit) — pakai
 * querySelectorAll (bukan querySelector) supaya KEDUA dropdown (Rentang
 * Waktu & Tahun) ke-pasang listenernya.
 *
 * Dipasang sekali di layout.admin, aman di-load di semua halaman admin
 * (otomatis tidak ngapa-ngapain kalau [data-filter-panel-form] tidak ada).
 */
(function () {
  'use strict';

  var DEBOUNCE_MS = 500;

  var forms = document.querySelectorAll('[data-filter-panel-form]');
  if (!forms.length) {
    return; // Halaman ini tidak punya filter-panel — aman, tidak ada yang perlu dipasang.
  }

  forms.forEach(function (form) {
    // FITUR BARU (filter tahun, lihat catatan di filter-panel.blade.php):
    // SEBELUMNYA cuma 1 select auto-submit per form (dropdown "Rentang
    // Waktu"), jadi querySelector (ambil elemen PERTAMA saja) sudah
    // cukup. Sekarang dropdown "Tahun" bisa ikut muncul berdampingan --
    // diganti querySelectorAll supaya SEMUA select auto-submit di form
    // ini ikut ke-pasang listener-nya, bukan cuma yang pertama ketemu.
    var autoSubmitSelects = form.querySelectorAll('[data-filter-panel-auto-submit]');
    autoSubmitSelects.forEach(function (select) {
      select.addEventListener('change', function () {
        form.submit();
      });
    });

    var searchInput = form.querySelector('input[name="cari"]');
    if (searchInput) {
      var debounceTimer = null;

      searchInput.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function () {
          form.submit();
        }, DEBOUNCE_MS);
      });

      // UX: reload akibat submit di atas normalnya bikin fokus & posisi
      // kursor di kolom pencarian hilang (browser render ulang halaman
      // dari server) — supaya alur ngetik tidak terasa mengganggu,
      // begitu halaman ini dimuat ulang & kolom pencarian ternyata ada
      // isinya (berarti barusan dipakai), fokus & kursor dikembalikan ke
      // akhir teks secara otomatis.
      if (searchInput.value) {
        searchInput.focus();
        var akhirTeks = searchInput.value.length;
        searchInput.setSelectionRange(akhirTeks, akhirTeks);
      }
    }
  });
})();
