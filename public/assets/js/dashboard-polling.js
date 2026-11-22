/**
 * dashboard-polling.js
 * ---------------------------------------------------------------------
 * - Update jam real-time di header ([data-realtime-clock]).
 * - Polling AJAX dashboard (Public & Admin), update tiap 1 menit
 *   (MENGGANTIKAN acuan "5-10 detik" di agents.md §2, belum
 *   disinkronkan manual). 60 detik PERTAMA sejak halaman dibuka
 *   polling cepat tiap 10 detik dulu (POLLING_CEPAT_MS/
 *   POLLING_CEPAT_DURASI_MS di startPolling()), baru settle normal.
 * - Reload PENUH halaman (window.location.reload()) tiap 10 menit,
 *   khusus di dashboard (RELOAD_PENUH_INTERVAL_MS).
 *
 * STATUS: sumber data SUDAH ASLI — endpoint /dashboard/poll &
 * /admin/poll (Guest/Admin\DashboardController@poll) baca dari
 * App\Services\MonitoringService (`tb_monitoring_udara01` sungguhan).
 *
 * `data-polling-endpoint` dipasang di WRAPPER yang membungkus
 * summary-bar + parameter-view + info-panel-grid sekaligus (elemen
 * `.dashboard-live` di dashboard-public/dashboard-admin.blade.php) —
 * BUKAN cuma di parameter-view — supaya summary-bar & info-panel
 * (SIBLING dari parameter-view, bukan child-nya) ikut ke-update juga.
 * Kalau target elemen ini salah lagi, gejalanya "data mati" padahal
 * endpoint sudah kirim datanya, cuma tidak ada kode yang menyentuh DOM-nya.
 *
 * SATU file ini dipakai BARENG oleh Dashboard Public & Admin (lihat
 * layout.public/layout.admin) — jangan bikin file polling terpisah.
 */
(function () {
    'use strict';

    var DAY_NAMES = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu'];
    var MONTH_NAMES = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    function pad(n) {
        return n < 10 ? '0' + n : '' + n;
    }

    function formatDateTime(date) {
        var hari = DAY_NAMES[date.getDay()];
        var tanggal = date.getDate();
        var bulan = MONTH_NAMES[date.getMonth()];
        var tahun = date.getFullYear();
        var jam = pad(date.getHours()) + ':' + pad(date.getMinutes()) + ':' + pad(date.getSeconds());
        return hari + ', ' + tanggal + ' ' + bulan + ' ' + tahun + ', ' + jam + ' WIB';
    }

    function tickClock() {
        var els = document.querySelectorAll('[data-realtime-clock]');
        if (!els.length) return;
        var now = new Date();
        els.forEach(function (el) {
            el.textContent = formatDateTime(now);
        });
    }

    /**
     * UI ADD (highlight update data): tandai satu elemen dengan efek
     * "berkedip" sebentar (lihat @keyframes value-flash di app.css §8)
     * supaya user sadar ada angka baru masuk. Reusable — dipakai untuk
     * kartu parameter, stat summary-bar, dan baris info-panel, bukan
     * cuma satu jenis elemen (SEBELUMNYA fungsi ini khusus kartu
     * parameter saja & memakai class parameter-card--flash yang
     * hardcode nama komponennya di nama class-nya sendiri).
     */
    function flashElement(el) {
        if (!el) return;
        // Reset dulu kalau animasi sebelumnya belum selesai, supaya
        // restart bersih (browser tidak "melompat" ke tengah animasi).
        el.classList.remove('value-flash');
        // Reflow paksa: memaksa browser membaca ulang style sebelum
        // class ditambahkan lagi, teknik standar biar @keyframes
        // benar-benar restart dari awal.
        void el.offsetWidth;
        el.classList.add('value-flash');
        el.addEventListener('animationend', function handler() {
            el.classList.remove('value-flash');
            el.removeEventListener('animationend', handler);
        });
    }

    /**
     * Ganti textContent sebuah elemen HANYA kalau isinya benar-benar
     * berubah, dan kembalikan apakah ada perubahan — dipakai bersama
     * oleh ketiga fungsi apply*Updates() di bawah supaya flash hanya
     * terpasang saat angkanya betulan baru (bukan setiap kali polling
     * berhasil, terlepas dari isinya berubah atau tidak).
     */
    function setTextIfChanged(el, newValue) {
        if (!el) return false;
        var value = newValue != null ? String(newValue) : '-';
        var changed = el.textContent.trim() !== value;
        if (changed) el.textContent = value;
        return changed;
    }

    /**
     * UPDATE (permintaan langsung Mitchel: dashboard live update tanpa
     * reload): sebelumnya SEMUA kartu di-flash setiap kali polling
     * berhasil, TANPA benar-benar mengganti angka yang ditampilkan (jadi
     * kartu "berkedip" padahal isinya statis, menyesatkan — kelihatan
     * seperti update padahal tidak ada yang berubah). Sekarang tiap
     * kartu (cocokkan lewat [data-param-index], lihat
     * components/dashboard/parameter-card.blade.php) benar-benar diganti
     * isinya (angka/satuan/MIN/RATA-RATA/MAKS/status/warna border) dari
     * payload JSON terbaru, dan flash HANYA dipasang di kartu yang
     * angkanya benar-benar berubah dari sebelumnya — supaya animasi
     * "berkedip" itu benar-benar berarti "ini yang baru saja berubah".
     */
    function applyParameterUpdates(rootEl, parameters) {
        if (!parameters || !parameters.length) return;

        parameters.forEach(function (param, index) {
            var card = rootEl.querySelector('.parameter-card[data-param-index="' + index + '"]');
            if (!card) return;

            var valueEl = card.querySelector('[data-role="value"]');
            var newValue = param.value != null ? String(param.value) : '-';
            var changed = setTextIfChanged(valueEl, newValue);

            var unitEl = card.querySelector('[data-role="unit"]');
            if (unitEl) unitEl.textContent = param.unit || '';

            ['min', 'avg', 'max'].forEach(function (key) {
                var el = card.querySelector('[data-role="' + key + '"]');
                if (el && param[key] != null) el.textContent = param[key];
            });

            // FIX (konsistensi dengan status-badge.blade.php): status
            // null/kosong dari server (device mati/tidak ada data,
            // lihat Guest|Admin\DashboardController::dashParameters())
            // HARUS jadi pill "-" netral (class "kosong"), BUKAN
            // diam-diam dianggap "normal" seperti sebelumnya — device
            // mati bukan berarti "kondisi udara normal".
            var status = param.status || 'kosong';
            card.className = card.className.replace(/parameter-card--\S+/g, '').trim();
            card.classList.add('parameter-card', 'parameter-card--' + status);

            var valueWrap = card.querySelector('.parameter-card__value');
            if (valueWrap) {
                valueWrap.classList.toggle('parameter-card__value--kritis', status === 'kritis');
            }

            var statusHolder = card.querySelector('[data-role="status"]');
            if (statusHolder) {
                if (status === 'kosong') {
                    statusHolder.innerHTML = '<span class="status-badge status-badge--kosong">-</span>';
                } else {
                    var labels = { normal: 'NORMAL', peringatan: 'PERINGATAN', kritis: 'KRITIS' };
                    statusHolder.innerHTML = '<span class="status-badge status-badge--' + status + '">' +
                        (labels[status] || 'NORMAL') + '</span>';
                }
            }

            if (changed) {
                flashElement(card);
            }
        });
    }

    /**
     * FIX (dashboard tidak ikut ter-refresh saat polling): ganti
     * "Jumlah Data Masuk" & "Terakhir Diperbarui" di summary-bar
     * (components/dashboard/summary-bar.blade.php, elemen
     * [data-role="total-data"] / [data-role="last-update"]) — SEBELUMNYA
     * elemen ini tidak pernah disentuh sama sekali oleh polling
     * (lihat catatan panjang di kepala file ini).
     */
    function applySummaryBarUpdates(rootEl, data) {
        var totalEl = rootEl.querySelector('[data-role="total-data"]');
        if (totalEl && setTextIfChanged(totalEl, data.totalData)) {
            flashElement(totalEl);
        }

        var lastUpdateEl = rootEl.querySelector('[data-role="last-update"]');
        if (lastUpdateEl && setTextIfChanged(lastUpdateEl, data.lastUpdate)) {
            flashElement(lastUpdateEl);
        }
    }

    /**
     * FIX (dashboard tidak ikut ter-refresh saat polling): ganti baris di
     * kedua info-panel ("Informasi Perangkat"/"Informasi Pemantauan",
     * components/dashboard/info-panel.blade.php) — SEBELUMNYA panel ini
     * cuma dirender sekali waktu halaman pertama dibuka lalu dibiarkan
     * (lihat catatan panjang di kepala file ini).
     *
     * Generik & reusable: cari SEMUA elemen [data-info-panel] di dalam
     * rootEl (saat ini ada 2 — infoPerangkat & infoPemantauan — tapi
     * kalau nanti ditambah panel baru cukup kasih `panelKey` yang sesuai
     * di Blade-nya, tidak perlu ubah JS ini), cocokkan `panelKey`-nya
     * dengan nama key array yang sama persis di payload JSON
     * (App\Services\MonitoringService::ringkasanDashboard()), lalu ganti
     * tiap baris lewat `data-row-index` (bukan cocok-cocokan teks
     * label, supaya tidak rapuh kalau labelnya diketik ulang).
     */
    function applyInfoPanelUpdates(rootEl, data) {
        var panels = rootEl.querySelectorAll('[data-info-panel]');

        panels.forEach(function (panelEl) {
            var panelKey = panelEl.getAttribute('data-info-panel');
            var rows = panelKey ? data[panelKey] : null;
            if (!rows || !rows.length) return;

            rows.forEach(function (row, index) {
                var rowEl = panelEl.querySelector('.info-panel__row[data-row-index="' + index + '"]');
                if (!rowEl) return;

                var valueEl = rowEl.querySelector('[data-role="value"]');
                var changed = setTextIfChanged(valueEl, row.value);

                // Baris dengan indikator live (mis. "Last Update") kirim
                // 'live'/'offline' dari server — dot cuma ada kalau baris
                // ini memang tipe baris yang punya indikator (lihat fix
                // bug dot-tidak-pernah-tampil di info-panel.blade.php).
                var dotEl = rowEl.querySelector('[data-role="live-dot"]');
                if (dotEl && (row.live !== undefined || row.offline !== undefined)) {
                    dotEl.classList.toggle('live-dot--offline', !!row.offline);
                }

                if (changed && valueEl) {
                    flashElement(valueEl);
                }
            });
        });
    }

    /**
     * Kerangka polling dashboard.
     * Elemen root harus punya atribut:
     *   data-polling-endpoint="{{ route('...') }}"
     *   data-polling-interval="60000" (opsional, default 60000ms = 1 menit —
     *   TODO #8, konfirmasi langsung Mitchel)
     */
    /**
     * TODO #5 (konfirmasi langsung Mitchel — default dipakai karena
     * tidak ada angka lain yang diminta): 60 detik pertama sejak
     * halaman dibuka, polling cepat tiap 10 detik (6x) — supaya kartu
     * parameter tidak nampak "diam" lama begitu admin/publik baru buka
     * dashboard. Setelah 60 detik, otomatis settle ke interval normal
     * (`interval`, default 1 menit dari TODO #8). Dihitung dari waktu
     * `poll()` PERTAMA dipanggil (bukan waktu elemen dibuat), supaya
     * konsisten walau ada delay sebelum polling mulai.
     */
    var POLLING_CEPAT_MS = 10 * 1000; // 10 detik
    var POLLING_CEPAT_DURASI_MS = 60 * 1000; // 60 detik pertama

    function startPolling(rootEl) {
        var endpoint = rootEl.getAttribute('data-polling-endpoint');
        var interval = parseInt(rootEl.getAttribute('data-polling-interval'), 10) || 60000;
        var mulaiPolling = null;

        if (!endpoint) return;

        function poll() {
            if (mulaiPolling === null) {
                mulaiPolling = Date.now();
            }

            fetch(endpoint, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    rootEl.dispatchEvent(new CustomEvent('dashboard:updated', { detail: data }));
                })
                .catch(function () {
                    rootEl.dispatchEvent(new CustomEvent('dashboard:offline'));
                })
                .finally(function () {
                    var sudahBerjalan = Date.now() - mulaiPolling;
                    var intervalBerikutnya = sudahBerjalan < POLLING_CEPAT_DURASI_MS ? POLLING_CEPAT_MS : interval;
                    setTimeout(poll, intervalBerikutnya);
                });
        }

        poll();
    }

    /**
     * TODO #9 (konfirmasi langsung Mitchel): reload PENUH halaman (bukan
     * cuma AJAX poll di atas) tiap 10 menit, khusus Dashboard Public &
     * Admin — DIBUNGKUS di dalam `if (pollingRoot)` di bawah supaya
     * SCOPE-nya cuma halaman dashboard (elemen [data-polling-endpoint]
     * cuma ada di situ, lihat docblock atas). JANGAN dipindah ke luar
     * blok itu — kalau reload ini jalan di halaman lain (mis. Pengaturan
     * Laporan), form yang sedang diisi admin bisa hilang tanpa
     * peringatan.
     * [TODO #16: nomor ini SEBELUMNYA salah tertulis "TODO #4", lihat
     * catatan lengkap di docblock atas file ini.]
     */
    var RELOAD_PENUH_INTERVAL_MS = 10 * 60 * 1000; // 10 menit

    document.addEventListener('DOMContentLoaded', function () {
        tickClock();
        setInterval(tickClock, 1000);

        var pollingRoot = document.querySelector('[data-polling-endpoint]');
        if (pollingRoot) {
            startPolling(pollingRoot);

            // UPDATE (permintaan langsung Mitchel): begitu polling
            // berhasil dapat response baru, SELURUH bagian dashboard yang
            // berubah dari waktu ke waktu ikut diganti dari data asli —
            // kartu parameter, stat summary-bar, dan baris info-panel.
            // Grafik (parameter-chart-live.js) dengarkan event yang sama
            // secara terpisah, tidak perlu dipanggil dari sini.
            pollingRoot.addEventListener('dashboard:updated', function (event) {
                var data = event.detail || {};
                applyParameterUpdates(pollingRoot, data.parameters);
                applySummaryBarUpdates(pollingRoot, data);
                applyInfoPanelUpdates(pollingRoot, data);
            });

            setTimeout(function () {
                window.location.reload();
            }, RELOAD_PENUH_INTERVAL_MS);
        }
    });
})();
