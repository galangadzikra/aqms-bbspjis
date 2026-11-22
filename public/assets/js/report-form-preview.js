/**
 * report-form-preview.js
 * ---------------------------------------------------------------------
 * Live-preview panel Pengaturan Laporan (design.md §9.2): begitu field
 * di #report-form diisi, teks yang sama langsung tercermin di
 * #preview-live TANPA request ke server (murni JS sisi klien).
 *
 * Panel SELALU tampil sejak awal (tidak ada lagi placeholder "Lengkapi
 * form..." / #preview-placeholder — kalau cari elemen itu, sudah tidak
 * ada). File ini murni SINKRONISASI field -> sel pratinjau.
 *
 * SEMUA field ditarget lewat atribut `data-preview-field` (lihat
 * components/pdf/pdf-metadata-grid.blade.php) — bukan CSS nth-child
 * (rapuh, patah kalau struktur tabel berubah). Kalau nama field di
 * report-form.blade.php berubah, sesuaikan juga `SIMPLE_FIELD_MAP` /
 * logic tanggal & PPC di bawah.
 *
 * ATURAN PENTING "field kosong tampil apa": tiap fungsi sync* HANYA
 * menimpa sel kalau field TERISI — kalau kosong, balik ke fallback asli
 * (direkam ke `fieldFallbacks` saat DOMContentLoaded, dikembalikan lewat
 * `resetField()`; ini fix untuk bug "sisa 1 huruf terakhir di preview"
 * waktu user hapus isi field pakai Backspace sampai kosong). JANGAN
 * ubah pola ini jadi "isi paksa dengan string kosong" — itu akan
 * menimpa fallback '-' pada tanggal dengan '' yang salah.
 */
(function () {
    'use strict';

    var BULAN = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    /**
     * Format nilai <input type="date"> ("YYYY-MM-DD") jadi "D Bulan YYYY"
     * -- meniru format Carbon::translatedFormat('d F Y') yang dipakai
     * server (Admin\LaporanController::laporanArray) supaya pratinjau
     * konsisten dengan halaman Preview Laporan/PDF asli.
     */
    function formatTanggal(value) {
        if (!value) return '';
        var parts = value.split('-');
        if (parts.length !== 3) return value;
        var tahun = parts[0];
        var bulan = BULAN[parseInt(parts[1], 10) - 1];
        var hari = parseInt(parts[2], 10);
        if (!bulan || !hari) return value;
        return hari + ' ' + bulan + ' ' + tahun;
    }

    /** Escape sederhana supaya nilai input tidak dipakai sebagai HTML mentah (innerHTML dipakai untuk baris PPC 1/2 bernomor). */
    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value;
        return div.innerHTML;
    }

    document.addEventListener('DOMContentLoaded', function () {
        var form = document.getElementById('report-form');
        var live = document.getElementById('preview-live');
        if (!form || !live) return;

        // Field yang cukup disalin apa adanya (tanpa format tambahan).
        // titik_koordinat SENGAJA TIDAK di sini lagi -- dipindah ke
        // syncKoordinat() sendiri karena butuh konversi DMS, bukan
        // sekadar disalin.
        var SIMPLE_FIELD_MAP = {
            nama_perusahaan: 'nama_perusahaan',
            lokasi_titik_sampling: 'lokasi_titik_sampling',
            titik_uji: 'titik_uji',
            jam_mulai: 'jam_mulai',
            jam_selesai: 'jam_selesai',
        };

        function previewTarget(field) {
            return live.querySelector('[data-preview-field="' + field + '"]');
        }

        // TODO #7: rekam isi ASLI (fallback dari server, mis. '' atau
        // '-') tiap sel [data-preview-field] SEBELUM sync pertama jalan
        // -- dipakai resetField() supaya field yang dikosongkan lagi
        // kembali ke fallback yang benar, bukan nyangkut di nilai
        // terakhir sebelum kosong. Pakai innerHTML (bukan textContent)
        // supaya juga aman untuk target Nama PPC yang isinya bisa
        // mengandung tag <br>.
        var fieldFallbacks = {};
        live.querySelectorAll('[data-preview-field]').forEach(function (el) {
            fieldFallbacks[el.getAttribute('data-preview-field')] = el.innerHTML;
        });

        function resetField(field) {
            var target = previewTarget(field);
            if (target && Object.prototype.hasOwnProperty.call(fieldFallbacks, field)) {
                target.innerHTML = fieldFallbacks[field];
            }
        }

        function syncSimpleFields() {
            Object.keys(SIMPLE_FIELD_MAP).forEach(function (name) {
                var input = form.querySelector('[name="' + name + '"]');
                var field = SIMPLE_FIELD_MAP[name];
                var target = previewTarget(field);
                if (!input || !target) return;

                if (input.value.trim() !== '') {
                    target.textContent = input.value.trim();
                } else {
                    resetField(field);
                }
            });
        }

        // UPDATE (permintaan langsung Mitchel — REVERT dari fitur
        // auto-konversi DDM sebelumnya: "titik koordinat manual saja,
        // tampilkan persis apa yang diketik"): SEBELUMNYA di sini
        // toDdm(input.value.trim()) — SEKARANG apa adanya, TIDAK
        // diformat ulang sama sekali (mirror perubahan yang sama di
        // components/pdf/pdf-metadata-grid.blade.php).
        function syncKoordinat() {
            var input = form.querySelector('[name="titik_koordinat"]');
            var target = previewTarget('titik_koordinat');
            if (!input || !target) return;

            if (input.value.trim() === '') {
                resetField('titik_koordinat');
                return;
            }

            target.textContent = input.value.trim();
        }

        function syncTanggal() {
            var input = form.querySelector('[name="tanggal_pelaksanaan"]');
            if (!input) return;

            if (input.value.trim() === '') {
                resetField('tanggal_mulai');
                resetField('tanggal_selesai');
                return;
            }

            var mulaiTarget = previewTarget('tanggal_mulai');
            if (mulaiTarget) mulaiTarget.textContent = formatTanggal(input.value.trim());

            // UI FIX (poin 2, dikonfirmasi "selalu +1 hari, apapun jam
            // yang dipilih"): Tanggal Selesai bukan field input sendiri
            // (form cuma punya 1 tanggal) -- dihitung di sini: SELALU
            // Tanggal Pelaksanaan + 1 hari, kebijakan tetap, tidak
            // bergantung jam_mulai/jam_selesai yang dipilih user.
            // new Date('YYYY-MM-DD') di-parse sebagai UTC tengah malam
            // oleh browser, jadi dipakai apa adanya (tanpa geser jam
            // lokal) supaya +1 hari selalu tepat, tidak meleset zona
            // waktu.
            var selesaiTarget = previewTarget('tanggal_selesai');
            if (selesaiTarget) {
                var parts = input.value.trim().split('-');
                if (parts.length === 3) {
                    var tanggalMulai = new Date(Date.UTC(
                        parseInt(parts[0], 10),
                        parseInt(parts[1], 10) - 1,
                        parseInt(parts[2], 10)
                    ));
                    tanggalMulai.setUTCDate(tanggalMulai.getUTCDate() + 1);

                    var yyyy = tanggalMulai.getUTCFullYear();
                    var mm = String(tanggalMulai.getUTCMonth() + 1).padStart(2, '0');
                    var dd = String(tanggalMulai.getUTCDate()).padStart(2, '0');

                    selesaiTarget.textContent = formatTanggal(yyyy + '-' + mm + '-' + dd);
                }
            }
        }

        function syncPpc() {
            var ppc1 = form.querySelector('[name="nama_ppc_1"]');
            var ppc2 = form.querySelector('[name="nama_ppc_2"]');
            var target = previewTarget('nama_ppc');
            if (!target || !ppc1) return;

            if (ppc1.value.trim() === '') {
                resetField('nama_ppc');
                return;
            }

            var html = '1. ' + escapeHtml(ppc1.value.trim());
            if (ppc2 && ppc2.value.trim() !== '') {
                html += '<br>2. ' + escapeHtml(ppc2.value.trim());
            }
            target.innerHTML = html;
        }

        function syncPreview() {
            syncSimpleFields();
            syncKoordinat();
            syncTanggal();
            syncPpc();
        }

        form.addEventListener('input', syncPreview);
        syncPreview();
    });
})();
