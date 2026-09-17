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
     * پردازش یک conversion موفق Monlix
     *
     * هر transactionId مونلیکس یک conversion مستقل است.
     *
     * یک OfferwallTracking می‌تواند چندین conversion داشته باشد.
     */
    public function completeOfferwallTask(
        OfferwallTracking $tracking,
        float $payout,
        string $externalTxId
    ): void {
        $payout = round($payout, 2);
        $externalTxId = trim($externalTxId);

        if ($payout <= 0) {
            throw new Exception('Invalid offerwall payout.');
        }

        if ($externalTxId === '') {
            throw new Exception('Invalid offerwall transaction ID.');
        }

        DB::transaction(function () use (
            $tracking,
            $payout,
            $externalTxId
        ) {

            /*
             * =====================================================
             * 1. Duplicate Protection
             * =====================================================
             *
             * هر conversion سه transaction احتمالی دارد:
             *
             * transactionId_user
             * transactionId_referral
             * transactionId_platform
             *
             * وجود transaction کاربر یعنی conversion قبلاً
             * به صورت کامل پردازش شده است.
             */
            $userTransactionId = $externalTxId . '_user';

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
             *
             * Tracking فقط session/subId است.
             *
             * بنابراین وضعیت آن نباید جلوی conversionهای بعدی
             * همان tracking را بگیرد.
             */
            $freshTracking = OfferwallTracking::lockForUpdate()
                ->find($tracking->id);

            if (!$freshTracking) {
                throw new Exception(
                    'Tracking record not found.'
                );
            }

            if ($freshTracking->network !== 'monlix') {
                throw new Exception(
                    'Invalid offerwall network.'
                );
            }

            /*
             * =====================================================
             * 3. User و Task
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
             *
             * هر conversion یک completion محسوب می‌شود.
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
             *
             * Daily limit در سطح Task حفظ می‌شود.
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
             *
             * پیش‌فرض:
             *
             * User     = 70%
             * Referral = 10%
             * Platform = باقی‌مانده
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
             *
             * expected_reward در Tracking نشان‌دهنده مبلغ
             * payout مربوط به این offerwall session است.
             *
             * چون ممکن است چند conversion وجود داشته باشد،
             * آن را به آخرین payout محدود نمی‌کنیم.
             *
             * اگر مقدار قبلی وجود داشته باشد، مبلغ جدید به آن
             * اضافه می‌شود.
             */
            $currentExpectedReward =
                (float) ($freshTracking->expected_reward ?? 0);

            $freshTracking->update([
                'expected_reward' => round(
                    $currentExpectedReward + $payout,
                    2
                ),
            ]);

            /*
             * =====================================================
             * 10. Pay User
             * =====================================================
             */
            $this->walletService->deposit(
                $user,
                $userAmount,
                'Offerwall reward: ' . $lockedTask->title,
                Task::class,
                $lockedTask->id,
                $userTransactionId
            );

            /*
             * پیدا کردن Transaction ایجادشده برای ذخیره metadata.
             */
            $userTransaction = Transaction::where(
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

            /*
             * =====================================================
             * 11. TaskUser
             * =====================================================
             *
             * هر conversion یک TaskUser مستقل دارد.
             */
            TaskUser::create([
                'user_id'                 => $user->id,
                'task_id'                 => $lockedTask->id,
                'status'                  => 'completed',
                'reward_earned'           => $userAmount,
                'external_transaction_id' => $userTransactionId,
                'submitted_at'            => now(),
                'approved_at'             => now(),
            ]);

            /*
             * =====================================================
             * 12. Referral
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
                     * اگر Referral قابل پرداخت نبود،
                     * سهم آن به Platform منتقل می‌شود.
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
                            'user_id'       => $user->id,
                            'tracking_id'   => $freshTracking->id,
                            'external_tx_id'=> $externalTxId,
                            'amount'        => $referralAmount,
                            'reason'        => $e->getMessage(),
                        ]
                    );
                }
            }

            /*
             * =====================================================
             * 13. Accounting Integrity Check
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
             * =====================================================
             * 14. Platform Wallet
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
            }

            /*
             * =====================================================
             * 15. Save Financial Metadata
             * =====================================================
             *
             * این اطلاعات برای chargeback بسیار مهم است.
             *
             * در آینده اگر Commission Settings تغییر کند،
             * chargeback نباید بر اساس تنظیمات جدید محاسبه شود.
             */
            $transactionMetadata = [
                'network'          => 'monlix',
                'tracking_id'      => $freshTracking->tracking_id,
                'offerwall_tracking_id' => $freshTracking->id,
                'monlix_transaction_id' => $externalTxId,
                'payout'           => $payout,
                'user_amount'      => $userAmount,
                'referral_amount'  => $paidReferralAmount,
                'platform_amount'  => $platformAmount,
                'user_percent'     => $userPercent,
                'referral_percent' => $referralPercent,
            ];

            $userTransaction->update([
                'payment_details' => array_merge(
                    $userTransaction->payment_details ?? [],
                    $transactionMetadata,
                    [
                        'distribution_role' => 'user',
                    ]
                ),
            ]);

            if ($referralTransaction) {

                $referralTransaction->update([
                    'payment_details' => array_merge(
                        $referralTransaction->payment_details ?? [],
                        $transactionMetadata,
                        [
                            'distribution_role' => 'referral',
                        ]
                    ),
                ]);
            }

            if ($platformTransaction) {

                $platformTransaction->update([
                    'payment_details' => array_merge(
                        $platformTransaction->payment_details ?? [],
                        $transactionMetadata,
                        [
                            'distribution_role' => 'platform',
                        ]
                    ),
                ]);
            }

            /*
             * =====================================================
             * 16. Update Tracking Status
             * =====================================================
             *
             * Tracking می‌تواند conversionهای متعدد داشته باشد.
             *
             * بنابراین بعد از اولین conversion هم لازم نیست
             * آن را completed کنیم.
             *
             * status فعلی pending را حفظ می‌کنیم تا زمانی که
             * برای session پایان مشخصی تعریف شود.
             */
            if ($freshTracking->status !== 'pending') {
                throw new Exception(
                    'Invalid tracking status.'
                );
            }

            /*
             * =====================================================
             * 17. Increment Task Completion
             * =====================================================
             */
            $lockedTask->increment(
                'completed_count'
            );

            /*
             * =====================================================
             * 18. Log
             * =====================================================
             */
            Log::info(
                'Monlix offerwall conversion completed',
                [
                    'tracking_id'      => $freshTracking->id,
                    'tracking_code'    => $freshTracking->tracking_id,
                    'user_id'          => $user->id,
                    'task_id'          => $lockedTask->id,
                    'payout'           => $payout,
                    'user_amount'      => $userAmount,
                    'referral_amount'  => $paidReferralAmount,
                    'platform_amount'  => $platformAmount,
                    'external_tx_id'   => $externalTxId,
                ]
            );
        });
    }

    /**
     * پردازش Chargeback / Invalid Conversion از Monlix
     *
     * Monlix:
     * status = 2
     *
     * این متد مبلغ‌های واقعی پرداخت‌شده را از روی Transactionهای
     * همان conversion پیدا می‌کند و برمی‌گرداند.
     *
     * درصدهای فعلی Commission Settings هرگز دوباره محاسبه نمی‌شوند.
     */
    public function chargebackOfferwallTask(
        string $externalTxId
    ): void {
        $externalTxId = trim($externalTxId);

        if ($externalTxId === '') {
            throw new Exception(
                'Invalid offerwall transaction ID.'
            );
        }

        DB::transaction(function () use ($externalTxId) {

            /*
             * =====================================================
             * 1. Find Original Transactions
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
             * 2. Check Existing Reversals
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
             * 3. Reverse Every Actual Payment
             * =====================================================
             *
             * مهم:
             *
             * از amount خود Transaction استفاده می‌کنیم.
             *
             * نه Commission Settings فعلی.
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
                    'Monlix chargeback: ' . $externalTxId,
                    Transaction::class,
                    $transaction->id,
                    $reversalId
                );

                /*
                 * Metadata روی reversal transaction.
                 */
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
                        'network' => 'monlix',
                        'monlix_transaction_id' => $externalTxId,
                        'original_transaction_id' => $transaction->id,
                        'original_external_transaction_id' =>
                            $transaction->external_transaction_id,
                        'distribution_role' =>
                            data_get(
                                $transaction->payment_details,
                                'distribution_role'
                            ),
                        'reversed_amount' => $amount,
                    ],
                ]);

                $reversedAmount =
                    round(
                        $reversedAmount + $amount,
                        2
                    );
            }

            /*
             * =====================================================
             * 4. Verify Chargeback Amount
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
             * 5. Log
             * =====================================================
             */
            Log::warning(
                'Monlix offerwall chargeback completed',
                [
                    'external_tx_id' => $externalTxId,
                    'original_amount'=> $originalAmount,
                    'reversed_amount'=> $reversedAmount,
                    'transaction_count' => $transactions->count(),
                ]
            );
        });
    }
}