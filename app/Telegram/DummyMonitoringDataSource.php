<?php

namespace App\Telegram;

use App\Telegram\Contracts\MonitoringDataSource;
use Carbon\Carbon;

class DummyMonitoringDataSource implements MonitoringDataSource
{
    public function liveSummary(): string
    {
        return implode("\n", [
            '<b>MONITORING KUALITAS UDARA</b>',
            '<i>MODE SIMULASI | Bukan data sensor aktual</i>',
            '━━━━━━━━━━━━━━',
            'Status perangkat: 🟢 <b>ONLINE</b>',
            'Pembaruan: <code>' . Carbon::now()->format('d/m/Y H:i:s') . ' WIB</code>',
            'Jumlah pembacaan: <b>1.248</b>',
            '',
            '<b>PARAMETER</b>',
            '🌡 Suhu: <code>28,45 °C</code>',
            '💧 Kelembapan: <code>65,2 %</code>',
            '🌫 PM10: <code>78,40 µg/m³</code>',
            '🌫 PM2.5: <code>55,20 µg/m³</code>',
            '◉ Barometer: <code>1.008,64 hPa</code>',
            '◉ TVOC: <code>0,42 ppm</code>',
        ]);
    }

    public function recentHistory(): string
    {
        $samples = [
            [2, '28,45', '65,2', '78,40', '55,20'],
            [7, '28,31', '65,5', '75,10', '52,80'],
            [12, '28,20', '66,0', '72,60', '50,40'],
            [17, '28,12', '66,3', '69,80', '48,90'],
            [22, '28,05', '66,8', '67,30', '47,20'],
        ];

        $lines = [
            '<b>RIWAYAT PEMBACAAN</b>',
            '<i>SIMULASI | Contoh data, bukan hasil sensor</i>',
            '━━━━━━━━━━━━━━',
        ];
        foreach ($samples as $sample) {
            $time = Carbon::now()->subMinutes($sample[0])->format('H:i');
            $lines[] = '• <code>' . $time . '</code> | PM10 <code>' . $sample[3]
                . '</code> | PM2.5 <code>' . $sample[4]
                . '</code> | Suhu <code>' . $sample[1] . ' °C</code>';
        }

        return implode("\n", $lines);
    }

    public function tenMinuteReport(): string
    {
        return implode("\n", [
            '<b>LAPORAN 10 MENIT TERAKHIR</b>',
            '<i>SIMULASI | Bukan hasil pembacaan sensor</i>',
            '━━━━━━━━━━━━━━',
            '• <code>' . Carbon::now()->subMinutes(2)->format('H:i:s') . '</code>'
                . ' | PM10 <code>78,40</code> | PM2.5 <code>55,20</code> | Suhu <code>28,45 °C</code>',
            '• <code>' . Carbon::now()->subMinutes(7)->format('H:i:s') . '</code>'
                . ' | PM10 <code>75,10</code> | PM2.5 <code>52,80</code> | Suhu <code>28,31 °C</code>',
        ]);
    }

    public function hourlyReport(): string
    {
        return implode("\n", [
            '<b>LAPORAN 1 JAM TERAKHIR</b>',
            '<i>SIMULASI | Bukan hasil pembacaan sensor</i>',
            '━━━━━━━━━━━━━━',
            '• <code>' . Carbon::now()->subMinutes(5)->format('H:i:s') . '</code>'
                . ' | PM10 <code>78,40</code> | PM2.5 <code>55,20</code> | Suhu <code>28,45 °C</code>',
            '• <code>' . Carbon::now()->subMinutes(30)->format('H:i:s') . '</code>'
                . ' | PM10 <code>69,80</code> | PM2.5 <code>48,90</code> | Suhu <code>28,12 °C</code>',
            '• <code>' . Carbon::now()->subMinutes(55)->format('H:i:s') . '</code>'
                . ' | PM10 <code>61,35</code> | PM2.5 <code>42,70</code> | Suhu <code>27,86 °C</code>',
        ]);
    }

    public function parameterAnalysis(): string
    {
        return implode("\n", [
            '<b>ANALISIS KETERKAITAN PARAMETER</b>',
            '<i>SIMULASI | Ringkasan ilustratif dari grafik contoh, bukan hasil sensor</i>',
            '━━━━━━━━━━━━━━',
            'Sesi: <b>50</b> (28–29 Okt 2026; sekitar 23,4 jam; 1.332 data)',
            '',
            '<b>Pola umum yang terlihat</b>',
            'PM2.5 dan PM10 cenderung lebih rendah pada siang hari saat suhu meningkat dan kelembapan menurun.',
            'Keduanya cenderung lebih tinggi pada malam hingga dini hari saat suhu menurun dan kelembapan meningkat. Barometer berada pada kisaran yang relatif lebih tinggi.',
            '',
            'Pola ini menunjukkan keterkaitan pada sesi simulasi, bukan hubungan sebab-akibat.',
        ]);
    }

    public function parameterAnalysisChart(): ?string
    {
        $frames = [
            'PM2.5' => [0 => 24, 6 => 19, 11 => 40, 12 => 22, 18 => 24, 24 => 28, 30 => 24, 36 => 30, 42 => 26, 48 => 31],
            'PM10' => [0 => 58, 6 => 40, 11 => 80, 12 => 48, 18 => 56, 24 => 64, 30 => 51, 36 => 60, 42 => 68, 48 => 58],
            'Suhu (C)' => [0 => 25.2, 6 => 30.5, 8 => 33.2, 11 => 31.6, 14 => 27.5, 18 => 25.5, 24 => 26, 30 => 24.7, 36 => 24.1, 42 => 23.8, 48 => 27.2],
            'Kelembapan (%)' => [0 => 60, 6 => 50, 11 => 47, 14 => 52, 18 => 62, 24 => 67, 30 => 69, 36 => 73, 42 => 70, 48 => 61],
            'Barometer' => [0 => 703, 6 => 702, 11 => 701.2, 14 => 702.3, 18 => 703.4, 24 => 704.2, 30 => 703.6, 36 => 703.8, 42 => 704.4, 48 => 704],
        ];
        $series = [];
        $labels = [];
        for ($index = 0; $index <= 48; $index++) {
            foreach ($frames as $name => $keyframes) {
                $series[$name][] = $this->interpolateSample($keyframes, $index);
            }
            $labels[] = Carbon::create(2026, 10, 28, 9, 0)
                ->addMinutes($index * 30)
                ->format('d/m H:i');
        }

        return (new ParameterAnalysisChart())->render($series, $labels, 11);
    }

    public function deviceUptime(): string
    {
        return implode("\n", [
            '<b>DEVICE UPTIME</b>',
            '<i>SIMULASI | Bukan status perangkat aktual</i>',
            '━━━━━━━━━━━━━━',
            'Status: 🟢 <b>ONLINE</b>',
            'Pembaruan terakhir: <code>' . Carbon::now()->format('d/m/Y H:i:s') . ' WIB</code>',
            'Mulai sesi terakhir: <code>' . Carbon::now()->subHours(6)->format('d/m/Y H:i:s') . ' WIB</code>',
            'Durasi aktif terakhir: <code>6 jam 0 menit</code>',
        ]);
    }

    public function dailyReport(?string $startDate = null, ?string $endDate = null): string
    {
        $period = $startDate && $endDate
            ? 'Periode: <code>' . $startDate . ' - ' . $endDate . '</code>'
            : 'Tanggal: <code>' . Carbon::now()->format('d/m/Y') . '</code>';

        return implode("\n", [
            '<b>' . ($startDate && $endDate ? 'RINGKASAN PERIODE' : 'RINGKASAN HARIAN') . '</b>',
            '<i>SIMULASI | Bukan laporan pengukuran resmi</i>',
            $period,
            '━━━━━━━━━━━━━━',
            'Jumlah pembacaan: <b>1.248</b>',
            '',
            '<b>RATA-RATA PARAMETER</b>',
            '🌡 Suhu: <code>27,86 °C</code>',
            '💧 Kelembapan: <code>67,1 %</code>',
            '🌫 PM10: <code>61,35 µg/m³</code>',
            '🌫 PM2.5: <code>42,70 µg/m³</code>',
            '◉ Barometer: <code>1.009,12 hPa</code>',
            '◉ TVOC: <code>0,38 ppm</code>',
        ]);
    }

    public function latestAnomaly(): ?string
    {
        return "<b>⚠️ ANALISIS ANOMALI KUALITAS UDARA</b>\n"
            . $this->sampleAnomalyNarrative();
    }

    public function latestAiAnalysis(): ?string
    {
        return $this->sampleAnomalyNarrative();
    }

    private function sampleAnomalyNarrative(): string
    {
        return implode("\n", [
            'SIMULASI | Contoh interpretasi grafik, bukan hasil model AI atau data sensor aktual.',
            'Sesi 50 (28–29 Okt 2026; sekitar 23,4 jam; 1.332 data).',
            '',
            'Pola Umum Selama Sesi',
            'Kadar PM2.5 dan PM10 umumnya lebih rendah pada siang hari saat suhu meningkat dan kelembapan menurun. Keduanya cenderung lebih tinggi pada malam hingga dini hari saat suhu menurun dan kelembapan meningkat, ketika barometer berada pada kisaran yang relatif lebih tinggi.',
            '',
            'Kasus Menyimpang yang Disorot (28 Okt 2026, sekitar 14:35–14:38)',
            'Pada rentang ini, PM2.5 sempat mencapai sekitar 40 µg/m³ dan PM10 sekitar 80 µg/m³ saat suhu tinggi (sekitar 31,6 °C) dan kelembapan rendah (sekitar 47%). Lonjakan ini menyimpang dari pola siang yang biasanya lebih landai pada kondisi hangat dan kering.',
            '',
            'Catatan Pemakaian',
            'Pola dan penyimpangan ini dapat menjadi petunjuk awal untuk memeriksa kondisi atau aktivitas di sekitar lokasi pemantauan maupun respons sesaat sensor. Informasi ini mendukung pemantauan, bukan hasil uji resmi laboratorium atau kalibrasi instrumen.',
        ]);
    }

    private function interpolateSample(array $keyframes, int $index): float
    {
        $indexes = array_keys($keyframes);
        foreach ($indexes as $position => $frameIndex) {
            if ($frameIndex === $index || !isset($indexes[$position + 1])) {
                continue;
            }

            $nextIndex = $indexes[$position + 1];
            if ($index < $frameIndex || $index > $nextIndex) {
                continue;
            }

            $ratio = ($index - $frameIndex) / ($nextIndex - $frameIndex);

            return $keyframes[$frameIndex] + ($keyframes[$nextIndex] - $keyframes[$frameIndex]) * $ratio;
        }

        return (float) $keyframes[end($indexes)];
    }
}
