<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OfferwallTracking;
use App\Services\TaskRewardService;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class OfferwallGGPostbackController extends Controller
{
    public function __construct(
        protected TaskRewardService $taskRewardService
    ) {
    }

    public function handle(Request $request)
    {
        /*
         * =====================================================
         * 1. Load Offerwall.GG Configuration
         * =====================================================
         */
        $config = SettingService::getOfferwallNetwork('gg');

        if (
            !is_array($config) ||
            empty($config['is_active'])
        ) {
            Log::warning(
                'Offerwall.GG postback received while network is inactive.'
            );

            return response()->json([
                'success' => false,
                'message' => 'Offerwall.GG is inactive.',
            ], 400);
        }

        /*
         * =====================================================
         * 2. Validate Secret Configuration
         * =====================================================
         */
        if (empty($config['secret'])) {
            Log::error(
                'Offerwall.GG secret is not configured.'
            );

            return response()->json([
                'success' => false,
                'message' => 'Offerwall.GG configuration error.',
            ], 500);
        }

        /*
         * =====================================================
         * 3. Read Postback Parameters
         * =====================================================
         *
         * GG supports both canonical parameter names and
         * documented aliases.
         *
         * Canonical:
         * userId
         * transactionId
         * currencyAmount
         * offerId
         * offerName
         * goalId
         * status
         * test
         * signature
         *
         * Aliases:
         * user / user_id / subid
         * tx / txid / trans_id
         * amount / points / reward
         * offer_id
         * sig / hash
         */
        $userId = (string) (
            $request->input('userId')
            ?? $request->input('user_id')
            ?? $request->input('user')
            ?? $request->input('subid')
            ?? ''
        );

        $transactionId = (string) (
            $request->input('transactionId')
            ?? $request->input('tx')
            ?? $request->input('txid')
            ?? $request->input('trans_id')
            ?? ''
        );

        $currencyAmount = (string) (
            $request->input('currencyAmount')
            ?? $request->input('amount')
            ?? $request->input('points')
            ?? $request->input('reward')
            ?? ''
        );

        $offerId = (string) (
            $request->input('offerId')
            ?? $request->input('offer_id')
            ?? ''
        );

        $offerName = (string) (
            $request->input('offerName')
            ?? ''
        );

        $goalId = (string) (
            $request->input('goalId')
            ?? ''
        );

        $status = strtolower(
            trim(
                (string) $request->input('status', '')
            )
        );

        $test = (string) $request->input(
            'test',
            '0'
        );

        $signature = (string) (
            $request->input('signature')
            ?? $request->input('sig')
            ?? $request->input('hash')
            ?? ''
        );

        /*
         * =====================================================
         * 4. Validate Required Parameters
         * =====================================================
         */
        if (
            $userId === '' ||
            $transactionId === '' ||
            $currencyAmount === '' ||
            $signature === ''
        ) {
            Log::warning(
                'Offerwall.GG postback missing required parameters.',
                [
                    'user_id' =>
                        $userId,

                    'transaction_id' =>
                        $transactionId,

                    'currency_amount' =>
                        $currencyAmount,

                    'status' =>
                        $status,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Missing required parameters.',
            ], 400);
        }

        /*
         * =====================================================
         * 5. Validate Status
         * =====================================================
         *
         * GG officially sends:
         *
         * credited
         * reversed
         */
        if (
            $status !== 'credited' &&
            $status !== 'reversed'
        ) {
            Log::warning(
                'Unknown Offerwall.GG postback status.',
                [
                    'user_id' =>
                        $userId,

                    'transaction_id' =>
                        $transactionId,

                    'status' =>
                        $status,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Unknown postback status.',
            ], 400);
        }

        /*
         * =====================================================
         * 6. Validate Currency Amount Format
         * =====================================================
         */
        if (!is_numeric($currencyAmount)) {
            Log::warning(
                'Invalid Offerwall.GG currency amount.',
                [
                    'user_id' =>
                        $userId,

                    'transaction_id' =>
                        $transactionId,

                    'currency_amount' =>
                        $currencyAmount,

                    'status' =>
                        $status,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Invalid currency amount.',
            ], 400);
        }

        $numericAmount = (float) $currencyAmount;

        /*
         * =====================================================
         * 7. Validate Amount According To Status
         * =====================================================
         *
         * credited:
         *     currencyAmount MUST be positive.
         *
         * reversed:
         *     currencyAmount MUST be negative.
         *
         * The negative amount from GG is NOT deposited into
         * the wallet. The chargeback service reverses the
         * original transactions using the amounts stored
         * in our own database.
         */
        if (
            $status === 'credited' &&
            $numericAmount <= 0
        ) {
            Log::warning(
                'Offerwall.GG credited callback has invalid amount.',
                [
                    'user_id' =>
                        $userId,

                    'transaction_id' =>
                        $transactionId,

                    'currency_amount' =>
                        $currencyAmount,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Invalid credited amount.',
            ], 400);
        }

        if (
            $status === 'reversed' &&
            $numericAmount >= 0
        ) {
            Log::warning(
                'Offerwall.GG reversed callback has invalid amount.',
                [
                    'user_id' =>
                        $userId,

                    'transaction_id' =>
                        $transactionId,

                    'currency_amount' =>
                        $currencyAmount,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Invalid reversed amount.',
            ], 400);
        }

        /*
         * =====================================================
         * 8. Verify Signature
         * =====================================================
         *
         * GG signs exactly:
         *
         * userId:transactionId:currencyAmount
         *
         * IMPORTANT:
         * For a reversal, the negative currencyAmount MUST
         * remain exactly as received when calculating the
         * signature.
         */
        $signaturePayload =
            $userId .
            ':' .
            $transactionId .
            ':' .
            $currencyAmount;

        $expectedSignature = hash_hmac(
            'sha256',
            $signaturePayload,
            $config['secret']
        );

        if (!hash_equals(
            $expectedSignature,
            $signature
        )) {
            Log::warning(
                'Invalid Offerwall.GG postback signature.',
                [
                    'user_id' =>
                        $userId,

                    'transaction_id' =>
                        $transactionId,

                    'status' =>
                        $status,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Invalid signature.',
            ], 403);
        }

        /*
         * =====================================================
         * 9. Test Callback
         * =====================================================
         *
         * GG test callbacks are correctly signed but must
         * NEVER modify the wallet.
         *
         * Signature is verified BEFORE this point.
         */
        if ($test === '1') {
            Log::info(
                'Offerwall.GG test postback received.',
                [
                    'user_id' =>
                        $userId,

                    'transaction_id' =>
                        $transactionId,

                    'currency_amount' =>
                        $currencyAmount,

                    'status' =>
                        $status,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Test postback received.',
            ], 200);
        }

        /*
         * =====================================================
         * 10. Find Tracking
         * =====================================================
         */
        $tracking = OfferwallTracking::where(
            'tracking_id',
            $userId
        )
            ->where(
                'network',
                'gg'
            )
            ->first();

        if (!$tracking) {
            Log::warning(
                'Offerwall.GG tracking not found.',
                [
                    'user_id' =>
                        $userId,

                    'transaction_id' =>
                        $transactionId,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'Tracking not found.',
            ], 404);
        }

        /*
         * =====================================================
         * 11. Validate Related User
         * =====================================================
         */
        $user = $tracking->user;

        if (!$user) {
            Log::error(
                'Offerwall.GG tracking user not found.',
                [
                    'tracking_id' =>
                        $tracking->tracking_id,

                    'transaction_id' =>
                        $transactionId,
                ]
            );

            return response()->json([
                'success' => false,
                'message' => 'User not found.',
            ], 404);
        }

        /*
         * =====================================================
         * 12. Credited Conversion
         * =====================================================
         */
        if ($status === 'credited') {

            $payout = round(
                $numericAmount,
                2
            );

            try {

                $conversionMetadata = [
                    'gg' => [
                        'user_id' =>
                            $userId,

                        'transaction_id' =>
                            $transactionId,

                        'currency_amount' =>
                            $currencyAmount,

                        'offer_id' =>
                            $offerId,

                        'offer_name' =>
                            $offerName,

                        'goal_id' =>
                            $goalId,

                        'status' =>
                            $status,

                        'test' =>
                            $test,
                    ],
                ];

                $this->taskRewardService
                    ->completeOfferwallTask(
                        $tracking,
                        $payout,
                        $transactionId,
                        $conversionMetadata
                    );

            } catch (
                \App\Exceptions\OfferwallAlreadyProcessedException $e
            ) {

                /*
                 * GG may retry a callback.
                 *
                 * The conversion has already been durably
                 * processed, therefore return 200 so GG does
                 * not keep retrying it.
                 */
                Log::info(
                    'Offerwall.GG credited conversion already processed.',
                    [
                        'tracking_id' =>
                            $tracking->tracking_id,

                        'transaction_id' =>
                            $transactionId,

                        'user_id' =>
                            $user->id,
                    ]
                );

                return response()->json([
                    'success' => true,
                    'message' => 'Conversion already processed.',
                ], 200);

            } catch (Throwable $e) {

                /*
                 * Any real processing failure returns 500 so
                 * Offerwall.GG can retry the postback.
                 */
                Log::error(
                    'Offerwall.GG conversion processing failed.',
                    [
                        'tracking_id' =>
                            $tracking->tracking_id,

                        'transaction_id' =>
                            $transactionId,

                        'user_id' =>
                            $user->id,

                        'payout' =>
                            $payout,

                        'error' =>
                            $e->getMessage(),

                        'exception' =>
                            get_class($e),
                    ]
                );

                return response()->json([
                    'success' => false,
                    'message' => 'Conversion processing failed.',
                ], 500);
            }

            Log::info(
                'Offerwall.GG conversion processed successfully.',
                [
                    'tracking_id' =>
                        $tracking->tracking_id,

                    'transaction_id' =>
                        $transactionId,

                    'user_id' =>
                        $user->id,

                    'payout' =>
                        $payout,

                    'offer_id' =>
                        $offerId,

                    'offer_name' =>
                        $offerName,

                    'goal_id' =>
                        $goalId,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Conversion processed.',
            ], 200);
        }

        /*
         * =====================================================
         * 13. Reversed Conversion
         * =====================================================
         *
         * GG sends the SAME transactionId used by the
         * original credited conversion.
         *
         * currencyAmount is negative, but we do NOT pass
         * that negative amount into the wallet.
         *
         * chargebackOfferwallTask() finds the original
         * transactions and reverses the actual amounts that
         * were previously paid.
         */
        if ($status === 'reversed') {

            try {

                $this->taskRewardService
                    ->chargebackOfferwallTask(
                        $tracking,
                        $transactionId
                    );

            } catch (
                \App\Exceptions\OfferwallAlreadyProcessedException $e
            ) {

                /*
                 * A repeated reversal should be acknowledged.
                 * The original reversal already exists.
                 */
                Log::info(
                    'Offerwall.GG chargeback already processed.',
                    [
                        'tracking_id' =>
                            $tracking->tracking_id,

                        'transaction_id' =>
                            $transactionId,

                        'user_id' =>
                            $user->id,
                    ]
                );

                return response()->json([
                    'success' => true,
                    'message' => 'Chargeback already processed.',
                ], 200);

            } catch (Throwable $e) {

                /*
                 * Any real chargeback failure returns 500 so
                 * GG can retry it.
                 */
                Log::error(
                    'Offerwall.GG chargeback processing failed.',
                    [
                        'tracking_id' =>
                            $tracking->tracking_id,

                        'transaction_id' =>
                            $transactionId,

                        'user_id' =>
                            $user->id,

                        'currency_amount' =>
                            $currencyAmount,

                        'error' =>
                            $e->getMessage(),

                        'exception' =>
                            get_class($e),
                    ]
                );

                return response()->json([
                    'success' => false,
                    'message' => 'Chargeback processing failed.',
                ], 500);
            }

            Log::warning(
                'Offerwall.GG chargeback processed successfully.',
                [
                    'tracking_id' =>
                        $tracking->tracking_id,

                    'transaction_id' =>
                        $transactionId,

                    'user_id' =>
                        $user->id,

                    'currency_amount' =>
                        $currencyAmount,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Chargeback processed.',
            ], 200);
        }

        /*
         * This point should never be reached because status
         * was validated earlier.
         */
        return response()->json([
            'success' => false,
            'message' => 'Invalid postback status.',
        ], 400);
    }
}