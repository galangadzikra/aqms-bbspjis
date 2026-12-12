<?php

namespace App\Telegram\Contracts;

interface TelegramApiClient
{
    public function sendMessage(string $chatId, string $text, array $options = []): void;

    public function sendPhoto(string $chatId, string $photoPath, string $caption = '', array $options = []): void;

    public function answerCallbackQuery(string $callbackQueryId, ?string $text = null): void;

    public function getUpdates(int $offset, int $timeout = 25): array;
}
