<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskUser;
use App\Models\User;
use App\Models\OfferwallTracking;
use App\Models\Setting;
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
     * پردازش تکمیل آفروال (فراخوانی از وب‌هوک یا شبیه‌ساز)
     */
    public function completeOfferwallTask(
        OfferwallTracking $tracking,
        float $payout,
        string $externalTxId
    ): void {
        $payout = round($payout, 2);

        if ($payout <= 0) {
            throw new Exception('Invalid offerwall payout.');
        }

        DB::transaction(function () use ($tracking, $payout, $externalTxId) {
            $freshTracking = OfferwallTracking::lockForUpdate()
                ->find($tracking->id);

            if (!$freshTracking) {
                throw new Exception('Tracking record not found.');
            }

            if ($freshTracking->status !== 'pending') {
                throw new OfferwallAlreadyProcessedException(
                    'Tracking already processed.'
                );
            }

            $user = $freshTracking->user;
            $task = $freshTracking->task;

            if (!$user || !$task) {
                throw new Exception('Related user or task not found.');
            }

            if ($user->status !== 'active') {
                throw new Exception('User account is not active.');
            }

            /*
             * قفل Task برای جلوگیری از Race Condition
             * هنگام بررسی و افزایش completed_count
             */
            $lockedTask = Task::lockForUpdate()->find($task->id);

            if (!$lockedTask) {
                throw new Exception('Task not found.');
            }

            if ($lockedTask->status !== 'active') {
                throw new Exception('This task is currently unavailable.');
            }

            /*
             * بررسی ظرفیت کلی
             */
            if (
                $lockedTask->total_limit !== null &&
                $lockedTask->completed_count >= $lockedTask->total_limit
            ) {
                throw new Exception('This task has reached its total limit.');
            }

            /*
             * بررسی تعداد تکمیل توسط کاربر
             */
            if ($lockedTask->max_per_user !== null) {
                $completedCount = TaskUser::where('user_id', $user->id)
                    ->where('task_id', $lockedTask->id)
                    ->where('status', 'completed')
                    ->count();

                if ($completedCount >= $lockedTask->max_per_user) {
                    throw new Exception(
                        'You have reached the maximum allowed limit for this task.'
                    );
                }
            }

            /*
             * بررسی محدودیت روزانه
             */
            if ($lockedTask->daily_limit !== null) {
                $todayCompleted = TaskUser::where('task_id', $lockedTask->id)
                    ->where('status', 'completed')
                    ->whereDate('submitted_at', now()->toDateString())
                    ->count();

                if ($todayCompleted >= $lockedTask->daily_limit) {
                    throw new Exception(
                        'The daily limit for this task has been reached.'
                    );
                }
            }

            /*
             * خواندن درصدها از Settings
             */
            $userPercent = (float) Setting::get(
                'user_task_commission_percent',
                80
            );

            $referralPercent = (float) Setting::get(
                'referral_commission_percent',
                10
            );

            if ($userPercent < 0 || $referralPercent < 0) {
                throw new Exception('Invalid commission configuration.');
            }

            if (($userPercent + $referralPercent) > 100) {
                throw new Exception(
                    'Commission percentages cannot exceed 100%.'
                );
            }

            /*
             * محاسبه سهم‌ها
             */
            $userAmount = round(
                $payout * ($userPercent / 100),
                2
            );

            $referralAmount = round(
                $payout * ($referralPercent / 100),
                2
            );

            /*
             * سهم اولیه پلتفرم
             */
            $platformAmount = round(
                $payout - $userAmount - $referralAmount,
                2
            );

            if ($userAmount < 0 || $referralAmount < 0 || $platformAmount < 0) {
                throw new Exception('Invalid payout distribution.');
            }

            /*
             * ذخیره مبلغ واقعی دریافتی از Offerwall
             */
            $freshTracking->update([
                'expected_reward' => $payout,
            ]);

            /*
             * پرداخت سهم کاربر
             */
            $userTransactionId = $externalTxId . '_user';

            $this->walletService->deposit(
                $user,
                $userAmount,
                'Offerwall reward: ' . $lockedTask->title,
                Task::class,
                $lockedTask->id,
                $userTransactionId
            );

            /*
             * ثبت تکمیل TaskUser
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
             * پرداخت سهم معرف
             *
             * اگر معرف وجود نداشته باشد یا قابل پرداخت نباشد،
             * سهم او به پلتفرم برمی‌گردد.
             */
            $paidReferralAmount = 0.0;

            if ($referralAmount > 0) {
                try {
                    $this->referralService->giveTaskCommission(
                        $user,
                        $referralAmount,
                        $externalTxId . '_referral'
                    );

                    /*
                     * کمیسیون واقعاً پرداخت شد.
                     * پس paidReferralAmount برابر با referralAmount می‌شود
                     * و platformAmount دست‌نخورده باقی می‌ماند.
                     */
                    $paidReferralAmount = $referralAmount;

                } catch (ReferralCommissionException $e) {
                    /*
                     * معرف وجود ندارد یا کمیسیون قابل پرداخت نیست.
                     * بنابراین سهم معرف به پلتفرم می‌رسد.
                     */
                    $paidReferralAmount = 0.0;
                    $platformAmount = round(
                        $platformAmount + $referralAmount,
                        2
                    );

                    Log::info('Referral commission redirected to platform', [
                        'user_id'       => $user->id,
                        'tracking_id'   => $freshTracking->id,
                        'amount'        => $referralAmount,
                        'reason'        => $e->getMessage(),
                    ]);
                }
            }

            /*
             * کنترل نهایی حسابداری
             *
             * مجموع سه سهم باید دقیقاً برابر payout باشد.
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
             * سود پلتفرم به Super Admin
             */
            if ($platformAmount > 0) {
                $superAdmin = User::where('role', 'superadmin')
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

                $this->walletService->deposit(
                    $superAdmin,
                    $platformAmount,
                    'Platform profit from offerwall tracking #' .
                        $freshTracking->id,
                    OfferwallTracking::class,
                    $freshTracking->id,
                    $externalTxId . '_platform'
                );
            }

            /*
             * تکمیل Tracking
             */
            $freshTracking->update([
                'status'                  => 'completed',
                'external_transaction_id' => $externalTxId,
            ]);

            /*
             * افزایش تعداد تکمیل Task
             */
            $lockedTask->increment('completed_count');

            Log::info('Offerwall payout completed', [
                'tracking_id'    => $freshTracking->id,
                'user_id'        => $user->id,
                'task_id'        => $lockedTask->id,
                'payout'         => $payout,
                'user_amount'    => $userAmount,
                'referral_amount'=> $paidReferralAmount,
                'platform_amount'=> $platformAmount,
                'external_tx_id' => $externalTxId,
            ]);
        });
    }
}