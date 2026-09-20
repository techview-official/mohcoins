<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\OfferwallAlreadyProcessedException;
use App\Http\Controllers\Controller;
use App\Models\OfferwallTracking;
use App\Models\Setting;
use App\Models\Transaction;
use App\Services\TaskRewardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class CPAleadPostbackController extends Controller
{
    protected TaskRewardService $taskRewardService;

    public function __construct(
        TaskRewardService $taskRewardService
    ) {
        $this->taskRewardService = $taskRewardService;
    }

    /**
     * Receive CPAlead conversion postback.
     */
    public function handle(Request $request): JsonResponse
    {
        /*
         * =====================================================
         * 1. Get CPAlead Configuration
         * =====================================================
         */
        $config = Setting::get('offerwall_cpalead');

        if (!$config) {

            Log::error(
                'CPAlead postback rejected: configuration not found.'
            );

            return response()->json([
                'success' => false,
                'message' => 'CPAlead configuration not found.',
            ], 500);
        }

        if (is_string($config)) {
            $config = json_decode($config, true);
        }

        if (!is_array($config)) {

            Log::error(
                'CPAlead postback rejected: invalid configuration.'
            );

            return response()->json([
                'success' => false,
                'message' => 'Invalid CPAlead configuration.',
            ], 500);
        }

        /*
         * =====================================================
         * 2. Check Network Status
         * =====================================================
         */
        if (empty($config['is_active'])) {

            Log::warning(
                'CPAlead postback rejected: network inactive.'
            );

            return response()->json([
                'success' => false,
                'message' => 'CPAlead offerwall is inactive.',
            ], 403);
        }

        /*
         * =====================================================
         * 3. Optional IP Whitelist
         * =====================================================
         *
         * IP inside the CPAlead parameter ip_address is not
         * trusted for authentication.
         *
         * The real incoming request IP is obtained from Laravel.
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

        if (!is_array($allowedIps)) {
            $allowedIps = [];
        }

        $allowedIps = array_values(
            array_filter(
                $allowedIps,
                fn ($ip) => filter_var(
                    $ip,
                    FILTER_VALIDATE_IP
                )
            )
        );

        $requestIp = $request->ip();

        if (
            !empty($allowedIps) &&
            (
                !$requestIp ||
                !in_array(
                    $requestIp,
                    $allowedIps,
                    true
                )
            )
        ) {

            Log::warning(
                'CPAlead postback rejected: IP not allowed.',
                [
                    'request_ip' => $requestIp,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Unauthorized postback source.',
            ], 403);
        }

        /*
         * =====================================================
         * 4. Validate Postback Password
         * =====================================================
         */
        $receivedPassword = (string) $request->query(
            'password',
            ''
        );

        $expectedPassword = (string) (
            $config['secret'] ?? ''
        );

        if (
            $expectedPassword === '' ||
            $receivedPassword === '' ||
            !hash_equals(
                $expectedPassword,
                $receivedPassword
            )
        ) {

            Log::warning(
                'CPAlead postback rejected: invalid password.',
                [
                    'ip' => $requestIp,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Invalid postback password.',
            ], 403);
        }

        /*
         * =====================================================
         * 5. Read CPAlead Parameters
         * =====================================================
         */
        $subId = trim(
            (string) $request->query(
                'subid',
                ''
            )
        );

        $leadId = trim(
            (string) $request->query(
                'lead_id',
                ''
            )
        );

        $campaignId = trim(
            (string) $request->query(
                'campaign_id',
                ''
            )
        );

        $campaignName = trim(
            (string) $request->query(
                'campaign_name',
                ''
            )
        );

        $payoutRaw = trim(
            (string) $request->query(
                'payout',
                ''
            )
        );

        $eventKey = trim(
            (string) $request->query(
                'event_key',
                ''
            )
        );

        $eventName = trim(
            (string) $request->query(
                'event_name',
                ''
            )
        );

        $eventPayout = $request->query(
            'event_payout'
        );

        $countryIso = trim(
            (string) $request->query(
                'country_iso',
                ''
            )
        );

        /*
         * This IP is only CPAlead-reported metadata.
         * It is NOT used as the authentication IP.
         */
        $cpaleadIpAddress = trim(
            (string) $request->query(
                'ip_address',
                ''
            )
        );

        $gatewayId = trim(
            (string) $request->query(
                'gateway_id',
                ''
            )
        );

        /*
         * =====================================================
         * 6. Validate Required Parameters
         * =====================================================
         */
        if (
            $subId === '' ||
            strlen($subId) > 64
        ) {

            Log::warning(
                'CPAlead postback rejected: invalid subid.'
            );

            return response()->json([
                'success' => false,
                'message' => 'Invalid subid.',
            ], 400);
        }

        if (
            $leadId === '' ||
            strlen($leadId) > 255
        ) {

            Log::warning(
                'CPAlead postback rejected: invalid lead_id.',
                [
                    'subid' => $subId,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Invalid lead_id.',
            ], 400);
        }

        /*
         * Validate payout before converting it to float.
         */
        if (
            $payoutRaw === '' ||
            !is_numeric($payoutRaw)
        ) {

            Log::warning(
                'CPAlead postback rejected: invalid payout.',
                [
                    'subid' => $subId,
                    'lead_id' => $leadId,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Invalid payout.',
            ], 400);
        }

        $payout = round(
            (float) $payoutRaw,
            2
        );

        if ($payout <= 0) {

            Log::warning(
                'CPAlead postback rejected: non-positive payout.',
                [
                    'subid' => $subId,
                    'lead_id' => $leadId,
                    'payout' => $payout,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Invalid payout.',
            ], 400);
        }

        /*
         * =====================================================
         * 7. Find Offerwall Tracking
         * =====================================================
         *
         * CPAlead sends back the same subid that we supplied
         * when opening the Offerwall.
         */
        $tracking = OfferwallTracking::where(
            'tracking_id',
            $subId
        )
            ->where(
                'network',
                'cpalead'
            )
            ->first();

        if (!$tracking) {

            Log::warning(
                'CPAlead postback rejected: tracking not found.',
                [
                    'subid' => $subId,
                    'lead_id' => $leadId,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Tracking not found.',
            ], 404);
        }

        /*
         * =====================================================
         * 8. Verify Tracking User
         * =====================================================
         */
        if (!$tracking->user) {

            Log::error(
                'CPAlead postback rejected: tracking user not found.',
                [
                    'tracking_id' =>
                        $tracking->tracking_id,

                    'tracking_record_id' =>
                        $tracking->id,

                    'lead_id' =>
                        $leadId,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Tracking user not found.',
            ], 404);
        }

        /*
         * =====================================================
         * 9. Duplicate Protection
         * =====================================================
         *
         * lead_id is the unique conversion reference.
         *
         * We use:
         *
         *     {lead_id}_user
         *
         * as the main financial duplicate key.
         */
        $externalUserTransactionId =
            $leadId . '_user';

        $alreadyProcessed = Transaction::where(
            'external_transaction_id',
            $externalUserTransactionId
        )->exists();

        if ($alreadyProcessed) {

            Log::info(
                'CPAlead duplicate postback ignored.',
                [
                    'tracking_id' =>
                        $tracking->tracking_id,

                    'lead_id' =>
                        $leadId,
                ]
            );

            /*
             * Duplicate postback is successfully handled.
             *
             * HTTP 200 prevents unnecessary retry.
             */
            return response()->json([
                'success' => true,
                'message' => 'Duplicate postback ignored.',
            ], 200);
        }

        /*
         * =====================================================
         * 10. Build CPAlead Metadata
         * =====================================================
         *
         * This metadata is passed directly into
         * TaskRewardService.
         */
        $conversionMetadata = [
            'cpalead' => [
                'campaign_id' =>
                    $campaignId,

                'campaign_name' =>
                    $campaignName,

                'event_key' =>
                    $eventKey,

                'event_name' =>
                    $eventName,

                'event_payout' =>
                    $eventPayout,

                'country_iso' =>
                    $countryIso,

                /*
                 * CPAlead-reported IP.
                 *
                 * Metadata only.
                 */
                'cpalead_ip_address' =>
                    $cpaleadIpAddress,

                /*
                 * Real HTTP request IP.
                 */
                'postback_ip' =>
                    $requestIp,

                'gateway_id' =>
                    $gatewayId,
            ],
        ];

        /*
         * =====================================================
         * 11. Log Incoming Postback
         * =====================================================
         */
        Log::info(
            'CPAlead postback received.',
            [
                'tracking_id' =>
                    $tracking->tracking_id,

                'tracking_record_id' =>
                    $tracking->id,

                'user_id' =>
                    $tracking->user_id,

                'task_id' =>
                    $tracking->task_id,

                'lead_id' =>
                    $leadId,

                'payout' =>
                    $payout,

                'campaign_id' =>
                    $campaignId,

                'event_key' =>
                    $eventKey,

                'event_name' =>
                    $eventName,
            ]
        );

        /*
         * =====================================================
         * 12. Complete Conversion
         * =====================================================
         *
         * TaskRewardService performs the complete financial
         * operation inside one database transaction:
         *
         * User      = 70%
         * Referral  = 10%
         * Platform  = 20%
         *
         * If referral cannot be paid:
         *
         * User      = 70%
         * Referral  = 0%
         * Platform  = 30%
         *
         * CPAlead metadata is stored by the service together
         * with the financial transaction.
         */
        try {

            $this->taskRewardService->completeOfferwallTask(
                $tracking,
                $payout,
                $leadId,
                $conversionMetadata
            );

        } catch (
            OfferwallAlreadyProcessedException $e
        ) {

            /*
             * Race condition / concurrent duplicate.
             *
             * The other request has already processed this
             * lead_id.
             */
            Log::info(
                'CPAlead concurrent duplicate ignored.',
                [
                    'tracking_id' =>
                        $tracking->tracking_id,

                    'lead_id' =>
                        $leadId,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Duplicate postback ignored.',
            ], 200);

        } catch (Throwable $e) {

            Log::error(
                'CPAlead postback processing failed.',
                [
                    'tracking_id' =>
                        $tracking->tracking_id,

                    'lead_id' =>
                        $leadId,

                    'payout' =>
                        $payout,

                    'error' =>
                        $e->getMessage(),

                    'exception' =>
                        get_class($e),
                ]
            );

            /*
             * Processing failure must return 500 so CPAlead
             * can retry the postback.
             */
            return response()->json([
                'success' => false,
                'message' => 'Postback processing failed.',
            ], 500);
        }

        /*
         * =====================================================
         * 13. Success
         * =====================================================
         *
         * At this point:
         *
         * - User wallet was credited.
         * - TaskUser was created.
         * - Referral was processed or redirected.
         * - Platform wallet was credited.
         * - Transaction metadata was stored.
         * - Database transaction was committed.
         */
        return response()->json([
            'success' => true,
            'message' => 'Postback processed successfully.',
        ], 200);
    }
}