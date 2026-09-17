<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OfferwallTracking;
use App\Models\Transaction;
use App\Services\MonlixService;
use App\Services\TaskRewardService;
use App\Exceptions\OfferwallAlreadyProcessedException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class MonlixPostbackController extends Controller
{
    public function handle(
        Request $request,
        MonlixService $monlixService,
        TaskRewardService $rewardService
    ) {
        /*
         * =========================================================
         * 1. دریافت تنظیمات Monlix
         * =========================================================
         */
        try {
            $config = $monlixService->getConfig();

        } catch (Throwable $e) {

            Log::error('Monlix configuration error.', [
                'message' => $e->getMessage(),
            ]);

            return response(
                'Offerwall service is temporarily unavailable.',
                503
            );
        }

        /*
         * =========================================================
         * 2. دریافت پارامترهای Postback
         * =========================================================
         */
        $userId = $request->input('userId');
        $userIp = $request->input('userIp');
        $countryCode = $request->input('countryCode');

        $secretKey = $request->input('secretKey');

        $taskName = $request->input('taskName');
        $transactionId = trim(
            (string) $request->input('transactionId')
        );

        $rewardCurrency = $request->input('rewardCurrency');
        $rewardValue = $request->input('rewardValue');

        $payoutRaw = $request->input('payout');

        $subId = trim(
            (string) $request->input('subId')
        );

        $status = (string) $request->input('status');

        /*
         * =========================================================
         * 3. بررسی پارامترهای ضروری
         * =========================================================
         *
         * payout برای status=2 الزاماً لازم نیست.
         */
        if (
            $userId === null ||
            $transactionId === '' ||
            $subId === '' ||
            $status === '' ||
            $secretKey === null
        ) {
            return response(
                'Invalid postback request.',
                400
            );
        }

        /*
         * =========================================================
         * 4. بررسی Secret
         * =========================================================
         */
        if (!hash_equals(
            (string) $config['secret'],
            (string) $secretKey
        )) {

            Log::warning(
                'Invalid Monlix postback secret.',
                [
                    'transaction_id' => $transactionId,
                    'sub_id'         => $subId,
                    'user_id'        => $userId,
                ]
            );

            return response(
                'Invalid postback request.',
                403
            );
        }

        /*
         * =========================================================
         * 5. بررسی IP در صورت فعال بودن IP Filtering
         * =========================================================
         */
        $allowedIps = $config['ips'] ?? [];

        if (is_string($allowedIps)) {
            $allowedIps = array_filter(
                array_map(
                    'trim',
                    explode(',', $allowedIps)
                )
            );
        }

        if (!empty($allowedIps)) {

            $requestIp = $request->ip();

            if (!in_array($requestIp, $allowedIps, true)) {

                Log::warning(
                    'Unauthorized Monlix postback IP.',
                    [
                        'request_ip'     => $requestIp,
                        'transaction_id' => $transactionId,
                        'sub_id'         => $subId,
                    ]
                );

                return response(
                    'Unauthorized request.',
                    403
                );
            }
        }

        /*
         * =========================================================
         * 6. پیدا کردن Tracking
         * =========================================================
         *
         * هم conversion موفق و هم chargeback باید به Tracking
         * صحیح متصل باشند.
         */
        $tracking = OfferwallTracking::where(
            'tracking_id',
            $subId
        )->first();

        if (!$tracking) {

            Log::warning(
                'Monlix postback tracking not found.',
                [
                    'transaction_id' => $transactionId,
                    'sub_id'         => $subId,
                    'user_id'        => $userId,
                    'status'         => $status,
                ]
            );

            return response(
                'Tracking not found.',
                404
            );
        }

        /*
         * =========================================================
         * 7. بررسی Network
         * =========================================================
         */
        if ($tracking->network !== 'monlix') {

            Log::warning(
                'Monlix postback network mismatch.',
                [
                    'tracking_id'    => $tracking->id,
                    'transaction_id' => $transactionId,
                    'sub_id'         => $subId,
                    'network'        => $tracking->network,
                ]
            );

            return response(
                'Invalid postback request.',
                403
            );
        }

        /*
         * =========================================================
         * 8. بررسی User
         * =========================================================
         *
         * userid ارسال‌شده توسط Monlix باید همان user مربوط به
         * Tracking باشد.
         */
        if (
            (string) $tracking->user_id !==
            (string) $userId
        ) {

            Log::warning(
                'Monlix postback user mismatch.',
                [
                    'transaction_id'   => $transactionId,
                    'sub_id'           => $subId,
                    'postback_user_id' => $userId,
                    'tracking_user_id' => $tracking->user_id,
                ]
            );

            return response(
                'Invalid postback request.',
                403
            );
        }

        /*
         * =========================================================
         * 9. Chargeback
         * =========================================================
         *
         * Monlix:
         *
         * status = 2
         * یعنی conversion قبلی invalid / chargeback شده است.
         *
         * در این حالت payout جدید را محاسبه نمی‌کنیم.
         *
         * TaskRewardService مبلغ‌های واقعی قبلی را از Transaction
         * پیدا می‌کند و همان‌ها را reverse می‌کند.
         */
        if ($status === '2') {

            try {

                $rewardService->chargebackOfferwallTask(
                    $tracking,
                    $transactionId
                );

            } catch (OfferwallAlreadyProcessedException $e) {

                /*
                 * Chargeback تکراری:
                 *
                 * قبلاً reversal انجام شده است.
                 * این خطا محسوب نمی‌شود.
                 */
                Log::info(
                    'Monlix chargeback already processed.',
                    [
                        'transaction_id' => $transactionId,
                        'sub_id'         => $subId,
                        'user_id'        => $userId,
                    ]
                );

                return response(
                    'Already processed.',
                    200
                );

            } catch (Throwable $e) {

                /*
                 * اگر reversal کامل نشد، 500 می‌دهیم.
                 *
                 * این مهم است چون در صورت retry شدن Postback،
                 * دوباره امکان پردازش وجود دارد.
                 */
                Log::error(
                    'Monlix chargeback processing failed.',
                    [
                        'transaction_id' => $transactionId,
                        'sub_id'         => $subId,
                        'user_id'        => $userId,
                        'error'          => $e->getMessage(),
                        'exception'      => get_class($e),
                    ]
                );

                return response(
                    'Unable to process chargeback.',
                    500
                );
            }

            Log::warning(
                'Monlix chargeback processed successfully.',
                [
                    'transaction_id' => $transactionId,
                    'sub_id'         => $subId,
                    'user_id'        => $userId,
                ]
            );

            return response(
                'OK',
                200
            );
        }

        /*
         * =========================================================
         * 10. فقط Status = 1 برای Reward
         * =========================================================
         */
        if ($status !== '1') {

            Log::warning(
                'Invalid Monlix postback status.',
                [
                    'transaction_id' => $transactionId,
                    'sub_id'         => $subId,
                    'status'         => $status,
                ]
            );

            return response(
                'Invalid postback status.',
                400
            );
        }

        /*
         * =========================================================
         * 11. بررسی Payout
         * =========================================================
         */
        if (
            !is_numeric($payoutRaw) ||
            (float) $payoutRaw <= 0
        ) {

            Log::warning(
                'Invalid Monlix payout.',
                [
                    'transaction_id' => $transactionId,
                    'sub_id'         => $subId,
                    'payout'         => $payoutRaw,
                ]
            );

            return response(
                'Invalid payout.',
                400
            );
        }

        $payout = round(
            (float) $payoutRaw,
            2
        );

        /*
         * =========================================================
         * 12. Duplicate Protection برای Conversion موفق
         * =========================================================
         *
         * فقط status=1 به این مرحله می‌رسد.
         */
        if (
            Transaction::where(
                'external_transaction_id',
                $transactionId . '_user'
            )->exists()
        ) {

            Log::info(
                'Duplicate Monlix postback ignored.',
                [
                    'transaction_id' => $transactionId,
                    'sub_id'         => $subId,
                ]
            );

            return response(
                'Already processed.',
                200
            );
        }

        /*
         * =========================================================
         * 13. پردازش Reward
         * =========================================================
         */
        try {

            $rewardService->completeOfferwallTask(
                $tracking,
                $payout,
                $transactionId
            );

        } catch (OfferwallAlreadyProcessedException $e) {

            Log::info(
                'Monlix postback already processed.',
                [
                    'transaction_id' => $transactionId,
                    'sub_id'         => $subId,
                ]
            );

            return response(
                'Already processed.',
                200
            );

        } catch (Throwable $e) {

            Log::error(
                'Monlix postback processing failed.',
                [
                    'transaction_id' => $transactionId,
                    'sub_id'         => $subId,
                    'user_id'        => $userId,
                    'error'          => $e->getMessage(),
                    'exception'      => get_class($e),
                ]
            );

            return response(
                'Unable to process postback.',
                500
            );
        }

        /*
         * =========================================================
         * 14. موفق
         * =========================================================
         */
        Log::info(
            'Monlix postback processed successfully.',
            [
                'transaction_id'  => $transactionId,
                'sub_id'          => $subId,
                'user_id'         => $userId,
                'payout'          => $payout,
                'country_code'    => $countryCode,
                'task_name'       => $taskName,
                'reward_currency' => $rewardCurrency,
                'reward_value'    => $rewardValue,
                'user_ip'         => $userIp,
            ]
        );

        return response(
            'OK',
            200
        );
    }
}
.