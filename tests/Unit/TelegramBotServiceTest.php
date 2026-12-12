<?php

namespace Tests\Unit;

use App\Telegram\Contracts\MonitoringDataSource;
use App\Telegram\Contracts\TelegramApiClient;
use App\Telegram\DummyMonitoringDataSource;
use App\Telegram\TelegramBotService;
use App\Providers\AppServiceProvider;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;

class TelegramBotServiceTest extends TestCase
{
    public function testDummySourceIsActiveByDefault()
    {
        $container = new Container();
        $provider = new AppServiceProvider($container);
        $provider->register();

        $this->assertInstanceOf(
            DummyMonitoringDataSource::class,
            $container->make(MonitoringDataSource::class)
        );
    }

    public function testDummySourceProvidesClearlyLabeledResponsesForAllDataCommands()
    {
        $source = new DummyMonitoringDataSource();

        $this->assertStringContainsString('SIMULASI', $source->liveSummary());
        $this->assertStringContainsString('SIMULASI', $source->recentHistory());
        $this->assertStringContainsString('SIMULASI', $source->tenMinuteReport());
        $this->assertStringContainsString('SIMULASI', $source->hourlyReport());
        $this->assertStringContainsString('SIMULASI', $source->parameterAnalysis());
        $this->assertStringContainsString('SIMULASI', $source->deviceUptime());
        $this->assertStringContainsString('SIMULASI', $source->dailyReport());
        $this->assertStringContainsString('SIMULASI', $source->latestAnomaly());
        $this->assertStringContainsString('SIMULASI', $source->latestAiAnalysis());
    }

    public function testDummyAiAnalysisMatchesExpectedSessionAnomalyNarrative()
    {
        $source = new DummyMonitoringDataSource();
        $analysis = $source->latestAiAnalysis();
        $anomaly = $source->latestAnomaly();

        $this->assertNotNull($analysis);
        $this->assertNotNull($anomaly);
        foreach ([
            'bukan hasil model AI',
            'Sesi 50',
            '1.332 data',
            'Pola Umum Selama Sesi',
            'PM2.5 dan PM10',
            '28 Okt 2026, sekitar 14:35–14:38',
            '40 µg/m³',
            '80 µg/m³',
            '31,6 °C',
            '47%',
            'Catatan Pemakaian',
            'bukan hasil uji resmi laboratorium atau kalibrasi instrumen',
        ] as $expectedText) {
            $this->assertStringContainsString($expectedText, $analysis);
            $this->assertStringContainsString($expectedText, $anomaly);
        }
    }

    public function testDummyParameterAnalysisDescribesTheIllustrativeRelationshipWithoutInventedCoefficients()
    {
        $analysis = (new DummyMonitoringDataSource())->parameterAnalysis();

        $this->assertStringContainsString('Pola umum yang terlihat', $analysis);
        $this->assertStringContainsString('Barometer', $analysis);
        $this->assertStringContainsString('bukan hubungan sebab-akibat', $analysis);
        $this->assertStringNotContainsString('Pearson', $analysis);
        $this->assertStringNotContainsString('Spearman', $analysis);
    }

    public function testDummyParameterAnalysisGeneratesPngChart()
    {
        if (!function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD extension is required to generate chart images.');
        }

        $chartPath = (new DummyMonitoringDataSource())->parameterAnalysisChart();

        $this->assertNotNull($chartPath);
        $this->assertSame("\x89PNG\r\n\x1a\n", file_get_contents($chartPath, false, null, 0, 8));
        unlink($chartPath);
    }

    public function testStartDisplaysInteractiveMenuWithoutAccessSetup()
    {
        $api = new FakeTelegramApiClient();
        $bot = new TelegramBotService($api, new FakeMonitoringDataSource());

        $bot->handleUpdate([
            'message' => [
                'chat' => ['id' => 123],
                'text' => '/start',
            ],
        ]);

        $this->assertSame('123', $api->messages[0]['chat_id']);
        $this->assertSame(
            "Welcome to Air Quality Monitor! 🌱\nChoose a menu to get started:",
            $api->messages[0]['text']
        );
        $this->assertSame('HTML', $api->messages[0]['options']['parse_mode']);
        $this->assertSame(
            [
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
            $api->messages[0]['options']['reply_markup']['inline_keyboard']
        );
    }

    public function testNewMenuCallbacksReadTheirCorrespondingMonitoringData()
    {
        $api = new FakeTelegramApiClient();
        $monitoring = new FakeMonitoringDataSource();
        $bot = new TelegramBotService($api, $monitoring);
        $callbacks = [
            'parameter_analysis' => 'parameterAnalysisCalls',
            'ten_minute_report' => 'tenMinuteReportCalls',
            'hourly_report' => 'hourlyReportCalls',
            'device_uptime' => 'deviceUptimeCalls',
        ];

        foreach ($callbacks as $action => $counter) {
            $bot->handleUpdate([
                'callback_query' => [
                    'id' => $action,
                    'data' => $action,
                    'message' => ['chat' => ['id' => 123]],
                ],
            ]);

            $this->assertSame(1, $monitoring->{$counter});
        }

        $this->assertCount(count($callbacks), $api->answeredCallbacks);
        $this->assertCount(count($callbacks), $api->messages);
    }

    public function testParameterAnalysisSendsTheChartAndTextSummary()
    {
        $api = new FakeTelegramApiClient();
        $monitoring = new FakeMonitoringDataSource();
        $monitoring->parameterChartPath = tempnam(sys_get_temp_dir(), 'aqms-test-chart-');
        file_put_contents($monitoring->parameterChartPath, 'chart');
        $bot = new TelegramBotService($api, $monitoring);

        $bot->handleUpdate([
            'message' => [
                'chat' => ['id' => 123],
                'text' => '/parameter_analysis',
            ],
        ]);

        $this->assertSame('123', $api->photos[0]['chat_id']);
        $this->assertSame($monitoring->parameterChartPath, $api->photos[0]['photo_path']);
        $this->assertSame('Grafik keterkaitan parameter (tren ternormalisasi).', $api->photos[0]['caption']);
        $this->assertSame('Analisis parameter', $api->messages[0]['text']);
        $this->assertFalse(file_exists($monitoring->parameterChartPath));
    }

    public function testAnyChatCanReadMonitoringData()
    {
        $api = new FakeTelegramApiClient();
        $monitoring = new FakeMonitoringDataSource();
        $bot = new TelegramBotService($api, $monitoring);

        $bot->handleUpdate([
            'message' => [
                'chat' => ['id' => 456],
                'text' => '/live',
            ],
        ]);

        $this->assertSame('456', $api->messages[0]['chat_id']);
        $this->assertSame('Ringkasan live', $api->messages[0]['text']);
        $this->assertSame(1, $monitoring->liveSummaryCalls);
    }

    public function testLiveCallbackIsAcknowledgedAndReturnsLiveSummary()
    {
        $api = new FakeTelegramApiClient();
        $bot = new TelegramBotService($api, new FakeMonitoringDataSource());

        $bot->handleUpdate([
            'callback_query' => [
                'id' => 'callback-1',
                'data' => 'live',
                'message' => ['chat' => ['id' => 123]],
            ],
        ]);

        $this->assertSame('callback-1', $api->answeredCallbacks[0]['id']);
        $this->assertSame('Ringkasan live', $api->messages[0]['text']);
    }

    public function testAiAnalysisIsEscapedBeforeSendingHtml()
    {
        $api = new FakeTelegramApiClient();
        $monitoring = new FakeMonitoringDataSource();
        $monitoring->aiAnalysis = '<b>hasil</b> & rekomendasi';
        $bot = new TelegramBotService($api, $monitoring);

        $bot->handleUpdate([
            'message' => [
                'chat' => ['id' => 789],
                'text' => '/ai',
            ],
        ]);

        $this->assertSame(
            "<b>🤖 ANALISIS KUALITAS UDARA</b>\n━━━━━━━━━━━━━━\n&lt;b&gt;hasil&lt;/b&gt; &amp; rekomendasi",
            $api->messages[0]['text']
        );
        $this->assertSame('HTML', $api->messages[0]['options']['parse_mode']);
    }

    public function testReportCommandAcceptsCustomInclusiveDateRange()
    {
        $api = new FakeTelegramApiClient();
        $monitoring = new FakeMonitoringDataSource();
        $bot = new TelegramBotService($api, $monitoring);

        $bot->handleUpdate([
            'message' => [
                'chat' => ['id' => 321],
                'text' => '/report 2026-11-01 2026-11-07',
            ],
        ]);

        $this->assertSame(['2026-11-01', '2026-11-07'], $monitoring->dailyReportRange);
        $this->assertSame('Laporan periode', $api->messages[0]['text']);
    }

    public function testReportCommandRejectsInvalidCalendarDateAndReversedDateRange()
    {
        $api = new FakeTelegramApiClient();
        $monitoring = new FakeMonitoringDataSource();
        $bot = new TelegramBotService($api, $monitoring);

        foreach ([
            '/report 2026-11-08 2026-11-07',
            '/report 2026-02-30 2026-03-01',
        ] as $text) {
            $bot->handleUpdate([
                'message' => [
                    'chat' => ['id' => 654],
                    'text' => $text,
                ],
            ]);
        }

        $this->assertSame([], $monitoring->dailyReportRange);
        $this->assertStringContainsString('Format laporan tidak valid', $api->messages[0]['text']);
        $this->assertStringContainsString('Format laporan tidak valid', $api->messages[1]['text']);
    }
}

class FakeTelegramApiClient implements TelegramApiClient
{
    public $messages = [];
    public $photos = [];
    public $answeredCallbacks = [];

    public function sendMessage(string $chatId, string $text, array $options = []): void
    {
        $this->messages[] = [
            'chat_id' => $chatId,
            'text' => $text,
            'options' => $options,
        ];
    }

    public function sendPhoto(string $chatId, string $photoPath, string $caption = '', array $options = []): void
    {
        $this->photos[] = [
            'chat_id' => $chatId,
            'photo_path' => $photoPath,
            'caption' => $caption,
            'options' => $options,
        ];
    }

    public function answerCallbackQuery(string $callbackQueryId, ?string $text = null): void
    {
        $this->answeredCallbacks[] = [
            'id' => $callbackQueryId,
            'text' => $text,
        ];
    }

    public function getUpdates(int $offset, int $timeout = 25): array
    {
        return [];
    }
}

class FakeMonitoringDataSource implements MonitoringDataSource
{
    public $liveSummaryCalls = 0;
    public $tenMinuteReportCalls = 0;
    public $hourlyReportCalls = 0;
    public $parameterAnalysisCalls = 0;
    public $deviceUptimeCalls = 0;
    public $aiAnalysis;
    public $dailyReportRange = [];
    public $parameterChartPath;

    public function liveSummary(): string
    {
        $this->liveSummaryCalls++;

        return 'Ringkasan live';
    }

    public function recentHistory(): string
    {
        return 'Riwayat terbaru';
    }

    public function tenMinuteReport(): string
    {
        $this->tenMinuteReportCalls++;

        return 'Laporan 10 menit';
    }

    public function hourlyReport(): string
    {
        $this->hourlyReportCalls++;

        return 'Laporan 1 jam';
    }

    public function parameterAnalysis(): string
    {
        $this->parameterAnalysisCalls++;

        return 'Analisis parameter';
    }

    public function parameterAnalysisChart(): ?string
    {
        return $this->parameterChartPath;
    }

    public function deviceUptime(): string
    {
        $this->deviceUptimeCalls++;

        return 'Uptime perangkat';
    }

    public function dailyReport(?string $startDate = null, ?string $endDate = null): string
    {
        $this->dailyReportRange = [$startDate, $endDate];

        return $startDate && $endDate ? 'Laporan periode' : 'Laporan harian';
    }

    public function latestAnomaly(): ?string
    {
        return null;
    }

    public function latestAiAnalysis(): ?string
    {
        return $this->aiAnalysis;
    }
}
