<?php

namespace App\Telegram;

use RuntimeException;

class ParameterAnalysisChart
{
    public function render(
        array $series,
        array $labels,
        ?int $highlightIndex = null,
        string $subtitle = 'Data simulasi sesi 50'
    ): string
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagepng')) {
            throw new RuntimeException('Ekstensi GD diperlukan untuk membuat grafik parameter.');
        }

        $series = array_filter($series, function ($values) {
            return is_array($values) && count($values) > 0;
        });
        if (!$series) {
            throw new RuntimeException('Data grafik parameter tidak tersedia.');
        }

        $sampleCount = max(array_map('count', $series));
        if ($sampleCount > 96) {
            $step = (int) ceil(($sampleCount - 1) / 95);
            $sampleIndexes = range(0, $sampleCount - 1, $step);
            if (end($sampleIndexes) !== $sampleCount - 1) {
                $sampleIndexes[] = $sampleCount - 1;
            }
        } else {
            $sampleIndexes = range(0, $sampleCount - 1);
        }

        $width = 1200;
        $height = 720;
        $left = 92;
        $top = 110;
        $plotWidth = 1060;
        $plotHeight = 470;
        $image = imagecreatetruecolor($width, $height);
        if ($image === false) {
            throw new RuntimeException('Grafik parameter tidak dapat dibuat.');
        }

        $background = imagecolorallocate($image, 248, 250, 253);
        $plotBackground = imagecolorallocate($image, 255, 255, 255);
        $grid = imagecolorallocate($image, 225, 231, 239);
        $text = imagecolorallocate($image, 51, 65, 85);
        $muted = imagecolorallocate($image, 100, 116, 139);
        $highlight = imagecolorallocatealpha($image, 254, 226, 226, 55);
        $colors = [
            imagecolorallocate($image, 239, 68, 68),
            imagecolorallocate($image, 217, 119, 6),
            imagecolorallocate($image, 37, 99, 235),
            imagecolorallocate($image, 5, 150, 105),
            imagecolorallocate($image, 124, 58, 237),
        ];
        $seriesColors = [];
        $colorIndex = 0;
        foreach ($series as $name => $values) {
            $seriesColors[$name] = $colors[$colorIndex % count($colors)];
            $colorIndex++;
        }

        imagefill($image, 0, 0, $background);
        imagestring($image, 5, $left, 32, 'PERBANDINGAN PM2.5, PM10, SUHU, KELEMBAPAN & BAROMETER', $text);
        imagestring($image, 3, $left, 57, 'Tren ternormalisasi per parameter | ' . $subtitle, $muted);
        imagefilledrectangle(
            $image,
            $left,
            $top,
            $left + $plotWidth,
            $top + $plotHeight,
            $plotBackground
        );

        $legendX = $left;
        foreach ($seriesColors as $name => $color) {
            imageline($image, $legendX, 85, $legendX + 28, 85, $color);
            imagestring($image, 3, $legendX + 34, 78, $name, $text);
            $legendX += 190;
        }

        for ($tick = 0; $tick <= 4; $tick++) {
            $y = $top + (int) round($plotHeight * $tick / 4);
            imageline($image, $left, $y, $left + $plotWidth, $y, $grid);
            imagestring($image, 3, $left - 34, $y - 7, (string) (100 - $tick * 25), $muted);
        }

        if ($highlightIndex !== null && $sampleCount > 1) {
            $highlightX = $left + (int) round($plotWidth * $highlightIndex / ($sampleCount - 1));
            imagefilledrectangle($image, $highlightX - 10, $top, $highlightX + 10, $top + $plotHeight, $highlight);
            for ($dashY = $top; $dashY < $top + $plotHeight; $dashY += 12) {
                imageline($image, $highlightX, $dashY, $highlightX, min($dashY + 6, $top + $plotHeight), $colors[0]);
            }
            imagestring($image, 3, min($highlightX + 8, $left + $plotWidth - 105), $top + 8, 'PENYIMPANGAN', $colors[0]);
        }

        foreach ($series as $name => $values) {
            $numericValues = array_filter($values, function ($value) {
                return $value !== null && is_numeric($value);
            });
            if (!$numericValues) {
                continue;
            }

            $minimum = min($numericValues);
            $maximum = max($numericValues);
            $range = $maximum - $minimum;
            $previous = null;
            foreach ($sampleIndexes as $index => $sourceIndex) {
                if (!isset($values[$sourceIndex]) || !is_numeric($values[$sourceIndex])) {
                    $previous = null;
                    continue;
                }

                $value = $range == 0 ? 50 : 5 + 90 * (((float) $values[$sourceIndex] - $minimum) / $range);
                $point = [
                    $left + (int) round($plotWidth * $index / max(1, count($sampleIndexes) - 1)),
                    $top + (int) round($plotHeight * (100 - $value) / 100),
                ];

                if ($previous !== null) {
                    imageline(
                        $image,
                        $previous[0],
                        $previous[1],
                        $point[0],
                        $point[1],
                        $seriesColors[$name]
                    );
                }
                imagefilledellipse($image, $point[0], $point[1], 6, 6, $seriesColors[$name]);
                $previous = $point;
            }
        }

        for ($tick = 0; $tick <= 8; $tick++) {
            $x = $left + (int) round($plotWidth * $tick / 8);
            imageline($image, $x, $top + $plotHeight, $x, $top + $plotHeight + 5, $muted);
            $sourceIndex = (int) round(($sampleCount - 1) * $tick / 8);
            $label = isset($labels[$sourceIndex]) ? $labels[$sourceIndex] : (string) $sourceIndex;
            $labelWidth = imagefontwidth(3) * strlen($label);
            $labelX = max(0, min($width - $labelWidth - 8, $x - (int) ($labelWidth / 2)));
            imagestring($image, 3, $labelX, $top + $plotHeight + 12, $label, $muted);
        }

        imagestring($image, 3, $left, $height - 46, 'Skala indeks 0-100 dihitung terpisah untuk tiap parameter; bukan perbandingan nilai satuan.', $muted);

        $path = tempnam(sys_get_temp_dir(), 'aqms-parameter-');
        if ($path === false) {
            imagedestroy($image);
            throw new RuntimeException('Lokasi sementara untuk grafik parameter tidak dapat dibuat.');
        }

        $saved = imagepng($image, $path);
        imagedestroy($image);
        if (!$saved) {
            unlink($path);
            throw new RuntimeException('Grafik parameter gagal disimpan sebagai PNG.');
        }

        return $path;
    }
}
