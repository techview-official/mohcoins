<?php

namespace App\Http\Controllers\Admin;

use App\Models\Setting;
use App\Services\SettingService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SettingController extends Controller
{
    public function index()
    {
        $userCommission = Setting::get(
            'user_task_commission_percent',
            70
        );

        $referralCommission = Setting::get(
            'referral_commission_percent',
            10
        );

        return view('admin.settings', compact(
            'userCommission',
            'referralCommission'
        ));
    }

    public function updateCommissions(Request $request)
    {
        $validated = $request->validate([
            'user_task_commission_percent' => 'required|numeric|min:0|max:100',
            'referral_commission_percent'  => 'required|numeric|min:0|max:100',
        ]);

        Setting::set(
            'user_task_commission_percent',
            $validated['user_task_commission_percent']
        );

        Setting::set(
            'referral_commission_percent',
            $validated['referral_commission_percent']
        );

        return response()->json([
            'success' => true,
            'message' => 'Commission settings updated.'
        ]);
    }

    public function loadTab($tab)
    {
        $allowedTabs = [
            'commission',
            'offerwalls',
            'offerwall_form',
            'gateway',
            'telegram',
            'resend'
        ];

        if (!in_array($tab, $allowedTabs, true)) {
            abort(404);
        }

        switch ($tab) {

            case 'commission':

                return view('admin.settings.partials.commission', [
                    'userCommission' => Setting::get(
                        'user_task_commission_percent',
                        70
                    ),

                    'referralCommission' => Setting::get(
                        'referral_commission_percent',
                        10
                    ),
                ]);

            case 'offerwalls':

                return view('admin.settings.partials.offerwalls', [
                    'networks' => SettingService::getAllOfferwallNetworks(),
                ]);

            case 'offerwall_form':

                $code = request('code');

                $config = $code
                    ? SettingService::getOfferwallNetwork($code)
                    : null;

                return view(
                    'admin.settings.partials.offerwall_form',
                    compact('code', 'config')
                );

            case 'gateway':

                return view('admin.settings.partials.gateway', [
                    'gateways' => SettingService::getAllPayoutGateways(),
                ]);

            case 'telegram':

                return view('admin.settings.partials.telegram', [
                    'telegramConfig' => SettingService::getTelegramConfig(),

                    'webhookStatus' => Setting::get(
                        'telegram_webhook_status',
                        'unknown'
                    ),
                ]);

            case 'resend':

                return view('admin.settings.partials.resend', [
                    'resendConfig' => SettingService::getResendConfig(),
                ]);
        }
    }

    public function saveOfferwall(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | Basic validation
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'code' => 'required|string|in:monlix,cpalead,gg',
            'app_id' => 'nullable|string|max:255',
            'slug' => 'nullable|string|max:255',
            'public_key' => 'nullable|string|max:255',
            'secret' => 'nullable|string|max:255',
            'ips' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $code = $validated['code'];

        /*
        |--------------------------------------------------------------------------
        | Get existing configuration
        |--------------------------------------------------------------------------
        */

        $existingConfig = SettingService::getOfferwallNetwork($code);

        /*
        |--------------------------------------------------------------------------
        | Validate network-specific configuration
        |--------------------------------------------------------------------------
        */

        if (
            $code === 'monlix' &&
            empty(trim((string) ($validated['app_id'] ?? '')))
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Monlix App ID is required.'
            ], 422);
        }

        if (
            $code === 'cpalead' &&
            empty(trim((string) ($validated['slug'] ?? '')))
        ) {
            return response()->json([
                'success' => false,
                'message' => 'CPAlead Offerwall Slug is required.'
            ], 422);
        }

        if (
            $code === 'gg' &&
            empty(trim((string) ($validated['public_key'] ?? '')))
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Offerwall.GG Public Key is required.'
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Secret / Password
        |--------------------------------------------------------------------------
        */

        $newSecret = trim((string) ($validated['secret'] ?? ''));

        if ($newSecret === '') {

            if (
                !$existingConfig ||
                empty($existingConfig['secret'])
            ) {
                return response()->json([
                    'success' => false,
                    'message' => match ($code) {
                        'cpalead' =>
                            'CPAlead Postback Password is required.',

                        'gg' =>
                            'Offerwall.GG Secret Key is required.',

                        default =>
                            'Monlix Secret Key is required.',
                    }
                ], 422);
            }

            $newSecret = $existingConfig['secret'];
        }

        /*
        |--------------------------------------------------------------------------
        | Allowed IPs
        |--------------------------------------------------------------------------
        */

        $ips = array_values(
            array_filter(
                array_map(
                    'trim',
                    explode(',', $validated['ips'] ?? '')
                )
            )
        );

        /*
        |--------------------------------------------------------------------------
        | Build network configuration
        |--------------------------------------------------------------------------
        */

        if ($code === 'monlix') {

            $config = [
                'app_id' => trim($validated['app_id']),
                'secret' => $newSecret,
                'ips' => $ips,
                'is_active' => (bool) (
                    $validated['is_active'] ?? false
                ),
            ];

        } elseif ($code === 'cpalead') {

            $config = [
                'slug' => trim($validated['slug']),
                'secret' => $newSecret,
                'ips' => $ips,
                'is_active' => (bool) (
                    $validated['is_active'] ?? false
                ),
            ];

        } else {

            $config = [
                'public_key' => trim($validated['public_key']),
                'secret' => $newSecret,
                'is_active' => (bool) (
                    $validated['is_active'] ?? false
                ),
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Save Offerwall configuration
        |--------------------------------------------------------------------------
        */

        SettingService::saveOfferwallNetwork(
            $code,
            $config
        );

        return response()->json([
            'success' => true,
            'message' => match ($code) {
                'cpalead' =>
                    'CPAlead configuration saved successfully.',

                'gg' =>
                    'Offerwall.GG configuration saved successfully.',

                default =>
                    'Monlix configuration saved successfully.',
            }
        ]);
    }

    public function deleteOfferwall($code)
    {
        SettingService::deleteOfferwallNetwork($code);

        return response()->json([
            'success' => true,
            'message' => 'Network deleted.'
        ]);
    }

    public function saveGateway(Request $request)
    {
        $validated = $request->validate([
            'code'              => 'required|string|in:nowpayments',
            'name'              => 'nullable|string|max:100',
            'api_key'           => 'nullable|string',
            'api_secret'        => 'nullable|string',
            'account_email'     => 'required|email|max:255',
            'account_password'  => 'nullable|string',
            'uid'               => 'nullable|string|max:100',
            'is_active'         => 'nullable|boolean',
        ]);

        $existingConfig = SettingService::getPayoutGateway(
            $validated['code']
        );

        $apiKey = trim((string) ($validated['api_key'] ?? ''));

        if ($apiKey === '') {
            $apiKey = $existingConfig['api_key'] ?? '';
        }

        if ($apiKey === '') {
            return response()->json([
                'success'   => false,
                'message'   => 'NOWPayments API Key is required.'
            ], 422);
        }

        $apiSecret = trim((string) ($validated['api_secret'] ?? ''));

        if ($apiSecret === '') {
            $apiSecret = $existingConfig['api_secret'] ?? '';
        }

        if ($apiSecret === '') {
            return response()->json([
                'success'   => false,
                'message'   => 'NOWPayments API Secret is required.'
            ], 422);
        }

        $accountPassword = trim(
            (string) ($validated['account_password'] ?? '')
        );

        if ($accountPassword === '') {
            $accountPassword = $existingConfig['account_password'] ?? '';
        }

        if ($accountPassword === '') {
            return response()->json([
                'success'   => false,
                'message'   => 'NOWPayments account password is required.'
            ], 422);
        }

        $config = [
            'name'              => $validated['name'] ?? '',
            'api_key'           => $apiKey,
            'api_secret'        => $apiSecret,
            'account_email'     => trim($validated['account_email']),
            'account_password'  => $accountPassword,

            'additional_config' => [
                'uid' => $validated['uid'] ?? null,
            ],

            'is_active' => (bool) (
                $validated['is_active'] ?? false
            ),
        ];

        SettingService::savePayoutGateway(
            $validated['code'],
            $config
        );

        return response()->json([
            'success' => true,
            'message' => 'Gateway saved successfully.'
        ]);
    }

    public function deleteGateway($code)
    {
        SettingService::deletePayoutGateway($code);

        return response()->json([
            'success' => true,
            'message' => 'Payout gateway deleted.'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Telegram
    |--------------------------------------------------------------------------
    */

    public function saveTelegramConfig(Request $request)
    {
        $validated = $request->validate([
            'bot_token' => 'required|string',
            'bot_username' => 'required|string',
            'admin_chat_id' => 'required|string',
            'support_username' => 'required|string',
            'channel_username' => 'required|string',
            'is_active' => 'nullable|boolean',
        ]);

        $config = [
            'bot_token' => trim($validated['bot_token']),

            'bot_username' => trim(
                $validated['bot_username']
            ),

            'admin_chat_id' => trim(
                $validated['admin_chat_id']
            ),

            'support_username' => ltrim(
                trim($validated['support_username']),
                '@'
            ),

            'channel_username' => ltrim(
                trim($validated['channel_username']),
                '@'
            ),

            'is_active' => (bool) (
                $validated['is_active'] ?? false
            ),
        ];

        /*
        |--------------------------------------------------------------------------
        | Save Telegram configuration
        |--------------------------------------------------------------------------
        */

        SettingService::saveTelegramConfig($config);

        /*
        |--------------------------------------------------------------------------
        | Configure Telegram Webhook
        |--------------------------------------------------------------------------
        */

        $webhookStatus = 'failed';

        if ($config['is_active']) {

            try {

                $webhookUrl = route('telegram.webhook');

                $response = Http::timeout(15)->post(
                    "https://api.telegram.org/bot{$config['bot_token']}/setWebhook",
                    [
                        'url' => $webhookUrl,
                    ]
                );

                $telegramResponse = $response->json();

                if (
                    $response->successful() &&
                    is_array($telegramResponse) &&
                    ($telegramResponse['ok'] ?? false) === true
                ) {

                    $webhookStatus = 'active';

                    Log::info(
                        'Telegram webhook set successfully.',
                        [
                            'url' => $webhookUrl,
                        ]
                    );

                } else {

                    Log::error(
                        'Telegram webhook setup failed.',
                        [
                            'url' => $webhookUrl,
                            'http_status' => $response->status(),
                            'telegram_response' => $telegramResponse,
                            'body' => $response->body(),
                        ]
                    );
                }

            } catch (\Throwable $e) {

                Log::error(
                    'Telegram webhook setup exception.',
                    [
                        'message' => $e->getMessage(),
                        'url' => $webhookUrl ?? null,
                    ]
                );
            }

        } else {

            try {

                $response = Http::timeout(15)->post(
                    "https://api.telegram.org/bot{$config['bot_token']}/deleteWebhook"
                );

                $telegramResponse = $response->json();

                if (
                    $response->successful() &&
                    is_array($telegramResponse) &&
                    ($telegramResponse['ok'] ?? false) === true
                ) {

                    $webhookStatus = 'inactive';

                    Log::info(
                        'Telegram webhook deleted successfully.'
                    );

                } else {

                    Log::error(
                        'Telegram webhook deletion failed.',
                        [
                            'http_status' => $response->status(),
                            'telegram_response' => $telegramResponse,
                            'body' => $response->body(),
                        ]
                    );
                }

            } catch (\Throwable $e) {

                Log::error(
                    'Telegram webhook deletion exception.',
                    [
                        'message' => $e->getMessage(),
                    ]
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Save webhook status
        |--------------------------------------------------------------------------
        */

        Setting::set(
            'telegram_webhook_status',
            $webhookStatus,
            'telegram'
        );

        /*
        |--------------------------------------------------------------------------
        | Return result
        |--------------------------------------------------------------------------
        */

        if ($webhookStatus === 'active') {

            return redirect()
                ->route('admin.settings.index')
                ->with(
                    'success',
                    'Telegram settings saved and webhook activated.'
                );
        }

        if ($webhookStatus === 'inactive') {

            return redirect()
                ->route('admin.settings.index')
                ->with(
                    'success',
                    'Telegram settings saved and webhook disabled.'
                );
        }

        return redirect()
            ->route('admin.settings.index')
            ->with(
                'error',
                'Telegram settings were saved, but webhook setup failed. Check the application log for the Telegram error.'
            );
    }

    public function deleteTelegram()
    {
        $config = SettingService::getTelegramConfig();

        if (
            $config &&
            !empty($config['bot_token'])
        ) {
            Http::post(
                "https://api.telegram.org/bot{$config['bot_token']}/deleteWebhook"
            );
        }

        SettingService::deleteTelegramConfig();

        return redirect()
            ->route('admin.settings.index')
            ->with(
                'success',
                'Telegram settings deleted.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Resend
    |--------------------------------------------------------------------------
    */

    /**
     * ذخیره تنظیمات Resend
     */
    public function saveResendConfig(Request $request)
    {
        $validated = $request->validate([
            'api_key' => 'nullable|string|max:255',
            'from_address' => 'required|email|max:255',
            'from_name' => 'required|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);

        $existingConfig = SettingService::getResendConfig();

        /*
        |--------------------------------------------------------------------------
        | API Key
        |--------------------------------------------------------------------------
        |
        | API Key موجود هیچ‌وقت به Blade فرستاده نمی‌شود.
        | اگر فیلد خالی باشد، کلید قبلی حفظ می‌شود.
        |
        */

        $apiKey = trim(
            (string) ($validated['api_key'] ?? '')
        );

        if ($apiKey === '') {

            if (
                !$existingConfig ||
                empty($existingConfig['api_key'])
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Resend API Key is required.'
                ], 422);
            }

            $apiKey = $existingConfig['api_key'];
        }

        /*
        |--------------------------------------------------------------------------
        | Build configuration
        |--------------------------------------------------------------------------
        */

        $config = [
            'api_key' => $apiKey,

            'from_address' => trim(
                $validated['from_address']
            ),

            'from_name' => trim(
                $validated['from_name']
            ),

            'is_active' => (bool) (
                $validated['is_active'] ?? false
            ),
        ];

        SettingService::saveResendConfig($config);

        return response()->json([
            'success' => true,
            'message' => 'Resend settings saved successfully.'
        ]);
    }

    /**
     * حذف تنظیمات Resend
     */
    public function deleteResend()
    {
        SettingService::deleteResendConfig();

        return response()->json([
            'success' => true,
            'message' => 'Resend settings deleted successfully.'
        ]);
    }
}