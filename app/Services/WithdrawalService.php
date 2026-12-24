<?php

namespace App\Services;

use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;
use Exception;

class WithdrawalService
{
    protected $walletService;

    public function __construct(WalletService $walletService)
    {
        $this->walletService = $walletService;
    }

    /**
     * ثبت درخواست برداشت ارز دیجیتال
     *
     * @param  array  $data شامل currency, network, wallet_address, amount (USDT)
     * @param  User   $user
     * @param  string|null $deviceFingerprint
     * @return Withdrawal
     */
    public function createSecureWithdrawal(
        array $data,
        User $user,
        ?string $deviceFingerprint = null
    ): Withdrawal {
        if ($user->status !== 'active') {
            throw new Exception('Your account has been suspended.');
        }

        $this->walletService->verifyAndGuardWallet($user);

        $currency      = strtoupper(trim((string) ($data['currency'] ?? '')));
        $network       = strtoupper(trim((string) ($data['network'] ?? '')));
        $walletAddress = trim((string) ($data['wallet_address'] ?? ''));
        $amount        = round((float) ($data['amount'] ?? 0), 2);

        if ($currency === '' || $network === '' || $walletAddress === '') {
            throw new Exception('Currency, network and wallet address are required.');
        }

        if ($amount <= 0) {
            throw new Exception('Invalid withdrawal amount.');
        }

        if ($amount < 20) {
            throw new Exception('Minimum withdrawal amount is 20 USDT.');
        }

        // فقط USDT
        if ($currency !== 'USDT') {
            throw new Exception('Unsupported currency.');
        }

        // شبکه‌های مجاز برای USDT
        $allowedNetworks = ['BEP20', 'POLYGON', 'TRC20'];

        if (!in_array($network, $allowedNetworks, true)) {
            throw new Exception('Unsupported network.');
        }

        // برای USDT نرخ ۱:۱ است
        $usdAmount = $amount;

        return DB::transaction(function () use (
            $user,
            $currency,
            $network,
            $walletAddress,
            $amount,
            $usdAmount,
            $deviceFingerprint
        ) {
            $withdrawal = Withdrawal::create([
                'user_id'          => $user->id,
                'currency'         => $currency,
                'network'          => $network,
                'wallet_address'   => $walletAddress,
                'crypto_amount'    => $amount,
                'usd_amount'       => $usdAmount,
                'device_fingerprint'=> $deviceFingerprint,
                'status'           => 'pending',
            ]);

            $this->walletService->withdraw(
                $user,
                $usdAmount,
                "Crypto withdrawal {$currency} ({$network})",
                Withdrawal::class,
                $withdrawal->id
            );

            return $withdrawal;
        });
    }
}