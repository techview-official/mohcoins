<?php

namespace App\Services;

use App\Models\Referral;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Exceptions\ReferralCommissionException;
use Exception;

class ReferralService
{
    protected $walletService;

    public function __construct(WalletService $walletService)
    {
        $this->walletService = $walletService;
    }

    /**
     * پرداخت کمیسیون آماده‌شده به دعوت‌کننده
     *
     * این متد برای کمیسیون Offerwallها به‌صورت عمومی استفاده می‌شود.
     */
    public function giveTaskCommission(
        User $referredUser,
        float $commission,
        string $externalTransactionId
    ): void {
        $commission = round($commission, 2);

        if ($commission <= 0) {
            throw new ReferralCommissionException(
                'Invalid referral commission amount.'
            );
        }

        $referral = Referral::where(
            'referred_id',
            $referredUser->id
        )
            ->whereIn(
                'status',
                ['pending', 'active', 'rewarded']
            )
            ->latest('id')
            ->first();

        if (!$referral) {
            Log::info('No referral found for commission', [
                'referred_id' => $referredUser->id,
                'amount' => $commission,
            ]);

            throw new ReferralCommissionException(
                'No valid referral found for commission.'
            );
        }

        $referrer = User::find(
            $referral->referrer_id
        );

        if (!$referrer) {
            Log::warning('Referral referrer not found', [
                'referral_id' => $referral->id,
                'referrer_id' => $referral->referrer_id,
                'referred_id' => $referredUser->id,
            ]);

            throw new ReferralCommissionException(
                'Referral referrer not found.'
            );
        }

        if ($referrer->status !== 'active') {
            Log::warning(
                'Referral commission blocked for inactive referrer',
                [
                    'referral_id' => $referral->id,
                    'referrer_id' => $referrer->id,
                    'status' => $referrer->status,
                ]
            );

            throw new ReferralCommissionException(
                'Referral referrer is not active.'
            );
        }

        /*
         * فقط در صورت موفقیت واقعی WalletService
         * ادامه اجرای متد انجام می‌شود.
         *
         * اگر WalletService Exception بدهد،
         * همان Exception به بالا منتقل می‌شود و
         * Referral به active تغییر نمی‌کند.
         */
        $transaction = $this->walletService->deposit(
            $referrer,
            $commission,
            'Referral commission for user #' .
                $referredUser->id,
            Referral::class,
            $referral->id,
            $externalTransactionId
        );

        /*
         * اگر deposit به دلیل تکراری بودن
         * externalTransactionId مقدار null برگرداند،
         * پرداخت جدیدی انجام نشده است.
         */
        if (!$transaction) {
            Log::warning(
                'Referral commission was not paid because the transaction already exists.',
                [
                    'referral_id' =>
                        $referral->id,

                    'referrer_id' =>
                        $referrer->id,

                    'referred_id' =>
                        $referredUser->id,

                    'amount' =>
                        $commission,

                    'external_id' =>
                        $externalTransactionId,
                ]
            );

            throw new ReferralCommissionException(
                'Referral commission transaction already exists.'
            );
        }

        /*
         * فقط پس از پرداخت موفق:
         *
         * pending → active
         */
        if ($referral->status === 'pending') {
            $referral->update([
                'status' => 'active',
                'activated_at' => now(),
            ]);
        }

        Log::info('Referral commission paid', [
            'referral_id' =>
                $referral->id,

            'referrer_id' =>
                $referrer->id,

            'referred_id' =>
                $referredUser->id,

            'amount' =>
                $commission,

            'external_id' =>
                $externalTransactionId,
        ]);
    }
}