<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\OfferwallAlreadyProcessedException;
use App\Http\Controllers\Controller;
use App\Models\OfferwallTracking;
use App\Services\SettingService;
use App\Services\TaskRewardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PostbackController extends Controller
{
    protected TaskRewardService $taskRewardService;

    public function __construct(TaskRewardService $taskRewardService)
    {
        $this->taskRewardService = $taskRewardService;
    }

    public function handle(Request $request)
    {
        /*
         * 1. شناسایی شبکه
         */
        $network = trim((string) $request->input('network'));

        $config = $network !== ''
            ? SettingService::getOfferwallNetwork($network)
            : null;

        if (!$config) {
            Log::warning('Unknown offerwall network', [
                'network' => $network,
                'ip'      => $request->ip(),
            ]);

            return response('Unknown network', 400);
        }

        /*
         * 2. بررسی فعال بودن شبکه
         */
        if (empty($config['is_active'])) {
            Log::warning('Offerwall network is inactive', [
                'network' => $network,
                'ip'      => $request->ip(),
            ]);

            return response('Network inactive', 403);
        }

        /*
         * 3. بررسی IP
         */
        $allowedIps = $config['ips'] ?? [];
        $clientIp = $request->ip();

        if (
            !empty($allowedIps) &&
            !in_array($clientIp, $allowedIps, true)
        ) {
            Log::warning('Offerwall IP not allowed', [
                'network' => $network,
                'ip'      => $clientIp,
            ]);

            return response('IP not allowed', 403);
        }

        /*
         * 4. نگاشت پارامترها
         */
        $parameterMapping = $config['parameter_mapping'] ?? [];

        $subId = $request->input(
            $parameterMapping['sub_id'] ?? 'sub_id'
        );

        /*
         * بسیار مهم:
         * payout را فعلاً به صورت RAW نگه می‌داریم.
         * چون ممکن است Signature بر اساس "0.50" ساخته شده باشد
         * و تبدیل آن به float باعث تبدیل شدن آن به "0.5" شود.
         */
        $payoutRaw = $request->input(
            $parameterMapping['payout'] ?? 'payout'
        );

        $signature = $request->input(
            $parameterMapping['signature'] ?? 'signature'
        );

        $txId = $request->input(
            $parameterMapping['transaction_id'] ?? 'transaction_id'
        );

        $offerId = $request->input(
            $parameterMapping['offer_id'] ?? 'offer_id'
        );

        /*
         * 5. بررسی پارامترهای ضروری
         */
        if (
            empty($subId) ||
            empty($payoutRaw) ||
            empty($signature) ||
            empty($txId)
        ) {
            Log::warning('Offerwall postback missing parameters', [
                'network' => $network,
                'ip'      => $clientIp,
                'sub_id'  => $subId,
                'tx_id'   => $txId,
            ]);

            return response('Missing parameters', 400);
        }

        /*
         * 6. Secret
         */
        $secret = (string) ($config['secret'] ?? '');

        if ($secret === '') {
            Log::error('Offerwall secret is not configured', [
                'network' => $network,
            ]);

            return response('Network configuration error', 500);
        }

        /*
         * 7. تأیید Signature
         *
         * از payout خام استفاده می‌کنیم.
         */
        $signatureString =
            $subId .
            $payoutRaw .
            $txId .
            $secret;

        $expectedHash = hash_hmac(
            'sha256',
            $signatureString,
            $secret
        );

        if (!hash_equals(
            $expectedHash,
            (string) $signature
        )) {
            Log::warning('Invalid offerwall signature', [
                'network' => $network,
                'sub_id'  => $subId,
                'tx_id'   => $txId,
                'ip'      => $clientIp,
            ]);

            return response('Invalid signature', 403);
        }

        /*
         * 8. تبدیل payout فقط بعد از تأیید Signature
         */
        $payout = (float) $payoutRaw;

        if ($payout <= 0) {
            Log::warning('Invalid offerwall payout', [
                'network' => $network,
                'sub_id'  => $subId,
                'tx_id'   => $txId,
                'payout'  => $payout,
            ]);

            return response('Invalid payout', 400);
        }

        /*
         * 9. پیدا کردن Tracking
         */
        $tracking = OfferwallTracking::where(
            'tracking_id',
            $subId
        )->first();

        if (!$tracking) {
            Log::warning('Offerwall tracking not found', [
                'network' => $network,
                'sub_id'  => $subId,
                'tx_id'   => $txId,
            ]);

            return response('Tracking ID not found', 404);
        }

        /*
         * 10. پردازش مالی
         */
        try {

            $this->taskRewardService->completeOfferwallTask(
                $tracking,
                $payout,
                (string) $txId
            );

        } catch (OfferwallAlreadyProcessedException $e) {

            /*
             * Postback تکراری است.
             *
             * به Offerwall می‌گوییم موفق بوده
             * تا دوباره ارسال نکند.
             */
            Log::info('Duplicate offerwall postback ignored', [
                'network'  => $network,
                'sub_id'   => $subId,
                'tx_id'    => $txId,
                'offer_id' => $offerId,
            ]);

            return response('OK', 200);

        } catch (Throwable $e) {

            /*
             * خطای واقعی:
             *
             * 500
             *
             * تا Offerwall در صورت نیاز دوباره
             * Postback ارسال کند.
             */
            Log::error('Offerwall completion failed', [
                'network'   => $network,
                'sub_id'    => $subId,
                'tx_id'     => $txId,
                'offer_id'  => $offerId,
                'payout'    => $payout,
                'error'     => $e->getMessage(),
                'exception' => get_class($e),
            ]);

            return response('Internal server error', 500);
        }

        /*
         * 11. موفقیت نهایی
         */
        Log::info('Offerwall postback processed successfully', [
            'network'  => $network,
            'sub_id'   => $subId,
            'tx_id'    => $txId,
            'offer_id' => $offerId,
            'payout'   => $payout,
        ]);

        return response('OK', 200);
    }
}