<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Referral;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TelegramController extends Controller
{
    public function handleWebhook(Request $request)
    {
        $config = SettingService::getTelegramConfig();

        if (!$config || empty($config['bot_token']) || empty($config['is_active'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bot not configured'
            ], 400);
        }

        Log::info('Telegram update received', $request->all());

        $update = $request->all();

        if (isset($update['message']['text'])) {
            $chatId = $update['message']['chat']['id'];
            $text = $update['message']['text'];

            if ($text === '/start') {
                $this->sendStartMessage($config, $chatId);
            }
        }

        return response()->json([
            'status' => 'success'
        ]);
    }

    /**
     * Telegram Mini App:
     * اعتبارسنجی کاربر و ورود/ثبت نام خودکار
     */
    public function authenticateMiniApp(Request $request)
    {
        $config = SettingService::getTelegramConfig();

        if (!$config || empty($config['bot_token']) || empty($config['is_active'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Telegram bot is not configured.'
            ], 400);
        }

        $initData = $request->input('initData');

        if (!$initData || !is_string($initData)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Telegram authentication data is required.'
            ], 422);
        }

        parse_str($initData, $data);

        if (empty($data['hash'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid Telegram authentication data.'
            ], 401);
        }

        $receivedHash = $data['hash'];

        unset($data['hash']);

        ksort($data);

        $dataCheckString = collect($data)
            ->map(function ($value, $key) {
                return $key . '=' . $value;
            })
            ->implode("\n");

        $secretKey = hash_hmac(
            'sha256',
            $config['bot_token'],
            'WebAppData',
            true
        );

        $calculatedHash = hash_hmac(
            'sha256',
            $dataCheckString,
            $secretKey
        );

        if (!hash_equals($calculatedHash, $receivedHash)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid Telegram authentication data.'
            ], 401);
        }

        if (empty($data['auth_date'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Telegram authentication date is missing.'
            ], 401);
        }

        $authDate = (int) $data['auth_date'];

        if (abs(now()->timestamp - $authDate) > 86400) {
            return response()->json([
                'status' => 'error',
                'message' => 'Telegram authentication data has expired.'
            ], 401);
        }

        if (empty($data['user'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Telegram user data is missing.'
            ], 422);
        }

        $telegramUser = json_decode($data['user'], true);

        if (!is_array($telegramUser) || empty($telegramUser['id'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid Telegram user data.'
            ], 422);
        }

        $telegramId = (string) $telegramUser['id'];

        /*
         * Referral code که از لینک Mini App آمده است.
         * مثال:
         * https://t.me/MOHCoins_bot?startapp=ABC123
         */
        $referralCode = $data['start_param'] ?? null;

        /*
         * بررسی اینکه کاربر Telegram قبلاً حساب دارد یا خیر.
         */
        $user = User::where('telegram_id', $telegramId)->first();

        if ($user) {
            if ($user->status !== 'active') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Your account is not active.'
                ], 403);
            }

            /*
             * اطلاعات قابل تغییر Telegram را به‌روز می‌کنیم.
             * telegram_id شناسه اصلی و ثابت کاربر باقی می‌ماند.
             */
            $telegramName = trim(
                ($telegramUser['first_name'] ?? '') . ' ' .
                ($telegramUser['last_name'] ?? '')
            );

            if ($telegramName !== '') {
                $user->name = $telegramName;
            }

            if (!empty($telegramUser['photo_url'])) {
                $user->avatar = $telegramUser['photo_url'];
            }

            $user->save();

            Auth::login($user, true);
            $request->session()->regenerate();

            return response()->json([
                'status' => 'success',
                'registered' => false,
                'redirect' => url('/')
            ]);
        }

        /*
         * کاربر جدید Telegram
         */

        $telegramName = trim(
            ($telegramUser['first_name'] ?? '') . ' ' .
            ($telegramUser['last_name'] ?? '')
        );

        if ($telegramName === '') {
            $telegramName = 'User_' . Str::random(5);
        }

        /*
         * ساخت Referral Code یکتا
         */
        do {
            $newReferralCode = Str::upper(Str::random(6));
        } while (User::where('referral_code', $newReferralCode)->exists());

        /*
         * پیدا کردن معرف از startapp
         */
        $referrer = null;

        if ($referralCode) {
            $referrer = User::where(
                'referral_code',
                $referralCode
            )->first();
        }

        /*
         * ساخت User
         *
         * Wallet به صورت خودکار توسط User::booted()
         * ساخته خواهد شد.
         */
        $user = User::create([
            'name' => $telegramName,
            'email' => null,
            'phone' => null,
            'telegram_id' => $telegramId,
            'password' => Hash::make(Str::random(64)),
            'password_set_at' => null,
            'referral_code' => $newReferralCode,
            'referred_by' => $referrer ? $referrer->id : null,
            'status' => 'active',
            'trust_score' => 50,
            'avatar' => $telegramUser['photo_url'] ?? null,
            'device_fingerprint' => null,
        ]);

        /*
         * ثبت Referral با همان ساختار موجود پروژه
         */
        if ($referrer) {
            Referral::create([
                'referrer_id' => $referrer->id,
                'referred_id' => $user->id,
                'status' => 'pending',
                'ip_address' => $request->ip(),
                'device_fingerprint' => 'telegram',
            ]);
        }

        /*
         * ورود خودکار
         */
        Auth::login($user, true);
        $request->session()->regenerate();

        return response()->json([
            'status' => 'success',
            'registered' => true,
            'redirect' => url('/')
        ]);
    }

    protected function sendStartMessage(array $config, int $chatId): void
{
    $webAppUrl = route('telegram.app');
    $supportUsername = trim((string) ($config['support_username'] ?? ''));
$supportUsername = ltrim($supportUsername, '@');

$supportUrl = $supportUsername !== ''
    ? 'https://t.me/' . $supportUsername
    : 'https://t.me/';
$channelUsername = trim((string) ($config['channel_username'] ?? ''));
$channelUsername = ltrim($channelUsername, '@');

$channelUrl = $channelUsername !== ''
    ? 'https://t.me/' . $channelUsername
    : 'https://t.me/';    


    $text = "<b>👋 Welcome to MOHCoins!</b>\n\n";
    $text .= "The ultimate <b>GetPaid-To</b> platform. Start completing simple tasks and turn your daily social interactions into real digital rewards! 🚀\n\n";
    $text .= "🤝 <b>Lifetime Referral System:</b>\n";
    $text .= "Invite friends and build your passive income network. You will continuously earn a <b>0.5% commission</b> paid by the platform for <i>every single task</i> your referrals complete!\n\n";
    $text .= "💡 <i>Invite active friends and build your network to earn continuous referral rewards.</i>\n\n";
    $text .= "✨ Tap the button below to launch the app and start earning:";

    $response = Http::timeout(10)->post(
        "https://api.telegram.org/bot{$config['bot_token']}/sendMessage",
        [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [
                        [
                            'text' => '🚀 Launch App & Earn Now',
                            'web_app' => [
                                'url' => $webAppUrl,
                            ],
                        ],
                    ],
                    [
                        [
                            'text' => '📢 Official Channel',
                            'url' => $channelUrl,
                        ],
                        [
                            'text' => '👥 Support',
                            'url' => $supportUrl,
                        ],
                    ],
                ],
            ]),
        ]
    );

    if (!$response->successful()) {
        Log::error('Failed to send Telegram start message', [
            'chat_id' => $chatId,
            'response' => $response->body(),
        ]);
    }
}

    public function setWebhook(Request $request)
    {
        $config = SettingService::getTelegramConfig();

        if (!$config || empty($config['bot_token'])) {
            return back()->withErrors([
                'telegram' => 'Bot token not configured.'
            ]);
        }

        $webhookUrl = route('telegram.webhook');

        $response = Http::post(
            "https://api.telegram.org/bot{$config['bot_token']}/setWebhook",
            [
                'url' => $webhookUrl,
                'secret_token' => $config['secret_token'] ?? null,
            ]
        );

        if ($response->ok()) {
            return back()->with(
                'success',
                'Webhook set successfully.'
            );
        }

        return back()->withErrors([
            'telegram' => 'Failed to set webhook. Response: ' .
                $response->body()
        ]);
    }
}