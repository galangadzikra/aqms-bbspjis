<?php

namespace App\Http\Controllers;

use App\Telegram\TelegramBotService;
use Illuminate\Http\Request;

class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, TelegramBotService $bot)
    {
        $secret = (string) config('telegram.webhook_secret');
        $providedSecret = (string) $request->header('X-Telegram-Bot-Api-Secret-Token');

        if ($secret === '') {
            abort(503, 'Telegram webhook belum dikonfigurasi.');
        }

        if ($providedSecret === '' || !hash_equals($secret, $providedSecret)) {
            abort(403);
        }

        $update = $request->json()->all();
        if (!is_array($update) || empty($update)) {
            return response()->json(['ok' => false, 'message' => 'Update Telegram tidak valid.'], 400);
        }

        $bot->handleUpdate($update);

        return response()->json(['ok' => true]);
    }
}
