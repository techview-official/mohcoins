<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskUser;
use App\Models\User;
use App\Models\OfferwallTracking;
use App\Models\Setting;
use App\Models\Transaction;
use App\Exceptions\OfferwallAlreadyProcessedException;
use App\Exceptions\ReferralCommissionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class TaskRewardService
{
    protected WalletService $walletService;
    protected ReferralService $referralService;

    public function __construct(
        WalletService $walletService,
        ReferralService $referralService
    ) {
        $this->walletService = $walletService;
        $this->referralService = $referralService;
    }

    /**
     * Complete an Offerwall conversion.
     *
     * A single OfferwallTracking can have multiple conversions.
     *
     * Each conversion uses its own external transaction ID.
     */
    public function completeOfferwallTask(
        OfferwallTracking $tracking,
        float $payout,
        string $externalTxId,
        array $metadata = []
    ): void {
        $payout = round($payout, 2);
        $externalTxId = trim($externalTxId);

        if ($payout <= 0) {
            throw new Exception('Invalid offerwall payout.');
        }

        if ($externalTxId === '') {
            throw new Exception(
                'Invalid offerwall transaction ID.'
            );
        }

        DB::transaction(function () use (
            $tracking,
            $payout,
            $externalTxId,
            $metadata
        ) {

            /*
             * =====================================================
             * 1. Duplicate Protection
             * =====================================================
             */

            $userTransactionId =
                $externalTxId . '_user';

            if (
                Transaction::where(
                    'external_transaction_id',
                    $userTransactionId
                )->exists()
            ) {
                throw new OfferwallAlreadyProcessedException(
                    'Offerwall transaction already processed.'
                );
            }

            /*
             * =====================================================
             * 2. Lock Tracking
             * =====================================================
             */

            $freshTracking = OfferwallTracking::lockForUpdate()
                ->find($tracking->id);

            if (!$freshTracking) {
                throw new Exception(
                    'Tracking record not found.'
                );
            }

            if (empty($freshTracking->network)) {
                throw new Exception(
                    'Invalid offerwall network.'
                );
            }

            /*
             * =====================================================
             * 3. User and Task
             * =====================================================
             */

            $user = $freshTracking->user;
            $task = $freshTracking->task;

            if (!$user || !$task) {
                throw new Exception(
                    'Related user or task not found.'
                );
            }

            if ($user->status !== 'active') {
                throw new Exception(
                    'User account is not active.'
                );
            }

            if ($task->type !== 'offerwall') {
                throw new Exception(
                    'Invalid task type for offerwall reward.'
                );
            }

            /*
             * =====================================================
             * 4. Lock Task
             * =====================================================
             */

            $lockedTask = Task::lockForUpdate()
                ->find($task->id);

            if (!$lockedTask) {
                throw new Exception(
                    'Task not found.'
                );
            }

            if ($lockedTask->status !== 'active') {
                throw new Exception(
                    'This task is currently unavailable.'
                );
            }

            /*
             * =====================================================
             * 5. Total Limit
             * =====================================================
             */

            if (
                $lockedTask->total_limit !== null &&
                $lockedTask->completed_count >=
                    $lockedTask->total_limit
            ) {
                throw new Exception(
                    'This task has reached its total limit.'
                );
            }

            /*
             * =====================================================
             * 6. Daily Limit
             * =====================================================
             */

            if ($lockedTask->daily_limit !== null) {

                $todayCompleted = TaskUser::where(
                    'task_id',
                    $lockedTask->id
                )
                    ->where('status', 'completed')
                    ->whereDate(
                        'submitted_at',
                        now()->toDateString()
                    )
                    ->count();

                if (
                    $todayCompleted >=
                    $lockedTask->daily_limit
                ) {
                    throw new Exception(
                        'The daily limit for this task has been reached.'
                    );
                }
            }

            /*
             * =====================================================
             * 7. Commission Settings
             * =====================================================
             */

            $userPercent = (float) Setting::get(
                'user_task_commission_percent',
                70
            );

            $referralPercent = (float) Setting::get(
                'referral_commission_percent',
                10
            );

            if (
                $userPercent < 0 ||
                $userPercent > 100 ||
                $referralPercent < 0 ||
                $referralPercent > 100
            ) {
                throw new Exception(
                    'Invalid commission configuration.'
                );
            }

            if (
                ($userPercent + $referralPercent) > 100
            ) {
                throw new Exception(
                    'Commission percentages cannot exceed 100%.'
                );
            }

            /*
             * =====================================================
             * 8. Calculate Distribution
             * =====================================================
             */

            $userAmount = round(
                $payout * ($userPercent / 100),
                2
            );

            $referralAmount = round(
                $payout * ($referralPercent / 100),
                2
            );

            $platformAmount = round(
                $payout -
                $userAmount -
                $referralAmount,
                2
            );

            if (
                $userAmount < 0 ||
                $referralAmount < 0 ||
                $platformAmount < 0
            ) {
                throw new Exception(
                    'Invalid payout distribution.'
                );
            }

            /*
             * =====================================================
             * 9. Update Tracking Reward
             * =====================================================
             */

            $currentExpectedReward =
                (float) (
                    $freshTracking->expected_reward ?? 0
                );

            $freshTracking->update([
                'expected_reward' => round(
                    $currentExpectedReward + $payout,
                    2
                ),
            ]);

            /*
             * =====================================================
             * 10. Prepare Common Metadata
             * =====================================================
             *
             * Network-specific metadata is supplied by the
             * Postback Controller.
             *
             * Financial metadata is created here because this
             * service is the source of truth for the distribution.
             */

            $transactionMetadata = array_merge(
                [
                    'network' =>
                        $freshTracking->network,

                    'tracking_id' =>
                        $freshTracking->tracking_id,

                    'offerwall_tracking_id' =>
                        $freshTracking->id,

                    'external_transaction_id' =>
                        $externalTxId,

                    'payout' =>
                        $payout,

                    'user_amount' =>
                        $userAmount,

                    'referral_amount' =>
                        $referralAmount,

                    'platform_amount' =>
                        $platformAmount,

                    'user_percent' =>
                        $userPercent,

                    'referral_percent' =>
                        $referralPercent,
                ],
                $metadata
            );

            /*
             * =====================================================
             * 11. Pay User
             * =====================================================
             */

            $this->walletService->deposit(
                $user,
                $userAmount,
                'Offerwall reward: ' .
                    $lockedTask->title,
                Task::class,
                $lockedTask->id,
                $userTransactionId
            );

            $userTransaction =
                Transaction::where(
                    'external_transaction_id',
                    $userTransactionId
                )
                    ->lockForUpdate()
                    ->first();

            if (!$userTransaction) {
                throw new Exception(
                    'User reward transaction was not created.'
                );
            }

            $userTransaction->update([
                'payment_details' => array_merge(
                    $transactionMetadata,
                    [
                        'distribution_role' =>
                            'user',
                    ]
                ),
            ]);

            /*
             * =====================================================
             * 12. Create TaskUser
             * =====================================================
             */

            TaskUser::create([
                'user_id' =>
                    $user->id,

                'task_id' =>
                    $lockedTask->id,

                'status' =>
                    'completed',

                'reward_earned' =>
                    $userAmount,

                'external_transaction_id' =>
                    $userTransactionId,

                'submitted_at' =>
                    now(),

                'approved_at' =>
                    now(),
            ]);

            /*
             * =====================================================
             * 13. Referral
             * =====================================================
             */

            $paidReferralAmount = 0.0;
            $referralTransaction = null;

            if ($referralAmount > 0) {

                try {

                    $referralTransactionId =
                        $externalTxId . '_referral';

                    $this->referralService->giveTaskCommission(
                        $user,
                        $referralAmount,
                        $referralTransactionId
                    );

                    $paidReferralAmount =
                        $referralAmount;

                    $referralTransaction =
                        Transaction::where(
                            'external_transaction_id',
                            $referralTransactionId
                        )
                            ->lockForUpdate()
                            ->first();

                    if (!$referralTransaction) {
                        throw new Exception(
                            'Referral transaction was not created.'
                        );
                    }

                } catch (ReferralCommissionException $e) {

                    /*
                     * If referral cannot be paid,
                     * its share goes to the platform.
                     */

                    $paidReferralAmount = 0.0;

                    $platformAmount = round(
                        $platformAmount +
                        $referralAmount,
                        2
                    );

                    Log::info(
                        'Referral commission redirected to platform',
                        [
                            'user_id' =>
                                $user->id,

                            'tracking_id' =>
                                $freshTracking->id,

                            'external_tx_id' =>
                                $externalTxId,

                            'amount' =>
                                $referralAmount,

                            'reason' =>
                                $e->getMessage(),
                        ]
                    );
                }
            }

            /*
             * =====================================================
             * 14. Final Distribution Integrity Check
             * =====================================================
             */

            $distributedAmount = round(
                $userAmount +
                $paidReferralAmount +
                $platformAmount,
                2
            );

            if ($distributedAmount !== $payout) {
                throw new Exception(
                    'Payout distribution integrity check failed.'
                );
            }

            /*
             * Update metadata after final referral result.
             *
             * This is important because referral may have failed
             * and its amount may have moved to platform.
             */

            $transactionMetadata[
                'referral_amount'
            ] = $paidReferralAmount;

            $transactionMetadata[
                'platform_amount'
            ] = $platformAmount;

            $transactionMetadata[
                'platform_percent'
            ] = round(
                ($platformAmount / $payout) * 100,
                2
            );

            /*
             * User transaction must contain the final accounting
             * distribution.
             */

            $userTransaction->update([
                'payment_details' => array_merge(
                    $transactionMetadata,
                    [
                        'distribution_role' =>
                            'user',
                    ]
                ),
            ]);

            /*
             * =====================================================
             * 15. Update Referral Transaction Metadata
             * =====================================================
             */

            if ($referralTransaction) {

                $referralTransaction->update([
                    'payment_details' => array_merge(
                        $transactionMetadata,
                        [
                            'distribution_role' =>
                                'referral',
                        ]
                    ),
                ]);
            }

            /*
             * =====================================================
             * 16. Platform Wallet
             * =====================================================
             */

            $platformTransaction = null;

            if ($platformAmount > 0) {

                $superAdmin = User::where(
                    'role',
                    'superadmin'
                )
                    ->lockForUpdate()
                    ->first();

                if (!$superAdmin) {
                    throw new Exception(
                        'Super admin account not found.'
                    );
                }

                if ($superAdmin->status !== 'active') {
                    throw new Exception(
                        'Super admin account is not active.'
                    );
                }

                $platformTransactionId =
                    $externalTxId . '_platform';

                $this->walletService->deposit(
                    $superAdmin,
                    $platformAmount,
                    'Platform profit from offerwall tracking #' .
                        $freshTracking->id,
                    OfferwallTracking::class,
                    $freshTracking->id,
                    $platformTransactionId
                );

                $platformTransaction =
                    Transaction::where(
                        'external_transaction_id',
                        $platformTransactionId
                    )
                        ->lockForUpdate()
                        ->first();

                if (!$platformTransaction) {
                    throw new Exception(
                        'Platform transaction was not created.'
                    );
                }

                $platformTransaction->update([
                    'payment_details' => array_merge(
                        $transactionMetadata,
                        [
                            'distribution_role' =>
                                'platform',
                        ]
                    ),
                ]);
            }

            /*
             * =====================================================
             * 17. Tracking Status
             * =====================================================
             *
             * A tracking can receive multiple conversions.
             * Therefore we keep it pending.
             */

            if ($freshTracking->status !== 'pending') {
                throw new Exception(
                    'Invalid tracking status.'
                );
            }

            /*
             * =====================================================
             * 18. Increment Task Completion
             * =====================================================
             */

            $lockedTask->increment(
                'completed_count'
            );

            /*
             * =====================================================
             * 19. Log
             * =====================================================
             */

            Log::info(
                'Offerwall conversion completed',
                [
                    'network' =>
                        $freshTracking->network,

                    'tracking_id' =>
                        $freshTracking->id,

                    'tracking_code' =>
                        $freshTracking->tracking_id,

                    'user_id' =>
                        $user->id,

                    'task_id' =>
                        $lockedTask->id,

                    'payout' =>
                        $payout,

                    'user_amount' =>
                        $userAmount,

                    'referral_amount' =>
                        $paidReferralAmount,

                    'platform_amount' =>
                        $platformAmount,

                    'external_tx_id' =>
                        $externalTxId,
                ]
            );
        });
    }

    /**
     * Chargeback / reversal for an Offerwall conversion.
     */
    public function chargebackOfferwallTask(
        OfferwallTracking $tracking,
        string $externalTxId
    ): void {
        $externalTxId = trim($externalTxId);

        if ($externalTxId === '') {
            throw new Exception(
                'Invalid offerwall transaction ID.'
            );
        }

        DB::transaction(function () use (
            $tracking,
            $externalTxId
        ) {

            /*
             * =====================================================
             * 1. Lock Tracking
             * =====================================================
             */

            $freshTracking = OfferwallTracking::lockForUpdate()
                ->find($tracking->id);

            if (!$freshTracking) {
                throw new Exception(
                    'Tracking record not found.'
                );
            }

            if (empty($freshTracking->network)) {
                throw new Exception(
                    'Invalid offerwall network.'
                );
            }

            /*
             * =====================================================
             * 2. Find Original Transactions
             * =====================================================
             */

            $transactionIds = [
                $externalTxId . '_user',
                $externalTxId . '_referral',
                $externalTxId . '_platform',
            ];

            $transactions = Transaction::whereIn(
                'external_transaction_id',
                $transactionIds
            )
                ->lockForUpdate()
                ->get();

            if ($transactions->isEmpty()) {
                throw new Exception(
                    'Original offerwall transactions not found.'
                );
            }

            /*
             * =====================================================
             * 3. Validate Metadata
             * =====================================================
             */

            foreach ($transactions as $transaction) {

                $metadata =
                    $transaction->payment_details ?? [];

                if (
                    data_get($metadata, 'network') !==
                    $freshTracking->network
                ) {
                    throw new Exception(
                        'Offerwall transaction network mismatch.'
                    );
                }

                if (
                    data_get($metadata, 'tracking_id') !==
                    $freshTracking->tracking_id
                ) {
                    throw new Exception(
                        'Offerwall transaction tracking mismatch.'
                    );
                }

                if (
                    data_get(
                        $metadata,
                        'external_transaction_id'
                    ) !== $externalTxId
                ) {
                    throw new Exception(
                        'Offerwall transaction ID mismatch.'
                    );
                }
            }

            /*
             * =====================================================
             * 4. Check Existing Reversals
             * =====================================================
             */

            foreach ($transactions as $transaction) {

                $reversalId =
                    $transaction->external_transaction_id .
                    '_reversal';

                if (
                    Transaction::where(
                        'external_transaction_id',
                        $reversalId
                    )->exists()
                ) {
                    throw new OfferwallAlreadyProcessedException(
                        'Offerwall chargeback already processed.'
                    );
                }
            }

            /*
             * =====================================================
             * 5. Reverse Actual Paid Amounts
             * =====================================================
             */

            $reversedAmount = 0.0;

            foreach ($transactions as $transaction) {

                $amount = round(
                    (float) $transaction->amount,
                    2
                );

                if ($amount <= 0) {
                    continue;
                }

                $user = User::lockForUpdate()
                    ->find($transaction->user_id);

                if (!$user) {
                    throw new Exception(
                        'User for chargeback transaction not found.'
                    );
                }

                $reversalId =
                    $transaction->external_transaction_id .
                    '_reversal';

                $this->walletService->reverse(
                    $user,
                    $amount,
                    'Offerwall chargeback: ' .
                        $externalTxId,
                    Transaction::class,
                    $transaction->id,
                    $reversalId
                );

                $reversalTransaction =
                    Transaction::where(
                        'external_transaction_id',
                        $reversalId
                    )
                        ->lockForUpdate()
                        ->first();

                if (!$reversalTransaction) {
                    throw new Exception(
                        'Chargeback reversal transaction was not created.'
                    );
                }

                $reversalTransaction->update([
                    'payment_details' => [
                        'network' =>
                            $freshTracking->network,

                        'tracking_id' =>
                            $freshTracking->tracking_id,

                        'offerwall_tracking_id' =>
                            $freshTracking->id,

                        'external_transaction_id' =>
                            $externalTxId,

                        'original_transaction_id' =>
                            $transaction->id,

                        'original_external_transaction_id' =>
                            $transaction->external_transaction_id,

                        'distribution_role' =>
                            data_get(
                                $transaction->payment_details,
                                'distribution_role'
                            ),

                        'reversed_amount' =>
                            $amount,
                    ],
                ]);

                $reversedAmount = round(
                    $reversedAmount + $amount,
                    2
                );
            }

            /*
             * =====================================================
             * 6. Verify Reversal Amount
             * =====================================================
             */

            $originalAmount = round(
                $transactions->sum(
                    fn (Transaction $transaction) =>
                        (float) $transaction->amount
                ),
                2
            );

            if ($reversedAmount !== $originalAmount) {
                throw new Exception(
                    'Chargeback amount integrity check failed.'
                );
            }

            /*
             * =====================================================
             * 7. Log
             * =====================================================
             */

            Log::warning(
                'Offerwall chargeback completed',
                [
                    'network' =>
                        $freshTracking->network,

                    'tracking_id' =>
                        $freshTracking->id,

                    'tracking_code' =>
                        $freshTracking->tracking_id,

                    'external_tx_id' =>
                        $externalTxId,

                    'original_amount' =>
                        $originalAmount,

                    'reversed_amount' =>
                        $reversedAmount,

                    'transaction_count' =>
                        $transactions->count(),
                ]
            );
        });
    }
}