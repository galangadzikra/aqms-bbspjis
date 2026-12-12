<?php

namespace App\Telegram;

use App\Models\MasterBakuMutu;
use App\Models\MonitoringUdara;
use App\Telegram\Contracts\MonitoringDataSource;
use Carbon\Carbon;

class AqmsMonitoringDataSource implements MonitoringDataSource
{
    private const DEVICE_ALIVE_THRESHOLD_SECONDS = 900;

    private const DEVICE_LOOKBACK_HOURS = 48;

    private const PARAMETERS = [
        'suhu' => ['Suhu', '°C'],
        'kelembaban' => ['Kelembapan', '%'],
        'pm10' => ['PM10', 'µg/m³'],
        'pm25' => ['PM2.5', 'µg/m³'],
        'barometer' => ['Barometer', 'hPa'],
        'tvoc' => ['TVOC', 'ppm'],
    ];

    public function liveSummary(): string
    {
        $latest = MonitoringUdara::orderBy('waktu_tercatat', 'desc')->first();
        if (!$latest) {
            return '<b>MONITORING KUALITAS UDARA</b>' . "\n"
                . 'Belum ada data sensor yang tersedia.';
        }

        $updatedAt = $latest->waktu_tercatat;
        $isOnline = $updatedAt && $updatedAt->diffInSeconds(Carbon::now()) <= 900;
        $lines = [
            '<b>MONITORING KUALITAS UDARA</b>',
            'Status perangkat: ' . ($isOnline ? '🟢 <b>ONLINE</b>' : '🔴 <b>OFFLINE</b>'),
            'Pembaruan: <code>' . ($updatedAt ? $updatedAt->format('d/m/Y H:i:s') . ' WIB' : '-') . '</code>',
            '━━━━━━━━━━━━━━',
            '<b>PARAMETER</b>',
        ];

        foreach (self::PARAMETERS as $column => $meta) {
            $lines[] = $meta[0] . ': <code>' . $this->formatValue($latest->{$column}) . ' ' . $meta[1] . '</code>';
        }

        return implode("\n", $lines);
    }

    public function recentHistory(): string
    {
        $rows = MonitoringUdara::where('waktu_tercatat', '>=', Carbon::now()->subHours(24))
            ->orderBy('waktu_tercatat', 'desc')
            ->limit(10)
            ->get(['waktu_tercatat', 'pm10', 'pm25', 'suhu'])
            ->reverse();

        if ($rows->isEmpty()) {
            return '<b>RIWAYAT PEMBACAAN</b>' . "\n"
                . 'Belum ada data dalam 24 jam terakhir.';
        }

        $lines = [
            '<b>RIWAYAT PEMBACAAN</b>',
            '<i>10 data terbaru dalam 24 jam</i>',
            '━━━━━━━━━━━━━━',
        ];
        foreach ($rows as $row) {
            $lines[] = '• <code>' . $row->waktu_tercatat->format('d/m H:i')
                . '</code> | PM10 <code>' . $this->formatValue($row->pm10)
                . '</code> | PM2.5 <code>' . $this->formatValue($row->pm25)
                . '</code> | Suhu <code>' . $this->formatValue($row->suhu) . ' °C</code>';
        }

        return implode("\n", $lines);
    }

    public function tenMinuteReport(): string
    {
        return $this->historyReport(10, 'LAPORAN 10 MENIT TERAKHIR');
    }

    public function hourlyReport(): string
    {
        return $this->historyReport(60, 'LAPORAN 1 JAM TERAKHIR');
    }

    public function parameterAnalysis(): string
    {
        $columns = [
            'pm10' => ['PM10', 'µg/m³'],
            'suhu' => ['Suhu', '°C'],
            'kelembaban' => ['Kelembapan', '%'],
            'barometer' => ['Barometer', 'hPa'],
            'tvoc' => ['TVOC', 'ppm'],
        ];
        $selectedColumns = array_merge(['waktu_tercatat', 'pm25'], array_keys($columns));
        $rows = MonitoringUdara::where('waktu_tercatat', '>=', Carbon::now()->subHours(24))
            ->orderBy('waktu_tercatat', 'asc')
            ->get($selectedColumns);

        if ($rows->isEmpty()) {
            return '<b>ANALISIS PARAMETER</b>' . "\n"
                . 'Belum ada data dalam 24 jam terakhir.';
        }

        $lines = [
            '<b>ANALISIS KORELASI PARAMETER</b>',
            '<i>Data 24 jam terakhir | Korelasi terhadap PM2.5</i>',
            '━━━━━━━━━━━━━━',
        ];
        foreach ($columns as $column => $meta) {
            $values = [];
            foreach ($rows as $row) {
                if ($row->pm25 === null || $row->{$column} === null) {
                    continue;
                }

                $values[] = [(float) $row->pm25, (float) $row->{$column}];
            }

            $pm25Values = array_column($values, 0);
            $parameterValues = array_column($values, 1);
            $pearson = $this->correlationCoefficient($pm25Values, $parameterValues);
            $spearman = $this->correlationCoefficient(
                $this->rankValues($pm25Values),
                $this->rankValues($parameterValues)
            );

            $lines[] = '<b>PM2.5 vs ' . $meta[0] . '</b> (<code>n=' . count($values) . '</code>)';
            $lines[] = 'Pearson: <code>' . $this->formatCorrelation($pearson) . '</code>'
                . ' | Spearman: <code>' . $this->formatCorrelation($spearman) . '</code>';
        }

        return implode("\n", $lines);
    }

    public function parameterAnalysisChart(): ?string
    {
        $columns = [
            'pm25' => 'PM2.5',
            'pm10' => 'PM10',
            'suhu' => 'Suhu (C)',
            'kelembaban' => 'Kelembapan (%)',
            'barometer' => 'Barometer',
        ];
        $rows = MonitoringUdara::where('waktu_tercatat', '>=', Carbon::now()->subHours(24))
            ->orderBy('waktu_tercatat', 'asc')
            ->get(array_merge(['waktu_tercatat'], array_keys($columns)));

        if ($rows->isEmpty()) {
            return null;
        }

        $series = [];
        $labels = [];
        foreach ($columns as $column => $label) {
            $series[$label] = [];
        }
        foreach ($rows as $row) {
            foreach ($columns as $column => $label) {
                $series[$label][] = $row->{$column} === null ? null : (float) $row->{$column};
            }
            $labels[] = $row->waktu_tercatat->format('d/m H:i');
        }

        return (new ParameterAnalysisChart())->render(
            $series,
            $labels,
            null,
            'Data AQMS 24 jam terakhir'
        );
    }

    public function deviceUptime(): string
    {
        $now = Carbon::now();
        $latest = MonitoringUdara::orderBy('waktu_tercatat', 'desc')->first();
        if (!$latest) {
            return '<b>DEVICE UPTIME</b>' . "\n"
                . 'Belum ada data sensor yang tersedia.';
        }

        $latestAt = $latest->waktu_tercatat;
        $isOnline = $latestAt && $latestAt->diffInSeconds($now) <= self::DEVICE_ALIVE_THRESHOLD_SECONDS;
        $lines = [
            '<b>DEVICE UPTIME</b>',
            'Status: ' . ($isOnline ? '🟢 <b>ONLINE</b>' : '🔴 <b>OFFLINE</b>'),
            'Pembaruan terakhir: <code>' . ($latestAt ? $latestAt->format('d/m/Y H:i:s') . ' WIB' : '-') . '</code>',
        ];

        if (!$latestAt || $latestAt->lt($now->copy()->subHours(self::DEVICE_LOOKBACK_HOURS))) {
            $lines[] = 'Durasi aktif terakhir: <code>-</code>';

            return implode("\n", $lines);
        }

        $readings = MonitoringUdara::where('waktu_tercatat', '>=', $now->copy()->subHours(self::DEVICE_LOOKBACK_HOURS))
            ->where('waktu_tercatat', '<=', $latestAt)
            ->orderBy('waktu_tercatat', 'asc')
            ->get(['id_monitoring_udara', 'waktu_tercatat'])
            ->values();

        $sessionStart = $readings->last();
        for ($index = $readings->count() - 1; $index > 0; $index--) {
            $previous = $readings[$index - 1];
            $current = $readings[$index];
            if ($previous->waktu_tercatat->diffInSeconds($current->waktu_tercatat) > self::DEVICE_ALIVE_THRESHOLD_SECONDS) {
                break;
            }

            $sessionStart = $previous;
        }

        $sessionEnd = $isOnline ? $now : $latestAt;
        $durationSeconds = $sessionStart
            ? $sessionStart->waktu_tercatat->diffInSeconds($sessionEnd)
            : 0;
        $duration = intdiv($durationSeconds, 3600) . ' jam '
            . intdiv($durationSeconds % 3600, 60) . ' menit';

        $lines[] = 'Mulai sesi terakhir: <code>'
            . ($sessionStart ? $sessionStart->waktu_tercatat->format('d/m/Y H:i:s') . ' WIB' : '-')
            . '</code>';
        $lines[] = 'Durasi aktif terakhir: <code>' . $duration . '</code>';

        return implode("\n", $lines);
    }

    public function dailyReport(?string $startDate = null, ?string $endDate = null): string
    {
        $now = Carbon::now();
        $start = $startDate
            ? Carbon::createFromFormat('!Y-m-d', $startDate)->startOfDay()
            : $now->copy()->startOfDay();
        $end = $endDate
            ? Carbon::createFromFormat('!Y-m-d', $endDate)->endOfDay()
            : $now;
        $isSingleDay = $start->format('Y-m-d') === $end->format('Y-m-d');
        $aggregate = MonitoringUdara::whereBetween('waktu_tercatat', [$start, $end])
            ->selectRaw(
                'COUNT(*) as jumlah_data, AVG(pm10) as pm10, AVG(pm25) as pm25, '
                . 'AVG(suhu) as suhu, AVG(kelembaban) as kelembaban, '
                . 'AVG(barometer) as barometer, AVG(tvoc) as tvoc'
            )
            ->first();

        if (!$aggregate || (int) $aggregate->jumlah_data === 0) {
            $period = $isSingleDay
                ? $start->format('d/m/Y')
                : $start->format('d/m/Y') . ' - ' . $end->format('d/m/Y');

            return '<b>' . ($isSingleDay ? 'RINGKASAN HARIAN' : 'RINGKASAN PERIODE') . "</b>\n"
                . 'Belum ada data monitoring untuk <code>' . $period . '</code>.';
        }

        $lines = [
            '<b>' . ($isSingleDay ? 'RINGKASAN HARIAN' : 'RINGKASAN PERIODE') . '</b>',
            ($isSingleDay ? 'Tanggal: ' . $start->format('d/m/Y') : 'Periode: '
                . $start->format('d/m/Y') . ' - ' . $end->format('d/m/Y')),
            '━━━━━━━━━━━━━━',
            'Jumlah pembacaan: <b>' . number_format((int) $aggregate->jumlah_data, 0, ',', '.') . '</b>',
            '',
            '<b>RATA-RATA PARAMETER</b>',
        ];
        foreach (self::PARAMETERS as $column => $meta) {
            $lines[] = $meta[0] . ': <code>' . $this->formatValue($aggregate->{$column}) . ' ' . $meta[1] . '</code>';
        }

        return implode("\n", $lines);
    }

    public function latestAnomaly(): ?string
    {
        $latest = MonitoringUdara::orderBy('waktu_tercatat', 'desc')->first();
        if (!$latest) {
            return null;
        }

        $anomalies = [];
        $availableStandards = 0;
        $checkedParameters = 0;
        foreach (['pm10', 'pm25'] as $column) {
            $standard = MasterBakuMutu::untukParameter($column);
            if (!$standard) {
                continue;
            }

            $availableStandards++;
            if ($latest->{$column} === null) {
                continue;
            }

            $checkedParameters++;
            $status = $standard->statusUntukNilai((float) $latest->{$column});
            if ($status === 'KRITIS' || $status === 'PERINGATAN') {
                $label = $column === 'pm25' ? 'PM2.5' : 'PM10';
                $anomalies[] = '• <b>' . $label . '</b>: <code>'
                    . $this->formatValue($latest->{$column}) . ' µg/m³</code> — ' . $status;
            }
        }

        if (!$anomalies) {
            if ($availableStandards === 0) {
                return '<b>⚠️ CEK ANOMALI</b>' . "\n"
                    . 'Ambang baku mutu PM10/PM2.5 belum tersedia.';
            }

            if ($checkedParameters === 0) {
                return '<b>⚠️ CEK ANOMALI</b>' . "\n"
                    . 'Nilai PM10/PM2.5 terbaru belum tersedia.';
            }

            return '<b>✅ CEK ANOMALI</b>' . "\n"
                . 'Tidak ditemukan anomali PM10/PM2.5 berdasarkan baku mutu.';
        }

        return "<b>⚠️ PERINGATAN KUALITAS UDARA</b>\n"
            . 'Pembaruan: <code>' . $latest->waktu_tercatat->format('d/m/Y H:i:s') . " WIB</code>\n"
            . "━━━━━━━━━━━━━━\n"
            . implode("\n", $anomalies);
    }

    public function latestAiAnalysis(): ?string
    {
        return null;
    }

    private function formatValue($value): string
    {
        return $value === null ? '-' : number_format((float) $value, 2, ',', '.');
    }

    private function historyReport(int $minutes, string $title): string
    {
        $rows = MonitoringUdara::where('waktu_tercatat', '>=', Carbon::now()->subMinutes($minutes))
            ->orderBy('waktu_tercatat', 'desc')
            ->limit(10)
            ->get(['waktu_tercatat', 'pm10', 'pm25', 'suhu'])
            ->reverse();

        if ($rows->isEmpty()) {
            $period = $minutes === 60 ? '1 jam' : $minutes . ' menit';

            return '<b>' . $title . '</b>' . "\n"
                . 'Belum ada data dalam ' . $period . ' terakhir.';
        }

        $lines = [
            '<b>' . $title . '</b>',
            '<i>Maksimal 10 pembacaan terbaru</i>',
            '━━━━━━━━━━━━━━',
        ];
        foreach ($rows as $row) {
            $lines[] = '• <code>' . $row->waktu_tercatat->format('d/m H:i:s')
                . '</code> | PM10 <code>' . $this->formatValue($row->pm10)
                . '</code> | PM2.5 <code>' . $this->formatValue($row->pm25)
                . '</code> | Suhu <code>' . $this->formatValue($row->suhu) . ' °C</code>';
        }

        return implode("\n", $lines);
    }

    private function correlationCoefficient(array $x, array $y): ?float
    {
        $count = count($x);
        if ($count < 3 || $count !== count($y)) {
            return null;
        }

        $meanX = array_sum($x) / $count;
        $meanY = array_sum($y) / $count;
        $covariance = 0.0;
        $varianceX = 0.0;
        $varianceY = 0.0;

        for ($index = 0; $index < $count; $index++) {
            $differenceX = $x[$index] - $meanX;
            $differenceY = $y[$index] - $meanY;
            $covariance += $differenceX * $differenceY;
            $varianceX += $differenceX * $differenceX;
            $varianceY += $differenceY * $differenceY;
        }

        if ($varianceX == 0.0 || $varianceY == 0.0) {
            return null;
        }

        return $covariance / sqrt($varianceX * $varianceY);
    }

    private function rankValues(array $values): array
    {
        $sorted = [];
        foreach ($values as $index => $value) {
            $sorted[] = ['index' => $index, 'value' => $value];
        }

        usort($sorted, function ($left, $right) {
            if ($left['value'] == $right['value']) {
                return 0;
            }

            return $left['value'] < $right['value'] ? -1 : 1;
        });

        $ranks = [];
        $count = count($sorted);
        for ($start = 0; $start < $count;) {
            $end = $start;
            while ($end + 1 < $count && $sorted[$start]['value'] == $sorted[$end + 1]['value']) {
                $end++;
            }

            $averageRank = (($start + 1) + ($end + 1)) / 2;
            for ($index = $start; $index <= $end; $index++) {
                $ranks[$sorted[$index]['index']] = $averageRank;
            }

            $start = $end + 1;
        }

        ksort($ranks);

        return array_values($ranks);
    }

    private function formatCorrelation(?float $value): string
    {
        return $value === null ? 'data tidak cukup/konstan' : number_format($value, 3, ',', '.');
    }
}
