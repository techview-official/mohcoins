<?php

namespace App\Http\Controllers;

use App\Service\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramController extends Controller
{
    public function handleWebhook(Request $request) {
        $config = SettingService::getTelegramConfig();

        if(!$config || empty($config['bot_token'] || empty($config['is_active']))) {
            return response()->json(['status' => 'error', 'message' => 'Bot not configured'], 400);
        }
        // $update = $request->all();
        Log::info('Telegram update received', $request->all());
        $update = $request->all();
        if(isset($update['message']['text'])) {
            $chatId = $update['message']['chat']['id'];
            $text = $update['message']['text'];

            if($text === '/start') {
                $this->sendStartMessage($config, $chatId);
            }
        } 
        return response()->json(['status' => 'success']);
    }

    protected function sendStartMessage(array $config, int $chatId): void {
        $webAppUrl = config('app.url');
        $response = Http::post("https://api.telegram.org/bot{$config['bot_token']}/sendMessage", [
            'chat_id'             => $chatId,
            'text'                => "Welcome to the platform! 🚀 /n/nTab the button below to launch the app.",
            'parse_mode'          => 'HTML',
            'reply_markup'        => json_encode([
                'inline_keyboard' => [
                    [
                        [
                            'text'    => 'Launch App',
                            'web_app' => [
                                'url'   => $webAppUrl
                            ]
                        ]
                    ]
                ]
            ]) 
        ]);
        
        if($response->failed()) {
            Log::error('Telegram sendMessage failed', [
                'status'    => $response->status(),
                'body'      => $response->body(),
            ]);
        }
    }

    public function setWebhook(Request $request) {
        $config = SettingService::getTelegramConfig();

        if(!$config || empty($config['bot_token'])) {
            return back()->withErrors(['telegram' => 'Bot token not configured.']);
        }
        $webhookUrl = route('telegram.webhook');
        $response = Http::post("https://api.telegram.org/bot{$config['bot_token']}/setWebhook", [
            'url'       => $webhookUrl,
            'secret_token'  => $config['secret_token'] ?? null,
        ]);
        if($response->ok()) {
            return back()->with('success', 'Webhook set successfully.');
        }
        return back()->withErrors(['telegram' => 'Failed to set webhook. Response: ' . $response->body()]);
    }
}
