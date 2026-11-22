/**
 * public/assets/js/searchable-select.js
 * ---------------------------------------------------------------------
 * Dropdown pencarian kustom untuk Nama Perusahaan & Nama PPC — panel
 * muncul di bawah input (bukan <datalist> bawaan browser yang polos &
 * posisinya tidak bisa diatur). Vanilla JS, tanpa library combobox
 * (agents.md §2).
 *
 * Dipasang sekali di layout.admin, berlaku di semua [data-searchable-select]
 * (components/report/searchable-input.blade.php) — Nama Perusahaan,
 * Nama PPC 1, Nama PPC 2 di Pengaturan Laporan.
 *
 * Perilaku: fokus -> tampilkan semua opsi (tanpa ngetik TIDAK mengosongkan
 * ID yang sudah terisi, penting untuk form Edit). Ketik -> filter
 * substring (juga mengosongkan hidden ID). Klik opsi -> isi input +
 * hidden ID field + trigger event 'input' asli (report-form-preview.js
 * ikut update). Klik luar/Escape -> tutup. Panah+Enter -> navigasi tanpa mouse.
 *
 * Tiap opsi punya `data-id` (ID asli database) disalin ke hidden input
 * `{name}_id` begitu dipilih — controller cari pakai ID ini, BUKAN
 * kecocokan teks persis (dulu rawan gagal karena spasi/beda kapitalisasi).
 *
 * Flag `isSelecting`: mencegah event 'input' hasil selectOption() ikut
 * kedengaran oleh listener 'input' milik file ini sendiri (yang
 * mendeteksi ketikan manual) — tanpa ini, panel yang baru ditutup
 * langsung terbuka lagi begitu satu opsi dipilih (bug lama: dropdown
 * kedobel).
 */
(function () {
  'use strict';

  var wrappers = document.querySelectorAll('[data-searchable-select]');
  if (!wrappers.length) {
    return; // Halaman ini tidak punya searchable-select — aman, tidak ada yang perlu dipasang.
  }

  wrappers.forEach(function (wrapper) {
    var input = wrapper.querySelector('[data-searchable-select-input]');
    var hidden = wrapper.querySelector('[data-searchable-select-hidden]');
    var panel = wrapper.querySelector('[data-searchable-select-panel]');
    var emptyItem = wrapper.querySelector('[data-searchable-select-empty]');
    if (!input || !panel) return;

    var options = Array.prototype.slice.call(panel.querySelectorAll('.searchable-select__option'));
    var activeIndex = -1;
    // true SELAMA selectOption() berjalan — lihat BUG FIX di atas.
    var isSelecting = false;

    function visibleOptions() {
      return options.filter(function (opt) { return !opt.hidden; });
    }

    function clearActive() {
      options.forEach(function (opt) { opt.classList.remove('is-active'); });
      activeIndex = -1;
    }

    function setActive(index) {
      var visible = visibleOptions();
      if (!visible.length) return;
      clearActive();
      activeIndex = Math.max(0, Math.min(index, visible.length - 1));
      visible[activeIndex].classList.add('is-active');
      visible[activeIndex].scrollIntoView({ block: 'nearest' });
    }

    function openPanel() {
      panel.hidden = false;
      input.setAttribute('aria-expanded', 'true');
    }

    function closePanel() {
      panel.hidden = true;
      input.setAttribute('aria-expanded', 'false');
      clearActive();
    }

    function filterOptions() {
      var query = input.value.trim().toLowerCase();
      var anyVisible = false;

      options.forEach(function (opt) {
        var matches = query === '' || opt.textContent.toLowerCase().indexOf(query) !== -1;
        opt.hidden = !matches;
        if (matches) anyVisible = true;
      });

      if (emptyItem) {
        emptyItem.hidden = anyVisible;
      }

      clearActive();
    }

    function selectOption(option) {
      isSelecting = true;
      input.value = option.getAttribute('data-value') || option.textContent;
      // Hidden ID diisi DULUAN (sebelum dispatchEvent) sekarang aman —
      // listener 'input' di bawah tidak lagi mengosongkannya balik,
      // karena melihat isSelecting=true dan langsung berhenti (lihat
      // BUG FIX di atas). Urutan wipe-lalu-refill yang rapuh sebelumnya
      // sudah tidak diperlukan lagi.
      if (hidden) hidden.value = option.getAttribute('data-id') || '';
      closePanel();
      // Trigger event 'input' asli supaya listener lain (report-form-preview.js,
      // live preview panel kanan) tetap jalan seperti kalau user ngetik manual.
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.focus();
      isSelecting = false;
    }

    input.addEventListener('focus', function () {
      filterOptions();
      openPanel();
    });

    // Ketik manual (BUKAN hasil selectOption di atas) -> anggap pilihan
    // lama sudah tidak berlaku lagi, kosongkan hidden ID-nya. Sengaja
    // dipasang TERPISAH dari listener 'focus' supaya fokus doang (tanpa
    // ngetik apa-apa) tidak ikut menghapus ID yang sudah benar terisi
    // (penting untuk form Edit yang pre-fill dari data asli).
    // BUG FIX (Mitchel: "setelah hapus [teks di kolom] harus klik luar
    // dulu baru klik kolom lagi baru mau muncul"): SEBELUMNYA listener
    // ini cuma panggil filterOptions() — kalau panel LAGI TERTUTUP saat
    // user mulai ngetik/menghapus (paling sering terjadi PERSIS setelah
    // selectOption() menutup panel & tetap fokus di input), filter
    // opsinya jalan tapi panelnya sendiri tidak pernah dibuka lagi,
    // sampai user blur lalu fokus ulang (memicu listener 'focus' di
    // bawah yang memang manggil openPanel()). Sekarang openPanel() ikut
    // dipanggil di sini juga, supaya tiap kali user ngetik/menghapus,
    // panel PASTI kelihatan tanpa perlu klik keluar-masuk lagi.
    input.addEventListener('input', function () {
      // BUG FIX (dropdown kedobel — lihat catatan lengkap di atas file
      // ini): event 'input' ini juga ikut terpicu oleh dispatchEvent()
      // di dalam selectOption() sendiri (bukan cuma ketikan manual asli
      // dari user) — kalau isSelecting true, berarti ini BUKAN ketikan
      // manual, jadi jangan buka ulang panel/hapus ID yang baru saja
      // benar-benar dipilih.
      if (isSelecting) return;
      if (hidden) hidden.value = '';
      filterOptions();
      openPanel();
    });

    input.addEventListener('keydown', function (event) {
      var visible = visibleOptions();

      if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (panel.hidden) { openPanel(); return; }
        setActive(activeIndex + 1);
      } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (!panel.hidden) setActive(activeIndex - 1);
      } else if (event.key === 'Enter') {
        if (!panel.hidden && activeIndex > -1 && visible[activeIndex]) {
          event.preventDefault();
          selectOption(visible[activeIndex]);
        }
      } else if (event.key === 'Escape') {
        closePanel();
      }
    });

    options.forEach(function (option) {
      option.addEventListener('mousedown', function (event) {
        // mousedown (bukan click) supaya sempat jalan SEBELUM input
        // kehilangan fokus (blur) menutup panel duluan.
        event.preventDefault();
        selectOption(option);
      });
    });

    document.addEventListener('click', function (event) {
      if (!wrapper.contains(event.target)) {
        closePanel();
      }
    });
  });
})();
