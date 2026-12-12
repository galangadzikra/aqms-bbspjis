<?php

namespace App\Telegram;

use App\Telegram\Contracts\TelegramApiClient;
use RuntimeException;

class TelegramBotApiClient implements TelegramApiClient
{
    private $botToken;

    public function __construct(string $botToken)
    {
        $this->botToken = trim($botToken);
    }

    public function sendMessage(string $chatId, string $text, array $options = []): void
    {
        $this->call('sendMessage', array_merge([
            'chat_id' => $chatId,
            'text' => $text,
        ], $options));
    }

    public function sendPhoto(string $chatId, string $photoPath, string $caption = '', array $options = []): void
    {
        if (!function_exists('curl_file_create')) {
            throw new RuntimeException('Fitur upload cURL diperlukan untuk mengirim grafik Telegram.');
        }
        if (!is_file($photoPath) || !is_readable($photoPath)) {
            throw new RuntimeException('File grafik Telegram tidak tersedia untuk dikirim.');
        }

        $this->call('sendPhoto', array_merge([
            'chat_id' => $chatId,
            'photo' => curl_file_create($photoPath, 'image/png', basename($photoPath)),
            'caption' => $caption,
        ], $options));
    }

    public function answerCallbackQuery(string $callbackQueryId, ?string $text = null): void
    {
        $payload = ['callback_query_id' => $callbackQueryId];
        if ($text !== null) {
            $payload['text'] = $text;
        }

        $this->call('answerCallbackQuery', $payload);
    }

    public function getUpdates(int $offset, int $timeout = 25): array
    {
        $result = $this->call('getUpdates', [
            'offset' => $offset,
            'timeout' => $timeout,
            'allowed_updates' => ['message', 'callback_query'],
        ], $timeout + 10);

        if (!isset($result['result']) || !is_array($result['result'])) {
            throw new RuntimeException('Telegram Bot API mengembalikan daftar update yang tidak valid.');
        }

        return $result['result'];
    }

    private function call(string $method, array $payload, int $timeout = 15): array
    {
        if ($this->botToken === '') {
            throw new RuntimeException('TELEGRAM_BOT_TOKEN belum dikonfigurasi.');
        }
        if (!function_exists('curl_init')) {
            throw new RuntimeException('Ekstensi cURL diperlukan untuk Telegram Bot API.');
        }

        $multipart = false;
        foreach ($payload as $value) {
            if ($value instanceof \CURLFile) {
                $multipart = true;
                break;
            }
        }

        if ($multipart) {
            $postFields = $payload;
            $headers = [];
        } else {
            $postFields = json_encode($payload);
            if ($postFields === false) {
                throw new RuntimeException('Payload Telegram tidak dapat dienkode sebagai JSON.');
            }
            $headers = ['Content-Type: application/json'];
        }

        $handle = curl_init('https://api.telegram.org/bot' . $this->botToken . '/' . $method);
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $timeout,
        ]);

        $caCert = ini_get('curl.cainfo');
        if ($caCert && is_file($caCert)) {
            curl_setopt($handle, CURLOPT_CAINFO, $caCert);
        }

        $response = curl_exec($handle);
        $curlError = curl_error($handle);
        $statusCode = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        if ($response === false) {
            throw new RuntimeException('Gagal menghubungi Telegram Bot API: ' . $curlError);
        }

        $result = json_decode($response, true);
        if ($statusCode < 200 || $statusCode >= 300 || !is_array($result) || empty($result['ok'])) {
            throw new RuntimeException('Telegram Bot API menolak permintaan ' . $method . '.');
        }

        return $result;
    }
}
