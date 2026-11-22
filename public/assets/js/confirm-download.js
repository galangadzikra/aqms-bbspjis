/**
 * public/assets/js/confirm-download.js
 * ---------------------------------------------------------------------
 * Popup konfirmasi "Ya/Tidak" — dipakai untuk konfirmasi unduh PDF &
 * Hapus Laporan. Vanilla JS, tanpa Vue/React (agents.md §2). Dipasang
 * global lewat layout.admin & layout.print-preview.
 *
 * Elemen pemicu ditandai salah satu (lihat components/report/confirm-dialog.blade.php):
 *   - `data-confirm-download` — judul & teks tombol default "Unduh PDF".
 *   - `data-confirm-delete`   — judul & teks tombol default "Hapus".
 * Keduanya boleh dioverride lewat `data-confirm-title`/`data-confirm-message`.
 *
 * <a>: setelah "Ya", navigasi ke href asli (hormati target="_blank").
 * <button type="submit"> di <form>: setelah "Ya", submit form itu (kirim
 * name/value tombol yang diklik) — jalur yang dipakai aksi Hapus.
 */
(function () {
  'use strict';

  var dialog = document.getElementById('confirm-dialog');
  if (!dialog) {
    return; // Layout ini tidak menyertakan confirm-dialog — aman, tidak ada yang perlu dipasang.
  }

  var titleEl = document.getElementById('confirm-dialog-title');
  var messageEl = document.getElementById('confirm-dialog-message');
  var acceptBtn = dialog.querySelector('[data-confirm-accept]');
  var cancelEls = dialog.querySelectorAll('[data-confirm-cancel]');
  var pendingTrigger = null;

  var DEFAULTS = {
    download: {
      title: 'Unduh Laporan PDF?',
      message: 'Berkas PDF akan diunduh ke perangkat Anda.',
      accept: 'Ya, Unduh',
    },
    delete: {
      title: 'Hapus Laporan?',
      message: 'Laporan ini akan dihapus secara permanen.',
      accept: 'Ya, Hapus',
    },
  };

  function openDialog(trigger, kind) {
    pendingTrigger = trigger;
    var defaults = DEFAULTS[kind] || DEFAULTS.download;
    titleEl.textContent = trigger.getAttribute('data-confirm-title') || defaults.title;
    messageEl.textContent = trigger.getAttribute('data-confirm-message') || defaults.message;
    acceptBtn.textContent = defaults.accept;
    dialog.hidden = false;
    dialog.setAttribute('aria-hidden', 'false');
    acceptBtn.focus();
  }

  function closeDialog() {
    dialog.hidden = true;
    dialog.setAttribute('aria-hidden', 'true');
    pendingTrigger = null;
  }

  function removeRowAndNotify(form, message) {
    var row = form.closest('tr');
    if (row) {
      row.remove();
    }
    showToast(message, 'success');
  }

  function showToastError(message) {
    showToast(message, 'error');
  }

  /**
   * Notifikasi ringan (dipakai untuk hasil AJAX yang TIDAK reload
   * halaman, jadi flash-banner server-side -- yang butuh reload untuk
   * muncul -- tidak bisa dipakai di sini). Meniru gaya visual
   * .flash-banner (components/layout/flash-banner.blade.php, app.css)
   * supaya konsisten, cuma dibuat lewat JS & auto-hilang sendiri.
   */
  function showToast(message, kind) {
    var el = document.createElement('div');
    el.className = 'flash-banner flash-banner--' + (kind === 'error' ? 'error' : 'success') + ' flash-banner--toast';
    el.innerHTML =
      '<span>' + message.replace(/</g, '&lt;') + '</span>' +
      '<button type="button" class="flash-banner__close" aria-label="Tutup notifikasi">&times;</button>';

    document.body.appendChild(el);

    var hideTimer = setTimeout(function () { el.remove(); }, 4000);
    el.querySelector('.flash-banner__close').addEventListener('click', function () {
      clearTimeout(hideTimer);
      el.remove();
    });
  }

  function proceedWithTrigger(trigger) {
    if (!trigger) return;

    var form = trigger.closest('form');

    // UI FIX (permintaan langsung Mitchel: "setelah hapus & confirm,
    // jangan page refresh, cukup notifnya ada"): form dengan
    // @method('DELETE') (lihat components/report/report-table.blade.php)
    // dikirim lewat fetch(), BUKAN form.submit() biasa -- supaya tidak
    // ada reload. Baris tabelnya dihapus dari DOM + toast ditampilkan
    // begitu server konfirmasi sukses. Form method DELETE lain di masa
    // depan otomatis ikut jalur ini juga (tidak hardcode ke 1 form
    // spesifik) -- kalau butuh fallback reload (mis. endpoint yang
    // sengaja tidak dibuat AJAX-aware), tambah `data-confirm-no-ajax`
    // di form-nya untuk skip jalur ini.
    var methodInput = form ? form.querySelector('input[name="_method"]') : null;
    var isAjaxDelete = form && methodInput && methodInput.value.toUpperCase() === 'DELETE' && !form.hasAttribute('data-confirm-no-ajax');

    if (isAjaxDelete) {
      var csrfInput = form.querySelector('input[name="_token"]');
      fetch(form.action, {
        method: 'POST', // Laravel method-spoofing: _method=DELETE dikirim di body, request HTTP-nya tetap POST
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': csrfInput ? csrfInput.value : '',
          'Accept': 'application/json',
        },
        body: new FormData(form),
      })
        .then(function (response) {
          if (!response.ok) throw new Error('Gagal menghapus laporan (' + response.status + ').');
          return response.json();
        })
        .then(function (data) {
          removeRowAndNotify(form, data.message || 'Laporan berhasil dihapus.');
        })
        .catch(function () {
          showToastError('Gagal menghapus laporan. Silakan coba lagi.');
        });
      return;
    }

    // Tombol submit di dalam form -> submit form itu (tetap bawa name/value tombol).
    if (form && trigger.tagName === 'BUTTON') {
      // Pastikan name/value tombol yang diklik ikut terkirim meski kita
      // men-submit form lewat JS (bukan klik native).
      if (trigger.name) {
        var hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = trigger.name;
        hidden.value = trigger.value;
        form.appendChild(hidden);
      }

      // BUG FIX (Auditor klik "Unduh PDF" -> ke-submit ke report.store,
      // kena middleware cegah.auditor, 403): tombol Preview/Export PDF
      // Auditor pakai `formaction` (lihat report-form.blade.php) supaya
      // submit form yang SAMA diarahkan ke route berbeda
      // (report.preview-adhoc/report.pdf-adhoc) daripada action default
      // form (report.store/report.update). Klik native browser otomatis
      // menghormati `formaction`, TAPI form.submit() lewat JavaScript
      // TIDAK PERNAH baca atribut itu — SEBELUMNYA cuma `formTarget` yang
      // disalin ke sini, `formAction` tidak, jadi form selalu ke-submit
      // ke action default-nya walau tombolnya menunjuk ke route lain.
      // Disalin manual di sini, dan DIKEMBALIKAN lagi setelah submit
      // supaya tombol lain di form yang sama (mis. "Simpan Laporan",
      // yang tidak reload halaman karena target="_blank") tidak ikut
      // terbawa action milik tombol unduh ini kalau diklik berikutnya.
      var originalAction = form.action;
      var originalTarget = form.target;
      if (trigger.hasAttribute('formaction')) {
        form.action = trigger.getAttribute('formaction');
      }
      if (trigger.formTarget) {
        form.target = trigger.formTarget;
      }

      form.submit();

      form.action = originalAction;
      form.target = originalTarget;
      return;
    }

    // Link biasa (<a href="...">) -> ikuti href aslinya, hormati target.
    var href = trigger.getAttribute('href');
    if (href) {
      if (trigger.target === '_blank') {
        window.open(href, '_blank', 'noopener');
      } else {
        window.location.href = href;
      }
    }
  }

  document.addEventListener('click', function (event) {
    var deleteTrigger = event.target.closest('[data-confirm-delete]');
    var downloadTrigger = event.target.closest('[data-confirm-download]');
    var trigger = deleteTrigger || downloadTrigger;
    if (!trigger) return;

    event.preventDefault();
    openDialog(trigger, deleteTrigger ? 'delete' : 'download');
  });

  acceptBtn.addEventListener('click', function () {
    var trigger = pendingTrigger;
    closeDialog();
    proceedWithTrigger(trigger);
  });

  cancelEls.forEach(function (el) {
    el.addEventListener('click', closeDialog);
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && !dialog.hidden) {
      closeDialog();
    }
  });
})();
