<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OfferwallTracking;
use App\Models\Setting;
use App\Services\TaskRewardService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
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
         * 3. Validate Postback Password
         * =====================================================
         *
         * CPAlead sends:
         *
         * password={password}
         *
         * The password must match the secret stored in our
         * database.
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
                    'ip' => $request->ip(),
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Invalid postback password.',
            ], 403);
        }

        /*
         * =====================================================
         * 4. Read CPAlead Parameters
         * =====================================================
         */
        $subId = trim((string) $request->query(
            'subid',
            ''
        ));

        $leadId = trim((string) $request->query(
            'lead_id',
            ''
        ));

        $campaignId = trim((string) $request->query(
            'campaign_id',
            ''
        ));

        $campaignName = trim((string) $request->query(
            'campaign_name',
            ''
        ));

        $payout = (float) $request->query(
            'payout',
            0
        );

        $eventKey = trim((string) $request->query(
            'event_key',
            ''
        ));

        $eventName = trim((string) $request->query(
            'event_name',
            ''
        ));

        $eventPayout = $request->query(
            'event_payout'
        );

        $countryIso = trim((string) $request->query(
            'country_iso',
            ''
        ));

        $ipAddress = trim((string) $request->query(
            'ip_address',
            ''
        ));

        $gatewayId = trim((string) $request->query(
            'gateway_id',
            ''
        ));

        /*
         * =====================================================
         * 5. Validate Required Parameters
         * =====================================================
         */
        if ($subId === '') {
            Log::warning(
                'CPAlead postback rejected: missing subid.'
            );

            return response()->json([
                'success' => false,
                'message' => 'Missing subid.',
            ], 400);
        }

        if ($leadId === '') {
            Log::warning(
                'CPAlead postback rejected: missing lead_id.',
                [
                    'subid' => $subId,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Missing lead_id.',
            ], 400);
        }

        if ($payout <= 0) {
            Log::warning(
                'CPAlead postback rejected: invalid payout.',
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
         * 6. Find Offerwall Tracking
         * =====================================================
         *
         * CPAlead receives our tracking_id as:
         *
         * ?subid=off_xxxxxxxxx
         *
         * Therefore subid maps to tracking_id.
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
         * 7. Build Conversion Metadata
         * =====================================================
         *
         * TaskRewardService is responsible for the financial
         * transaction.
         *
         * CPAlead-specific information is kept here for logging
         * and transaction metadata.
         */
        $conversionMetadata = [
            'campaign_id' => $campaignId,
            'campaign_name' => $campaignName,
            'event_key' => $eventKey,
            'event_name' => $eventName,
            'event_payout' => $eventPayout,
            'country_iso' => $countryIso,
            'ip_address' => $ipAddress,
            'gateway_id' => $gatewayId,
        ];

        /*
         * =====================================================
         * 8. Log Incoming Postback
         * =====================================================
         */
        Log::info(
            'CPAlead postback received.',
            [
                'tracking_id' => $tracking->tracking_id,
                'tracking_record_id' => $tracking->id,
                'lead_id' => $leadId,
                'payout' => $payout,
                'campaign_id' => $campaignId,
                'event_key' => $eventKey,
                'event_name' => $eventName,
            ]
        );

        /*
         * =====================================================
         * 9. Complete Offerwall Conversion
         * =====================================================
         *
         * lead_id becomes our external transaction ID.
         *
         * TaskRewardService then creates:
         *
         * {lead_id}_user
         * {lead_id}_referral
         * {lead_id}_platform
         */
        try {

            $this->taskRewardService->completeOfferwallTask(
                $tracking,
                $payout,
                $leadId
            );

        } catch (Throwable $e) {

            Log::error(
                'CPAlead postback processing failed.',
                [
                    'tracking_id' => $tracking->tracking_id,
                    'lead_id' => $leadId,
                    'payout' => $payout,
                    'error' => $e->getMessage(),
                ]
            );

            /*
             * Return 500 so CPAlead can retry the postback.
             *
             * We do NOT return 200 for a real processing failure,
             * because doing so could cause the conversion to be
             * considered delivered while our wallet transaction
             * was not completed.
             */
            return response()->json([
                'success' => false,
                'message' => 'Postback processing failed.',
            ], 500);
        }

        /*
         * =====================================================
         * 10. Save CPAlead Metadata
         * =====================================================
         *
         * The financial transactions were already created by
         * TaskRewardService.
         *
         * We attach CPAlead-specific information to all three
         * transactions belonging to this conversion.
         */
        try {

            $transactionIds = [
                $leadId . '_user',
                $leadId . '_referral',
                $leadId . '_platform',
            ];

            $transactions =
                \App\Models\Transaction::whereIn(
                    'external_transaction_id',
                    $transactionIds
                )->get();

            foreach ($transactions as $transaction) {

                $paymentDetails =
                    $transaction->payment_details ?? [];

                $transaction->update([
                    'payment_details' => array_merge(
                        $paymentDetails,
                        [
                            'cpalead' =>
                                $conversionMetadata,
                        ]
                    ),
                ]);
            }

        } catch (Throwable $e) {

            /*
             * The financial transaction has already succeeded.
             *
             * Do not reverse it here just because metadata logging
             * failed.
             *
             * Log the problem for investigation.
             */
            Log::error(
                'CPAlead metadata update failed after successful reward.',
                [
                    'tracking_id' => $tracking->tracking_id,
                    'lead_id' => $leadId,
                    'error' => $e->getMessage(),
                ]
            );
        }

        /*
         * =====================================================
         * 11. Return HTTP 200
         * =====================================================
         *
         * CPAlead recommends returning a normal HTTP 2xx quickly
         * after successful processing.
         */
        return response()->json([
            'success' => true,
            'message' => 'Postback processed successfully.',
        ], 200);
    }
}