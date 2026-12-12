<?php

namespace App\Telegram;

use App\Telegram\Contracts\MonitoringDataSource;
use App\Telegram\Contracts\TelegramApiClient;
use Illuminate\Database\QueryException;

class TelegramBotService
{
    private $telegram;
    private $monitoring;

    public function __construct(
        TelegramApiClient $telegram,
        MonitoringDataSource $monitoring
    ) {
        $this->telegram = $telegram;
        $this->monitoring = $monitoring;
    }

    /**
     * Process an incoming Telegram Bot API update.
     * The webhook/controller must validate Telegram's secret-token header first.
     */
    public function handleUpdate(array $update): void
    {
        $callback = isset($update['callback_query']) && is_array($update['callback_query'])
            ? $update['callback_query']
            : null;
        $message = $callback && isset($callback['message']) && is_array($callback['message'])
            ? $callback['message']
            : (isset($update['message']) && is_array($update['message']) ? $update['message'] : null);

        if (!$message || !isset($message['chat']['id'])) {
            return;
        }

        $chatId = (string) $message['chat']['id'];
        $callbackId = $callback && isset($callback['id']) ? (string) $callback['id'] : null;

        if ($callbackId !== null) {
            $this->telegram->answerCallbackQuery($callbackId);
            $this->handleAction($chatId, isset($callback['data']) ? (string) $callback['data'] : '');

            return;
        }

        if (!isset($message['text'])) {
            return;
        }

        $text = trim((string) $message['text']);
        if (!preg_match('/^\/([a-zA-Z0-9_]+)(?:@[a-zA-Z0-9_]+)?(?:\s+(.*))?$/', $text, $matches)) {
            return;
        }

        $arguments = isset($matches[2]) ? trim($matches[2]) : '';
        $this->handleAction($chatId, strtolower($matches[1]), $arguments);
    }

    public function notifyAnomaly(string $chatId, string $message): void
    {
        $this->reply($chatId, $message);
    }

    public function notifyAiAnalysis(string $chatId, string $message): void
    {
        $this->reply($chatId, $message);
    }

    private function handleAction(string $chatId, string $action, string $arguments = ''): void
    {
        switch ($action) {
            case 'start':
            case 'menu':
                $this->showMenu($chatId);
                break;

            case 'live':
                $this->replyMonitoringData($chatId, function () {
                    return $this->monitoring->liveSummary();
                });
                break;

            case 'history':
                $this->replyMonitoringData($chatId, function () {
                    return $this->monitoring->recentHistory();
                });
                break;

            case 'anomaly':
                $this->replyMonitoringData($chatId, function () {
                    return $this->monitoring->latestAnomaly() ?: 'Belum ada data sensor untuk diperiksa.';
                });
                break;

            case 'parameter_analysis':
                $this->replyParameterAnalysis($chatId);
                break;

            case 'ten_minute_report':
            case '10minute':
                $this->replyMonitoringData($chatId, function () {
                    return $this->monitoring->tenMinuteReport();
                });
                break;

            case 'hourly_report':
            case '1hour':
                $this->replyMonitoringData($chatId, function () {
                    return $this->monitoring->hourlyReport();
                });
                break;

            case 'device_uptime':
                $this->replyMonitoringData($chatId, function () {
                    return $this->monitoring->deviceUptime();
                });
                break;

            case 'ai':
                $analysis = $this->monitoring->latestAiAnalysis();
                $this->replyHtml(
                    $chatId,
                    "<b>🤖 ANALISIS KUALITAS UDARA</b>\n"
                    . "━━━━━━━━━━━━━━\n"
                    . $this->escapeHtml($analysis ?: 'Hasil analisis AI belum tersedia.')
                );
                break;

            case 'report':
            case 'daily_report':
                $dateRange = $arguments === '' ? null : $this->parseDateRange($arguments);
                if ($arguments !== '' && $dateRange === null) {
                    $this->reply(
                        $chatId,
                        "Format laporan tidak valid.\nGunakan: /report YYYY-MM-DD YYYY-MM-DD\n"
                        . 'Contoh: /report 2026-11-01 2026-11-07'
                    );
                    break;
                }

                $this->replyMonitoringData($chatId, function () use ($dateRange) {
                    return $this->monitoring->dailyReport(
                        isset($dateRange[0]) ? $dateRange[0] : null,
                        isset($dateRange[1]) ? $dateRange[1] : null
                    );
                });
                break;

            case 'help':
                $this->showHelp($chatId);
                break;

            default:
                $this->reply($chatId, 'Perintah tidak dikenali. Gunakan /menu untuk melihat menu bot.');
        }
    }

    private function replyMonitoringData(string $chatId, callable $callback): void
    {
        try {
            $this->replyHtml($chatId, $callback());
        } catch (QueryException $e) {
            \Log::warning('Telegram tidak dapat membaca data monitoring: ' . $e->getMessage());
            $this->replyHtml(
                $chatId,
                "<b>Data belum dapat dibaca</b>\n"
                . 'Periksa konfigurasi database dan akses ke tabel sensor.'
            );
        }
    }

    private function replyParameterAnalysis(string $chatId): void
    {
        try {
            $analysis = $this->monitoring->parameterAnalysis();
            $chartPath = $this->monitoring->parameterAnalysisChart();
        } catch (QueryException $e) {
            \Log::warning('Telegram tidak dapat membaca data analisis parameter: ' . $e->getMessage());
            $this->replyHtml(
                $chatId,
                "<b>Data belum dapat dibaca</b>\n"
                . 'Periksa konfigurasi database dan akses ke tabel sensor.'
            );

            return;
        } catch (\RuntimeException $e) {
            \Log::warning('Telegram tidak dapat membuat grafik parameter: ' . $e->getMessage());
            $this->replyHtml($chatId, $analysis . "\n\nGrafik belum dapat dibuat pada sistem ini.");

            return;
        }

        if ($chartPath === null) {
            $this->replyHtml($chatId, $analysis);

            return;
        }

        try {
            $this->telegram->sendPhoto(
                $chatId,
                $chartPath,
                'Grafik keterkaitan parameter (tren ternormalisasi).'
            );
        } catch (\RuntimeException $e) {
            \Log::warning('Telegram gagal mengirim grafik parameter: ' . $e->getMessage());
            $analysis .= "\n\nGrafik gagal dikirim; ringkasan ditampilkan sebagai teks.";
        } finally {
            if (is_file($chartPath) && !unlink($chartPath)) {
                \Log::warning('File sementara grafik parameter gagal dihapus.');
            }
        }

        $this->replyHtml($chatId, $analysis);
    }

    private function showMenu(string $chatId): void
    {
        $this->telegram->sendMessage(
            $chatId,
            "Welcome to Air Quality Monitor! 🌱\nChoose a menu to get started:",
            [
                'parse_mode' => 'HTML',
                'reply_markup' => [
                    'inline_keyboard' => [
                        [
                            ['text' => 'Main Menu', 'callback_data' => 'menu'],
                        ],
                        [
                            ['text' => '📊 Live Monitoring', 'callback_data' => 'live'],
                            ['text' => '⚠️ View Anomalies', 'callback_data' => 'anomaly'],
                        ],
                        [
                            ['text' => '📈 Parameter Analysis', 'callback_data' => 'parameter_analysis'],
                            ['text' => '🕙 10-Minute Report', 'callback_data' => 'ten_minute_report'],
                        ],
                        [
                            ['text' => '🕐 1-Hour Report', 'callback_data' => 'hourly_report'],
                            ['text' => '📟 Device Uptime', 'callback_data' => 'device_uptime'],
                        ],
                    ],
                ],
            ]
        );
    }

    private function showHelp(string $chatId): void
    {
        $this->replyHtml(
            $chatId,
            "<b>PANDUAN BOT AQMS</b>\n"
            . "━━━━━━━━━━━━━━\n"
            . "<code>/live</code>  Monitoring terkini\n"
            . "<code>/history</code>  Riwayat 24 jam\n"
            . "<code>/anomaly</code>  Anomali kualitas udara\n"
            . "<code>/parameter_analysis</code>  Korelasi antar-parameter\n"
            . "<code>/ten_minute_report</code>  Histori 10 menit terakhir\n"
            . "<code>/hourly_report</code>  Histori 1 jam terakhir\n"
            . "<code>/device_uptime</code>  Status dan durasi aktif perangkat\n"
            . "<code>/ai</code>  Analisis AI\n"
            . "<code>/report</code>  Laporan hari ini\n"
            . "<code>/report YYYY-MM-DD YYYY-MM-DD</code>  Laporan rentang tanggal\n"
            . "<code>/menu</code>  Tampilkan menu"
        );
    }

    private function parseDateRange(string $arguments): ?array
    {
        $dates = preg_split('/\s+/', trim($arguments));
        if (count($dates) !== 2) {
            return null;
        }

        foreach ($dates as $date) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return null;
            }

            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            $errors = \DateTimeImmutable::getLastErrors();
            if (
                $parsed === false
                || $parsed->format('Y-m-d') !== $date
                || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            ) {
                return null;
            }
        }

        if ($dates[0] > $dates[1]) {
            return null;
        }

        return $dates;
    }

    private function reply(string $chatId, string $text): void
    {
        $this->telegram->sendMessage($chatId, $text);
    }

    private function replyHtml(string $chatId, string $text): void
    {
        $this->telegram->sendMessage($chatId, $text, ['parse_mode' => 'HTML']);
    }

    private function escapeHtml(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

}
