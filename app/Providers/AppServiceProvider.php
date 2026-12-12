<?php

namespace App\Providers;

use App\Telegram\Contracts\MonitoringDataSource;
use App\Telegram\Contracts\TelegramApiClient;
use App\Telegram\DummyMonitoringDataSource;
use App\Telegram\TelegramBotApiClient;
use App\Telegram\TelegramBotService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(TelegramApiClient::class, function () {
            return new TelegramBotApiClient((string) config('telegram.bot_token'));
        });

        $this->app->bind(MonitoringDataSource::class, DummyMonitoringDataSource::class);

        $this->app->bind(TelegramBotService::class, function ($app) {
            return new TelegramBotService(
                $app->make(TelegramApiClient::class),
                $app->make(MonitoringDataSource::class)
            );
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    /**
     * Carbon::translatedFormat() dipakai di beberapa tempat (mis.
     * Admin\LaporanController@laporanUntukTampilan untuk
     * tanggal_mulai/tanggal_selesai) untuk format tanggal "d F Y"
     * berbahasa Indonesia (mis. "16 Juli 2026"). Carbon TIDAK otomatis
     * ikut config('app.locale') di Laravel 6 (beda dari Laravel 8+ yang
     * punya facade Date) — tanpa baris ini, translatedFormat() diam-diam
     * pakai locale default 'en' dan hasil bulan/hari bakal dalam bahasa
     * Inggris walau app ini bahasa Indonesia. Sengaja HANYA
     * Carbon::setLocale(), TIDAK mengubah config('app.locale') (biar
     * pesan validasi/lang bawaan Laravel yang belum punya file
     * resources/lang/id/ tidak ikut kena dampak).
     */
    public function boot()
    {
        \Carbon\Carbon::setLocale('id');
    }
}
