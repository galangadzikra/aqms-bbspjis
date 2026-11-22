/**
 * public/assets/js/parameter-chart-live.js
 * ---------------------------------------------------------------------
 * SATU-SATUNYA tempat yang menghitung & menggambar grafik parameter —
 * PHP TIDAK menghitung SVG apa pun lagi (dulu PHP & JS masing-masing
 * punya rumus sendiri untuk render awal vs redraw live-update, rawan
 * beda kalau salah satu diubah tanpa yang lain). Dipakai untuk:
 *   1. renderInitialCharts() — saat halaman dimuat, baca data-history/
 *      data-batas-kritis-atas/bawah dari tiap <svg data-chart-svg>
 *      (dikirim Blade apa adanya) lalu gambar lewat computePoints()/
 *      redrawChart().
 *   2. applyLiveChartUpdate() — dipanggil dashboard-polling.js tiap ada
 *      data baru (event 'dashboard:updated'), redraw grafik yang match
 *      `data-param-index` pakai history terbaru, tanpa reload halaman.
 *
 * Interaksi: klik titik grafik -> kotak kecil "jam — nilai" dekat titik
 * (lebih ramah HP/tablet dibanding hover). Skala sumbu Y dihitung ulang
 * dari 20 titik yang sedang tampil (bukan rentang tetap).
 *
 * Badge tren (panah naik/turun/datar) ikut dipanggil ulang di
 * applyLiveChartUpdate() (computeTrend()/updateTrendBadge()) — dulu
 * cuma dihitung sekali di render pertama, jadi basi setelah live-update.
 *
 * KENAPA REDRAW PENUH (bukan animasi geser per-titik): SVG <polyline>
 * tidak bisa di-animasikan CSS transition secara konsisten lintas
 * browser — jadi seluruh grafik digambar ulang tiap update, dibungkus
 * fade halus (~150ms) di <svg>-nya (redrawChartWithFade) supaya tetap
 * terasa mulus. renderInitialCharts() pakai redrawChart() langsung
 * tanpa fade (tidak ada apa pun untuk di-fade-kan di render pertama).
 *
 * Vanilla JS, tanpa library chart (agents.md §2).
 */
(function () {
  'use strict';

  var SVG_NS = 'http://www.w3.org/2000/svg';
  var WIDTH = 280;
  var HEIGHT = 140;
  var PAD_LEFT = 30;
  var PAD_RIGHT = 8;
  var PAD_TOP = 8;
  var PAD_BOTTOM = 20;
  var PLOT_WIDTH = WIDTH - PAD_LEFT - PAD_RIGHT;
  var PLOT_HEIGHT = HEIGHT - PAD_TOP - PAD_BOTTOM;

  // ---------------------------------------------------------------------
  // 1. Klik titik -> tampilkan tooltip
  // ---------------------------------------------------------------------
  function showTooltip(svgWrap, hitCircle) {
    var tooltip = svgWrap.querySelector('[data-chart-tooltip]');
    if (!tooltip) return;

    var jam = hitCircle.getAttribute('data-jam');
    var v = hitCircle.getAttribute('data-v');
    var spikeNote = hitCircle.getAttribute('data-spike-note') || '';
    var svg = svgWrap.querySelector('[data-chart-svg]');
    var unit = svg ? svg.getAttribute('data-unit') : '';

    tooltip.textContent = (jam ? jam + ' — ' : '') + v + unit + spikeNote;

    // Konversi posisi titik dari koordinat SVG (viewBox) ke posisi CSS
    // asli di layar (px), supaya tooltip HTML biasa (bukan elemen SVG)
    // bisa ditempatkan pas di atasnya walau <svg> discaling responsif.
    var cx = parseFloat(hitCircle.getAttribute('cx'));
    var cy = parseFloat(hitCircle.getAttribute('cy'));
    var rect = svg.getBoundingClientRect();
    var wrapRect = svgWrap.getBoundingClientRect();
    var scaleX = rect.width / WIDTH;
    var scaleY = rect.height / HEIGHT;

    var left = (rect.left - wrapRect.left) + cx * scaleX;
    var top = (rect.top - wrapRect.top) + cy * scaleY;

    tooltip.style.left = left + 'px';
    tooltip.style.top = top + 'px';
    tooltip.hidden = false;
  }

  function hideTooltip(svgWrap) {
    var tooltip = svgWrap.querySelector('[data-chart-tooltip]');
    if (tooltip) tooltip.hidden = true;
  }

  function initClickTooltips() {
    var wraps = document.querySelectorAll('.parameter-chart-card__svg-wrap');
    if (!wraps.length) return;

    wraps.forEach(function (wrap) {
      wrap.addEventListener('click', function (event) {
        var hit = event.target.closest('.parameter-chart-card__dot-hit');
        if (!hit) return;

        var tooltip = wrap.querySelector('[data-chart-tooltip]');
        var thisKey = hit.getAttribute('data-jam') + hit.getAttribute('data-v');
        var alreadyShown = tooltip && !tooltip.hidden && tooltip.dataset.forHit === thisKey;

        if (alreadyShown) {
          hideTooltip(wrap);
          return;
        }

        showTooltip(wrap, hit);
        if (tooltip) tooltip.dataset.forHit = thisKey;
      });
    });

    // Klik di luar grafik manapun -> tutup semua tooltip yang terbuka.
    document.addEventListener('click', function (event) {
      wraps.forEach(function (wrap) {
        if (!wrap.contains(event.target)) {
          hideTooltip(wrap);
        }
      });
    });
  }

  // ---------------------------------------------------------------------
  // 2. Redraw grafik saat data polling baru datang
  // ---------------------------------------------------------------------

  /**
   * Hitung titik-titik SVG dari array history — RUMUS SAMA PERSIS dengan
   * @php di parameter-chart-card.blade.php, lihat catatan di atas file
   * ini kenapa harus selalu disamakan manual.
   *
   * TODO #3 (dikonfirmasi langsung Mitchel): rentang Y ikut melebar kalau
   * batasKritisAtas/batasKritisBawah ada nilainya, supaya garis baku mutu
   * selalu kelihatan walau jauh dari data aktual — sama seperti versi
   * PHP (`$nilaiUntukRentang` di parameter-chart-card.blade.php).
   *
   * TODO #10 (FIX BUG "alat mati, grafik lurus di 0"): h.v BISA null
   * (titik kosong, tidak ada data) — SEBELUMNYA ikut masuk hitungan
   * min/max (null kebaca 0 di JS juga, sama seperti bug PHP-nya), jadi
   * garis "jatuh" ke bawah. Sekarang null di-filter dulu SEBELUM hitung
   * rentang, titik null dapat y:null (tidak digambar, lihat redrawChart),
   * dan yTicks dapat flag `adaDasarSkala` supaya labelnya jadi '-' kalau
   * memang tidak ada dasar sama sekali (bukan angka dari dummy 0/1
   * internal) — sama persis logikanya dengan versi PHP.
   */
  function computePoints(history, batasKritisAtas, batasKritisBawah) {
    var values = history.map(function (h) { return h.v; });
    var nilaiNyata = values.filter(function (v) { return v !== null && v !== undefined; });
    var nilaiUntukRentang = nilaiNyata.slice();
    if (batasKritisAtas !== null && batasKritisAtas !== undefined) {
      nilaiUntukRentang.push(batasKritisAtas);
    }
    if (batasKritisBawah !== null && batasKritisBawah !== undefined) {
      nilaiUntukRentang.push(batasKritisBawah);
    }

    var adaDasarSkala = nilaiUntukRentang.length > 0;
    var min, max;
    if (adaDasarSkala) {
      min = Math.min.apply(null, nilaiUntukRentang);
      max = Math.max.apply(null, nilaiUntukRentang);
      if (max === min) {
        max += 1;
        min -= 1;
      }
    } else {
      // Dummy INTERNAL cuma buat rumus koordinat tidak bagi-nol — TIDAK
      // ditampilkan sebagai angka asli (yTicks di bawah pakai '-').
      min = 0;
      max = 1;
    }
    var range = max - min;
    var step = history.length > 1 ? PLOT_WIDTH / (history.length - 1) : 0;

    var lastNonNullIndex = -1;
    var points = history.map(function (h, i) {
      var x = PAD_LEFT + i * step;
      var kosong = h.v === null || h.v === undefined;
      var y = kosong ? null : PAD_TOP + ((max - h.v) / range) * PLOT_HEIGHT;
      if (!kosong) lastNonNullIndex = i;
      return { x: round1(x), y: y === null ? null : round1(y), jam: h.jam || null, v: kosong ? null : h.v };
    });

    /**
     * TODO #9 (permintaan langsung Mitchel: "tandai titik naik/turun
     * >=25% dengan warna oranye + keterangan tooltip", dikerjakan
     * SETELAH TODO #21 supaya rumusnya cuma ditulis 1x di sini —
     * dipakai render pertama MAUPUN live-update lewat computePoints()
     * yang sama). Dibandingkan dengan titik SEBELUMNYA di array yang
     * SAMA-SAMA punya nilai (bukan null) — kalau titik sebelumnya null
     * (awal segmen baru setelah alat sempat mati/celah data), titik ini
     * TIDAK dicek spike sama sekali (tidak ada dasar perbandingan yang
     * valid, dianggap bukan lonjakan, BUKAN salah tandai gara-gara
     * lompat dari "tidak ada data" ke ada data). Titik PERTAMA di
     * seluruh history juga otomatis begini (tidak ada i-1).
     *
     * persenPerubahan = |nilai sekarang - nilai sebelumnya| / |nilai
     * sebelumnya| — kalau nilai sebelumnya persis 0, pembagian ini
     * SECARA MATEMATIS tidak terhingga (JS tidak melempar error untuk
     * pembagian dengan 0 seperti PHP, hasilnya literal `Infinity`) —
     * ditangani KHUSUS sebelum sampai ke rumus pembagian (lihat blok
     * "if (prev.v === 0)" di bawah): tetap ditandai spike (dari 0 ke
     * berapa pun memang lonjakan) TAPI TANPA angka persen (spikePersen
     * null, redrawChart() menyusun teks tooltip beda untuk kasus ini) —
     * supaya tooltip tidak menampilkan teks rusak "lonjakan naik
     * Infinity%". Kalau nilai sekarang JUGA 0 (0/0), tidak dianggap
     * spike sama sekali (dua-duanya 0 = tidak ada perubahan).
     */
    var SPIKE_THRESHOLD = 0.25;
    points.forEach(function (p, i) {
      p.spike = false;
      p.spikePersen = null;
      p.spikeArah = null;

      if (p.v === null || i === 0) return;
      var prev = points[i - 1];
      if (prev.v === null) return;

      if (prev.v === 0 && p.v === 0) return;

      // FIX: dari 0 ke nilai apa pun, persentase perubahan SECARA
      // MATEMATIS tidak terhingga (dibagi 0) — JS tidak melempar error
      // untuk ini (beda dengan PHP), tapi hasilnya literal "Infinity"
      // yang akan tampil rusak/membingungkan kalau ditulis ke tooltip
      // ("lonjakan naik Infinity%"). Ditangani KHUSUS di sini: tetap
      // ditandai spike (dari 0 ke berapa pun memang lonjakan), tapi
      // TANPA angka persen — spikePersen null, teks tooltip di
      // redrawChart() menyusun kalimat beda untuk kasus ini.
      if (prev.v === 0) {
        p.spike = true;
        p.spikePersen = null;
        p.spikeArah = p.v > 0 ? 'naik' : 'turun';
        return;
      }

      var persenPerubahan = Math.abs(p.v - prev.v) / Math.abs(prev.v);
      if (persenPerubahan >= SPIKE_THRESHOLD) {
        p.spike = true;
        p.spikePersen = Math.round(persenPerubahan * 100);
        p.spikeArah = p.v > prev.v ? 'naik' : 'turun';
      }
    });

    var yTicks = [
      { label: adaDasarSkala ? round1(max) : '-', y: PAD_TOP },
      { label: adaDasarSkala ? round1((max + min) / 2) : '-', y: PAD_TOP + PLOT_HEIGHT / 2 },
      { label: adaDasarSkala ? round1(min) : '-', y: PAD_TOP + PLOT_HEIGHT },
    ];

    // TODO #3: posisi Y garis baku mutu, rumus sama dengan titik data di
    // atas — null-safe, cuma masuk array kalau ambangnya ada.
    var thresholdLines = [];
    if (batasKritisAtas !== null && batasKritisAtas !== undefined) {
      thresholdLines.push(round1(PAD_TOP + ((max - batasKritisAtas) / range) * PLOT_HEIGHT));
    }
    if (batasKritisBawah !== null && batasKritisBawah !== undefined) {
      thresholdLines.push(round1(PAD_TOP + ((max - batasKritisBawah) / range) * PLOT_HEIGHT));
    }

    // TODO #10: pecah titik jadi beberapa SEGMEN garis — putus tiap kali
    // ketemu titik kosong (null), sama persis logika PHP-nya
    // ($segments di parameter-chart-card.blade.php).
    var segments = [];
    var segmenBerjalan = [];
    points.forEach(function (p) {
      if (p.v === null) {
        if (segmenBerjalan.length) {
          segments.push(segmenBerjalan.join(' '));
          segmenBerjalan = [];
        }
        return;
      }
      segmenBerjalan.push(p.x + ',' + p.y);
    });
    if (segmenBerjalan.length) {
      segments.push(segmenBerjalan.join(' '));
    }

    return { points: points, yTicks: yTicks, thresholdLines: thresholdLines, segments: segments, lastNonNullIndex: lastNonNullIndex };
  }

  /**
   * TODO #21: dipindah dari @php parameter-chart-card.blade.php (blok
   * "tren panah naik/turun/datar") APA ADANYA (logikanya sama persis,
   * cuma disalin ke JS) — SATU-SATUNYA tempat rumus tren dihitung
   * sekarang, dipakai renderInitialCharts() (render pertama) MAUPUN
   * applyLiveChartUpdate() (live-update, lihat BONUS FIX di docblock
   * atas file ini).
   *
   * Dihitung dari nilai NON-NULL pertama & terakhir saja — kalau nilai
   * nyata kurang dari 2 titik (mis. alat baru mulai kirim data, atau
   * alat mati total), tren dianggap netral (datar), BUKAN salah nebak
   * arah dari titik kosong (null).
   */
  function computeTrend(history) {
    var nilaiNyata = history
      .map(function (h) { return h.v; })
      .filter(function (v) { return v !== null && v !== undefined; });

    var trendUp = false;
    var trendFlat = true;
    if (nilaiNyata.length >= 2) {
      var firstValue = nilaiNyata[0];
      var lastValue = nilaiNyata[nilaiNyata.length - 1];
      trendUp = lastValue > firstValue;
      trendFlat = lastValue === firstValue;
    }

    return {
      trendClass: trendFlat ? 'parameter-chart-card__trend--flat' : (trendUp ? 'parameter-chart-card__trend--up' : 'parameter-chart-card__trend--down'),
      trendIcon: trendFlat ? 'minus' : (trendUp ? 'trending-up' : 'trending-down'),
    };
  }

  // Markup ikon disalin APA ADANYA dari components/ico/icon.blade.php
  // (case 'trending-up'/'trending-down'/'minus') — cuma 3 ikon ini yang
  // dipakai badge tren, jadi tidak perlu duplikasi seluruh set ikon di
  // JS. Kalau icon.blade.php berubah untuk 3 nama ini, WAJIB disamakan
  // manual di sini juga.
  var TREND_ICON_MARKUP = {
    'trending-up': '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ico"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg>',
    'trending-down': '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ico"><polyline points="22 17 13.5 8.5 8.5 13.5 2 7"/><polyline points="16 17 22 17 22 11"/></svg>',
    'minus': '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ico"><path d="M5 12h14"/></svg>',
  };

  /**
   * Update badge tren (panah + kelas warna + title) sesuai `history`
   * terbaru — dipanggil renderInitialCharts() & applyLiveChartUpdate()
   * (lihat BONUS FIX di docblock atas file ini soal kenapa yang kedua
   * ini baru sekarang ikut memanggilnya).
   */
  function updateTrendBadge(card, history) {
    var trendEl = card.querySelector('[data-role="trend"]');
    if (!trendEl) return;

    var trend = computeTrend(history);
    var count = history.length < 2 ? 20 : history.length;

    trendEl.className = 'parameter-chart-card__trend ' + trend.trendClass;
    trendEl.setAttribute('title', 'Kecenderungan ' + count + ' data terakhir');
    trendEl.innerHTML = TREND_ICON_MARKUP[trend.trendIcon];
  }

  function round1(n) {
    return Math.round(n * 10) / 10;
  }

  function makeSvgEl(tag, attrs) {
    var el = document.createElementNS(SVG_NS, tag);
    Object.keys(attrs).forEach(function (key) {
      el.setAttribute(key, attrs[key]);
    });
    return el;
  }

  /**
   * Gambar ulang isi 1 grafik (gridline + garis + titik + label) dari
   * history terbaru. Elemen <svg>-nya SENDIRI tidak diganti (atribut
   * viewBox/data-unit tetap), cuma ISINYA dikosongkan lalu digambar
   * ulang — supaya event listener klik di svgWrap (event delegation,
   * lihat initClickTooltips di atas) tetap jalan tanpa perlu dipasang
   * ulang.
   */
  function redrawChart(svgEl, history, unit, batasKritisAtas, batasKritisBawah) {
    // TODO #10 (FIX BUG "alat mati, grafik lurus di 0"): SEBELUMNYA kalau
    // history.length < 2, function ini `return` langsung (tidak redraw
    // apa-apa, isi grafik lama dibiarkan nyangkut/stale). Sekarang
    // dipadatkan jadi 20 slot kosong (jam & v null) — SAMA PERSIS
    // perilaku fallback di parameter-chart-card.blade.php — supaya sisi
    // live-update juga konsisten: sumbu tetap digambar, tanpa
    // garis/titik palsu.
    if (history.length < 2) {
      history = [];
      for (var i = 0; i < 20; i++) {
        history.push({ jam: null, v: null });
      }
    }
    var count = history.length;

    var computed = computePoints(history, batasKritisAtas, batasKritisBawah);
    var points = computed.points;
    var yTicks = computed.yTicks;
    var thresholdLines = computed.thresholdLines;
    var segments = computed.segments;
    var lastNonNullIndex = computed.lastNonNullIndex;
    var labelStep = Math.max(1, Math.round(count / 5));

    // Bersihkan isi lama, sisakan elemen <svg> itu sendiri.
    while (svgEl.firstChild) {
      svgEl.removeChild(svgEl.firstChild);
    }

    yTicks.forEach(function (tick) {
      svgEl.appendChild(makeSvgEl('line', {
        class: 'parameter-chart-card__gridline',
        x1: PAD_LEFT, y1: tick.y, x2: WIDTH - PAD_RIGHT, y2: tick.y,
      }));
      var text = makeSvgEl('text', {
        class: 'parameter-chart-card__axis-label parameter-chart-card__axis-label--y',
        x: PAD_LEFT - 4, y: tick.y + 3, 'text-anchor': 'end',
      });
      text.textContent = tick.label;
      svgEl.appendChild(text);
    });

    // TODO #3: garis baku mutu, digambar SEBELUM polyline data — sama
    // urutan dengan versi Blade (parameter-chart-card.blade.php) supaya
    // garis data & titik tetap paling menonjol di atasnya.
    thresholdLines.forEach(function (y) {
      svgEl.appendChild(makeSvgEl('line', {
        class: 'parameter-chart-card__threshold-line',
        x1: PAD_LEFT, y1: y, x2: WIDTH - PAD_RIGHT, y2: y,
      }));
    });

    // TODO #10: gambar tiap SEGMEN garis terpisah (bukan 1 polyline utuh)
    // — otomatis "putus" di rentang titik kosong (alat mati). Kalau
    // segments kosong (histori kosong total), tidak ada <polyline> yang
    // ditambahkan sama sekali — cuma sumbu yang kelihatan.
    segments.forEach(function (segmenPoints) {
      svgEl.appendChild(makeSvgEl('polyline', {
        class: 'parameter-chart-card__line', points: segmenPoints, fill: 'none',
      }));
    });

    var pointsGroup = makeSvgEl('g', {});
    points.forEach(function (p, i) {
      var g = makeSvgEl('g', { class: 'parameter-chart-card__point' });

      // TODO #10: titik kosong (v null, alat mati) TIDAK digambar
      // lingkarannya sama sekali — sama persis logika Blade-nya (tidak
      // ada yang bisa di-hover/klik/dianggap "0" di situ).
      if (p.v !== null) {
        // TODO #9: keterangan lonjakan (dipakai tooltip klik JUGA lewat
        // data-spike-* di hit circle, lihat showTooltip() di atas —
        // BUKAN cuma title native, supaya konsisten muncul di kedua
        // cara lihat tooltip: hover (desktop) & klik (HP/tablet)).
        var spikeNote = p.spike
          ? (p.spikePersen === null
              ? (' — lonjakan ' + p.spikeArah + ' dari 0')
              : (' — lonjakan ' + p.spikeArah + ' ' + p.spikePersen + '%'))
          : '';

        var hit = makeSvgEl('circle', {
          class: 'parameter-chart-card__dot-hit', cx: p.x, cy: p.y, r: 9,
          'data-jam': p.jam || '', 'data-v': p.v,
          'data-spike-note': spikeNote,
        });
        g.appendChild(hit);

        // TODO #9: spike SELALU menang urusan radius (paling menonjol,
        // "langsung kelihatan tanpa perlu hover" — lihat catatan CSS
        // .parameter-chart-card__dot--spike di app.css) — walau titik
        // yang sama KEBETULAN juga titik terbaru (--current, radius
        // dasarnya lebih kecil dari spike). Warnanya juga spike yang
        // menang lewat urutan class di HTML (lihat dotClass di bawah,
        // --spike ditulis SETELAH --current supaya spesifisitas CSS yang
        // sama-sama 1 class diputuskan oleh urutan source, persis
        // seperti dijelaskan di komentar app.css).
        var isCurrent = i === lastNonNullIndex;
        var dotClass = 'parameter-chart-card__dot' + (isCurrent ? ' parameter-chart-card__dot--current' : '') + (p.spike ? ' parameter-chart-card__dot--spike' : '');
        var dotRadius = p.spike ? 3.8 : (isCurrent ? 3.2 : 2.2);
        g.appendChild(makeSvgEl('circle', {
          class: dotClass, cx: p.x, cy: p.y, r: dotRadius,
        }));

        var title = document.createElementNS(SVG_NS, 'title');
        title.textContent = (p.jam ? p.jam + ' — ' : '') + p.v + (unit || '') + spikeNote;
        g.appendChild(title);
      }

      // "menit dinamis" (permintaan langsung Mitchel): label sumbu X
      // pakai jam LENGKAP ("HH:MM"), bukan cuma 2 digit jam — sama
      // seperti versi @php di parameter-chart-card.blade.php.
      if (p.jam && (i % labelStep === 0 || i === count - 1)) {
        var label = makeSvgEl('text', {
          class: 'parameter-chart-card__axis-label parameter-chart-card__axis-label--x',
          x: p.x, y: HEIGHT - 4, 'text-anchor': 'middle',
        });
        label.textContent = p.jam;
        g.appendChild(label);
      }

      pointsGroup.appendChild(g);
    });
    svgEl.appendChild(pointsGroup);
  }

  /**
   * Fade halus saat redraw — svg diberi opacity 0 sesaat, redraw, lalu
   * opacity 1 lagi (CSS transition sudah ada di .parameter-chart-card__svg
   * lewat class ini, lihat app.css).
   */
  function redrawChartWithFade(svgEl, history, unit, batasKritisAtas, batasKritisBawah) {
    svgEl.classList.add('parameter-chart-card__svg--updating');
    setTimeout(function () {
      redrawChart(svgEl, history, unit, batasKritisAtas, batasKritisBawah);
      svgEl.classList.remove('parameter-chart-card__svg--updating');
    }, 150);
  }

  var STATUS_LABELS = { normal: 'NORMAL', peringatan: 'PERINGATAN', kritis: 'KRITIS' };

  /**
   * TODO #4: samakan foot kartu grafik (nilai+satuan & badge status)
   * dengan data terbaru — supaya sisi belakang kartu (grafik) tidak
   * "ketinggalan" dibanding sisi depan (parameter-card, sudah diupdate
   * duluan oleh dashboard-polling.js::applyParameterUpdates()). Logic
   * label status SENGAJA disalin kecil dari dashboard-polling.js (bukan
   * di-share lewat file baru) — sesuai pola project ini, 1 file JS per
   * fitur/sisi kartu, lihat agents.md §7.2.
   */
  function updateChartFoot(card, param) {
    var status = param.status || 'kosong';

    var valueEl = card.querySelector('[data-role="value-with-unit"]');
    if (valueEl) {
      valueEl.textContent = (param.value != null ? param.value : '-') + (param.unit || '');
      valueEl.classList.toggle('parameter-chart-card__value--kritis', status === 'kritis');
    }

    var statusHolder = card.querySelector('[data-role="status"]');
    if (statusHolder) {
      if (status === 'kosong') {
        statusHolder.innerHTML = '<span class="status-badge status-badge--kosong">-</span>';
      } else {
        statusHolder.innerHTML = '<span class="status-badge status-badge--' + status + '">' +
          (STATUS_LABELS[status] || 'NORMAL') + '</span>';
      }
    }
  }

  /**
   * Dipanggil dashboard-polling.js tiap kali data baru datang. `parameters`
   * = array dari payload JSON (urutan sama dengan data-param-index).
   *
   * TODO #3: param.batasKritisAtas/param.batasKritisBawah datang dari
   * App\Services\MonitoringService::buildParameters() (MasterBakuMutu) —
   * null kalau parameter itu tidak punya baku mutu, aman diteruskan apa
   * adanya (computePoints & redrawChart sudah null-safe).
   *
   * TODO #4: param.status datang dari MasterBakuMutu::statusUntukNilai()
   * ('normal'/'peringatan'/'kritis' huruf kecil, atau null/kosong kalau
   * parameter tidak punya baku mutu atau alat mati) — dipakai
   * updateChartFoot() di atas untuk update badge & warna angka.
   */
  function applyLiveChartUpdate(rootEl, parameters) {
    if (!parameters || !parameters.length) return;

    parameters.forEach(function (param, index) {
      var card = rootEl.querySelector('[data-param-index="' + index + '"].parameter-chart-card');
      if (!card) return;

      updateChartFoot(card, param);
      // TODO #21 (BONUS FIX, lihat docblock atas file ini): badge tren
      // SEBELUMNYA tidak pernah disentuh di sini, jadi basi (stale)
      // setelah live-update pertama. Sekarang ikut dihitung ulang dari
      // history terbaru, sama seperti redrawChartWithFade di bawah.
      updateTrendBadge(card, param.history || []);

      // TODO #10 (FIX BUG "alat mati, grafik lurus di 0"): SEBELUMNYA di
      // sini `return` kalau history kosong/<2 titik — jadi grafik lama
      // dibiarkan nyangkut (stale) begitu alat mati & history-nya jadi
      // pendek/kosong dari server. Sekarang TETAP panggil redrawChartWithFade
      // apa pun panjang history-nya — redrawChart() sendiri yang
      // menangani kasus <2 titik (dipadatkan 20 slot kosong, sumbu tetap
      // digambar tanpa garis/titik, lihat fungsi itu).
      var svgEl = card.querySelector('[data-chart-svg]');
      if (!svgEl) return;

      redrawChartWithFade(svgEl, param.history || [], param.unit || '', param.batasKritisAtas, param.batasKritisBawah);
    });
  }

  /**
   * TODO #21 (inti dari "satukan logic grafik PHP/JS"): dipanggil sekali
   * saat halaman dimuat (DOMContentLoaded) — baca data-history/
   * data-batas-kritis-atas/data-batas-kritis-bawah dari SETIAP
   * <svg data-chart-svg> yang ada di halaman (Blade mengirim ini APA
   * ADANYA, TANPA menghitung koordinat sama sekali, lihat
   * parameter-chart-card.blade.php), lalu gambar lewat redrawChart() —
   * FUNGSI YANG SAMA dipakai applyLiveChartUpdate() di bawah. Badge
   * tren juga dihitung di sini (bukan lagi PHP) lewat updateTrendBadge().
   *
   * Parsing JSON dibungkus try/catch per-atribut — kalau salah satu
   * <svg> punya data-* yang somehow rusak/kosong, chart lain di halaman
   * yang sama TETAP jalan normal (1 kartu error tidak menjatuhkan
   * semuanya).
   */
  function renderInitialCharts() {
    var svgs = document.querySelectorAll('[data-chart-svg]');
    if (!svgs.length) return;

    svgs.forEach(function (svgEl) {
      var card = svgEl.closest('.parameter-chart-card');
      if (!card) return;

      var history = [];
      try {
        history = JSON.parse(svgEl.getAttribute('data-history') || '[]');
      } catch (e) {
        history = [];
      }

      var batasKritisAtas = null;
      var batasKritisBawah = null;
      try {
        batasKritisAtas = JSON.parse(svgEl.getAttribute('data-batas-kritis-atas') || 'null');
      } catch (e) {
        batasKritisAtas = null;
      }
      try {
        batasKritisBawah = JSON.parse(svgEl.getAttribute('data-batas-kritis-bawah') || 'null');
      } catch (e) {
        batasKritisBawah = null;
      }

      var unit = svgEl.getAttribute('data-unit') || '';

      redrawChart(svgEl, history, unit, batasKritisAtas, batasKritisBawah);
      updateTrendBadge(card, history);
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initClickTooltips();
    renderInitialCharts();

    var pollingRoot = document.querySelector('[data-polling-endpoint]');
    if (pollingRoot) {
      pollingRoot.addEventListener('dashboard:updated', function (event) {
        var data = event.detail || {};
        applyLiveChartUpdate(pollingRoot, data.parameters);
      });
    }
  });

  // Diekspos supaya dashboard-polling.js (atau skrip lain) bisa memanggil
  // langsung kalau perlu, tanpa harus lewat CustomEvent.
  window.ParameterChartLive = {
    applyLiveChartUpdate: applyLiveChartUpdate,
  };
})();
