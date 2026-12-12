<?php

namespace App\Console\Commands;

use App\Telegram\Contracts\TelegramApiClient;
use App\Telegram\TelegramBotService;
use Illuminate\Console\Command;
use RuntimeException;

class TelegramPollCommand extends Command
{
    protected $signature = 'telegram:poll';

    protected $description = 'Jalankan Telegram bot menggunakan long polling.';

    public function handle(TelegramApiClient $telegram, TelegramBotService $bot)
    {
        if (trim((string) config('telegram.bot_token')) === '') {
            throw new RuntimeException('Isi TELEGRAM_BOT_TOKEN pada .env terlebih dahulu.');
        }

        $this->info('Telegram bot berjalan. Tekan Ctrl+C untuk berhenti.');
        $offset = 0;

        while (true) {
            try {
                $updates = $telegram->getUpdates($offset);
            } catch (RuntimeException $e) {
                \Log::warning('Telegram polling gagal: ' . $e->getMessage());
                $this->error('Koneksi Telegram gagal; bot akan mencoba kembali dalam 5 detik.');
                sleep(5);
                continue;
            }

            foreach ($updates as $update) {
                if (!isset($update['update_id'])) {
                    continue;
                }

                try {
                    $bot->handleUpdate($update);
                } catch (RuntimeException $e) {
                    \Log::warning('Telegram gagal memproses update: ' . $e->getMessage());
                    $this->error('Satu update Telegram gagal diproses; bot tetap berjalan.');
                }

                $offset = (int) $update['update_id'] + 1;
            }
        }
    }
}
