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
        $userCommission = Setting::get('user_task_commission_percent', 70);
        $referralCommission = Setting::get('referral_commission_percent', 10);

        return view('admin.settings', compact('userCommission', 'referralCommission'));
    }

    public function updateCommissions(Request $request)
    {
        $validated = $request->validate([
            'user_task_commission_percent' => 'required|numeric|min:0|max:100',
            'referral_commission_percent'  => 'required|numeric|min:0|max:100',
        ]);

        Setting::set('user_task_commission_percent', $validated['user_task_commission_percent']);
        Setting::set('referral_commission_percent', $validated['referral_commission_percent']);

        return response()->json(['success' => true, 'message' => 'Commission settings updated.']);
    }

    public function loadTab($tab)
    {
        $allowedTabs = ['commission', 'offerwalls', 'offerwall_form', 'gateway', 'telegram'];

        if (!in_array($tab, $allowedTabs, true)) {
            abort(404);
        }

        switch ($tab) {
            case 'commission':
                return view('admin.settings.partials.commission', [
                    'userCommission'    => Setting::get('user_task_commission_percent', 70),
                    'referralCommission'=> Setting::get('referral_commission_percent', 10),
                ]);

            case 'offerwalls':
                return view('admin.settings.partials.offerwalls', [
                    'networks' => SettingService::getAllOfferwallNetworks(),
                ]);

            case 'offerwall_form':
                $code = request('code');
                $config = $code ? SettingService::getOfferwallNetwork($code) : null;

                return view('admin.settings.partials.offerwall_form', compact('code', 'config'));

            case 'gateway':
                return view('admin.settings.partials.gateway', [
                    'gateways' => SettingService::getAllPayoutGateways(),
                ]);

            case 'telegram': 
                return view('admin.settings.partials.telegram', [
                    'telegramConfig' => SettingService::getTelegramConfig(),
                    'webhookStatus'  => Setting::get('telegram_webhook_status', 'unknown'), 
                ]);
        }
    }

    public function saveOfferwall(Request $request)
    {
        $validated = $request->validate([
            'code'           => 'required|string|max:50',
            'secret'         => 'required|string',
            'ips'            => 'nullable|string',
            'sub_id'         => 'required|string',
            'payout'         => 'required|string',
            'signature'      => 'required|string',
            'transaction_id' => 'required|string',
            'offer_id'       => 'required|string',
            'is_active'      => 'nullable|boolean',
        ]);

        $config = [
            'secret' => $validated['secret'],
            'ips'    => array_filter(array_map('trim', explode(',', $validated['ips'] ?? ''))),
            'parameter_mapping' => [
                'sub_id'         => $validated['sub_id'],
                'payout'         => $validated['payout'],
                'signature'      => $validated['signature'],
                'transaction_id' => $validated['transaction_id'],
                'offer_id'       => $validated['offer_id'],
            ],
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ];

        SettingService::saveOfferwallNetwork($validated['code'], $config);

        return response()->json(['success' => true, 'message' => 'Offerwall network saved.']);
    }

    public function deleteOfferwall($code)
    {
        SettingService::deleteOfferwallNetwork($code);
        return response()->json(['success' => true, 'message' => 'Network deleted.']);
    }

    public function saveGateway(Request $request)
    {
        $validated = $request->validate([
            'code'         => 'required|string|max:50',
            'name'         => 'nullable|string|max:100',
            // 'api_endpoint' => 'required|url',
            'api_key'      => 'required|string',
            'api_secret'   => 'required|string',
            'uid'          => 'nullable|string|max:100',
            'is_active'    => 'nullable|boolean',
        ]);

        $config = [
            'name'         => $validated['name'] ?? '',
            // 'api_endpoint' => $validated['api_endpoint'],
            'api_key'      => $validated['api_key'],
            'api_secret'   => $validated['api_secret'],
            'additional_config' => [ 'uid' => $validated['uid'] ?? null, ],
            'is_active'    => (bool) ($validated['is_active'] ?? false),
        ];

        SettingService::savePayoutGateway($validated['code'], $config);

        return response()->json(['success' => true, 'message' => 'Payout gateway saved.']);
    }

    public function deleteGateway($code)
    {
        SettingService::deletePayoutGateway($code);
        return response()->json(['success' => true, 'message' => 'Payout gateway deleted.']);
    }

    public function saveTelegramConfig(Request $request) {
        $validated = $request->validate([
            'bot_token'                 => 'required|string',
            'bot_username'              => 'required|string',
            'admin_chat_id'             => 'required|string',
            'is_active'                 => 'nullable|boolean',
        ]);

        $config = [
            'bot_token'             => $validated['bot_token'],
            'bot_username'          => $validated['bot_username'],
            'admin_chat_id'         => $validated['admin_chat_id'],
            'is_active'             => (bool) ($validated['is_active'] ?? false),
        ];
        SettingService::saveTelegramConfig($config);

        $webhookStatus = 'failed';
        if($config['is_active']) {
            try {
                $webhookUrl = route('telegram.webhook');
                $response = Http::post("https://api.telegram.org/bot{$config['bot_token']}/setWebhook", [
                    'url'    => $webhookUrl, 
                ]);
                if($response->ok()) {
                    $webhookStatus = 'active';
                }
            } catch (\Throwable $e) {
                Log::error('Telegram serWebhook failed: ' . $e->getMessage());
                $webhookStatus = 'failed';
            }
        } else {
            Http::post("https://api.telegram.org/bot{$config['bot_token']}/deleteWebhook");
            $webhookStatus = 'inactive';
        }
        Setting::set('telegram_webhook_status', $webhookStatus, 'telegram');

        return redirect()->route('admin.settings.index')->with('success', 'Telegram settings saved.')->with('webhook_status', $webhookStatus);
    }

    public function deleteTelegram() {
        $config = SettingService::getTelegramConfig();
        if($config && !empty($config['bot_token'])) {
            Http::post("https://api.telegram.org/bot{$config['bot_token']}/deleteWebhook");
        }
        SettingService::deleteTelegramConfig();
    
        return redirect()->route('admin.settings.index')->with('success', 'Telegram settings deleted.');
    }
}