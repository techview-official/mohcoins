<?php

namespace App\Services;

use App\Models\User;
use App\Models\SecurityLog;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Exceptions\WalletException;
use App\Exceptions\InsufficientBalanceException;

class WalletService
{
    /**
     * Add money to wallet.
     */
    public function deposit(
        User $user,
        float $amount,
        string $description,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $externalTransactionId = null
    ): ?Transaction {

        $amount = round($amount, 2);

        if ($amount <= 0) {
            throw new WalletException(
                'Invalid deposit amount.'
            );
        }

        if ($user->status !== 'active') {

            Log::warning('Deposit attempt for inactive user', [
                'user_id' => $user->id,
                'status'  => $user->status,
            ]);

            throw new WalletException(
                'User account is not active.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Quick duplicate check
        |--------------------------------------------------------------------------
        */

        if ($externalTransactionId) {

            $exists = Transaction::where(
                'external_transaction_id',
                $externalTransactionId
            )->exists();

            if ($exists) {

                Log::info('Duplicate deposit ignored', [
                    'user_id'     => $user->id,
                    'external_id' => $externalTransactionId,
                ]);

                return null;
            }
        }

        return DB::transaction(function () use (
            $user,
            $amount,
            $description,
            $referenceType,
            $referenceId,
            $externalTransactionId
        ) {

            /*
            |--------------------------------------------------------------------------
            | Lock wallet
            |--------------------------------------------------------------------------
            */

            $wallet = $user->wallet()
                ->lockForUpdate()
                ->first();

            if (!$wallet) {

                Log::warning('Deposit failed. Wallet not found.', [
                    'user_id' => $user->id,
                ]);

                throw new WalletException(
                    'Wallet not found.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Re-check duplicate inside transaction
            |--------------------------------------------------------------------------
            */

            if ($externalTransactionId) {

                $exists = Transaction::where(
                    'external_transaction_id',
                    $externalTransactionId
                )->exists();

                if ($exists) {

                    Log::info(
                        'Duplicate deposit ignored after wallet lock',
                        [
                            'user_id'     => $user->id,
                            'external_id' => $externalTransactionId,
                        ]
                    );

                    return null;
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Update wallet
            |--------------------------------------------------------------------------
            */

            $wallet->balance += $amount;
            $wallet->total_earned += $amount;

            $wallet->save();

            /*
            |--------------------------------------------------------------------------
            | Create transaction
            |--------------------------------------------------------------------------
            */

            $transaction = Transaction::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'type' => 'deposit',
                'description' => $description,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'external_transaction_id' => $externalTransactionId,
            ]);

            Log::info('Wallet deposit completed', [
                'user_id'      => $user->id,
                'transaction_id' => $transaction->id,
                'amount'       => $amount,
                'external_id'  => $externalTransactionId,
            ]);

            return $transaction;
        });
    }

    /**
     * Withdraw money from wallet.
     */
    public function withdraw(
        User $user,
        float $amount,
        string $description,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $externalTransactionId = null
    ): ?Transaction {

        $amount = round($amount, 2);

        if ($amount <= 0) {
            throw new WalletException(
                'Invalid withdrawal amount.'
            );
        }

        if ($user->status !== 'active') {

            Log::warning('Withdrawal attempt for inactive user', [
                'user_id' => $user->id,
                'status'  => $user->status,
            ]);

            throw new WalletException(
                'User account is not active.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Quick duplicate check
        |--------------------------------------------------------------------------
        */

        if ($externalTransactionId) {

            $exists = Transaction::where(
                'external_transaction_id',
                $externalTransactionId
            )->exists();

            if ($exists) {

                Log::info('Duplicate withdrawal ignored', [
                    'user_id'     => $user->id,
                    'external_id' => $externalTransactionId,
                ]);

                return null;
            }
        }

        return DB::transaction(function () use (
            $user,
            $amount,
            $description,
            $referenceType,
            $referenceId,
            $externalTransactionId
        ) {

            /*
            |--------------------------------------------------------------------------
            | Lock wallet
            |--------------------------------------------------------------------------
            */

            $wallet = $user->wallet()
                ->lockForUpdate()
                ->first();

            if (!$wallet) {

                Log::warning('Wallet not found', [
                    'user_id' => $user->id,
                ]);

                throw new WalletException(
                    'Wallet not found.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Re-check duplicate inside transaction
            |--------------------------------------------------------------------------
            */

            if ($externalTransactionId) {

                $exists = Transaction::where(
                    'external_transaction_id',
                    $externalTransactionId
                )->exists();

                if ($exists) {

                    Log::info(
                        'Duplicate withdrawal ignored after wallet lock',
                        [
                            'user_id'     => $user->id,
                            'external_id' => $externalTransactionId,
                        ]
                    );

                    return null;
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Check balance
            |--------------------------------------------------------------------------
            */

            if ($wallet->balance < $amount) {

                Log::warning('Insufficient wallet balance', [
                    'user_id' => $user->id,
                    'balance' => $wallet->balance,
                    'amount'  => $amount,
                ]);

                throw new InsufficientBalanceException();
            }

            /*
            |--------------------------------------------------------------------------
            | Update wallet
            |--------------------------------------------------------------------------
            */

            $wallet->balance -= $amount;
            $wallet->total_spent += $amount;

            $wallet->save();

            /*
            |--------------------------------------------------------------------------
            | Create transaction
            |--------------------------------------------------------------------------
            */

            $transaction = Transaction::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'type' => 'withdraw',
                'description' => $description,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'external_transaction_id' => $externalTransactionId,
            ]);

            Log::info('Wallet withdrawal completed', [
                'user_id'       => $user->id,
                'transaction_id' => $transaction->id,
                'amount'        => $amount,
                'external_id'   => $externalTransactionId,
            ]);

            return $transaction;
        });
    }

    /**
     * Reverse a previous wallet reward/payment.
     *
     * This is used for offerwall chargebacks.
     *
     * A reversal:
     * - decreases wallet balance
     * - does NOT increase total_spent
     * - does NOT decrease total_earned
     * - creates a separate reversal transaction
     */
    public function reverse(
        User $user,
        float $amount,
        string $description,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $externalTransactionId = null
    ): ?Transaction {

        $amount = round($amount, 2);

        if ($amount <= 0) {
            throw new WalletException(
                'Invalid reversal amount.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Quick duplicate check
        |--------------------------------------------------------------------------
        */

        if ($externalTransactionId) {

            $exists = Transaction::where(
                'external_transaction_id',
                $externalTransactionId
            )->exists();

            if ($exists) {

                Log::info('Duplicate wallet reversal ignored', [
                    'user_id'     => $user->id,
                    'external_id' => $externalTransactionId,
                ]);

                return null;
            }
        }

        return DB::transaction(function () use (
            $user,
            $amount,
            $description,
            $referenceType,
            $referenceId,
            $externalTransactionId
        ) {

            /*
            |--------------------------------------------------------------------------
            | Lock wallet
            |--------------------------------------------------------------------------
            */

            $wallet = $user->wallet()
                ->lockForUpdate()
                ->first();

            if (!$wallet) {

                Log::warning(
                    'Wallet reversal failed. Wallet not found.',
                    [
                        'user_id' => $user->id,
                    ]
                );

                throw new WalletException(
                    'Wallet not found.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Re-check duplicate after wallet lock
            |--------------------------------------------------------------------------
            */

            if ($externalTransactionId) {

                $exists = Transaction::where(
                    'external_transaction_id',
                    $externalTransactionId
                )->exists();

                if ($exists) {

                    Log::info(
                        'Duplicate wallet reversal ignored after wallet lock',
                        [
                            'user_id'     => $user->id,
                            'external_id' => $externalTransactionId,
                        ]
                    );

                    return null;
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Check current balance
            |--------------------------------------------------------------------------
            */

            if ($wallet->balance < $amount) {

                Log::warning(
                    'Wallet reversal failed. Insufficient balance.',
                    [
                        'user_id' => $user->id,
                        'balance' => $wallet->balance,
                        'amount'  => $amount,
                    ]
                );

                throw new InsufficientBalanceException();
            }

            /*
            |--------------------------------------------------------------------------
            | Reverse balance
            |--------------------------------------------------------------------------
            */

            $wallet->balance -= $amount;

            /*
             * IMPORTANT:
             *
             * Do not modify total_spent.
             * Chargeback is not a user withdrawal.
             *
             * Do not modify total_earned either.
             * It remains the historical amount originally earned.
             */

            $wallet->save();

            /*
            |--------------------------------------------------------------------------
            | Create reversal transaction
            |--------------------------------------------------------------------------
            */

            $transaction = Transaction::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'type' => 'reversal',
                'description' => $description,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'external_transaction_id' => $externalTransactionId,
            ]);

            Log::info('Wallet reversal completed', [
                'user_id'        => $user->id,
                'transaction_id' => $transaction->id,
                'amount'         => $amount,
                'external_id'    => $externalTransactionId,
            ]);

            return $transaction;
        });
    }

    /**
     * Verify wallet financial integrity.
     */
    public function verifyAndGuardWallet(User $user): void
    {
        $discrepancy = DB::transaction(function () use ($user) {

            $wallet = $user->wallet()
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                return null;
            }

            /*
            |--------------------------------------------------------------------------
            | Total deposits
            |--------------------------------------------------------------------------
            */

            $totalDeposit = Transaction::where(
                'user_id',
                $user->id
            )
                ->where('type', 'deposit')
                ->sum('amount');

            /*
            |--------------------------------------------------------------------------
            | Total withdrawals
            |--------------------------------------------------------------------------
            */

            $totalWithdraw = Transaction::where(
                'user_id',
                $user->id
            )
                ->where('type', 'withdraw')
                ->sum('amount');

            /*
            |--------------------------------------------------------------------------
            | Total reversals
            |--------------------------------------------------------------------------
            */

            $totalReversal = Transaction::where(
                'user_id',
                $user->id
            )
                ->where('type', 'reversal')
                ->sum('amount');

            /*
            |--------------------------------------------------------------------------
            | Expected balance
            |--------------------------------------------------------------------------
            */

            $expectedBalance = round(
                $totalDeposit -
                $totalWithdraw -
                $totalReversal,
                2
            );

            $actualBalance = round(
                (float) $wallet->balance,
                2
            );

            if ($actualBalance !== $expectedBalance) {

                Log::alert(
                    'Financial discrepancy detected',
                    [
                        'user_id' => $user->id,
                        'actual_balance' => $actualBalance,
                        'expected_balance' => $expectedBalance,
                        'total_deposit' => $totalDeposit,
                        'total_withdraw' => $totalWithdraw,
                        'total_reversal' => $totalReversal,
                    ]
                );

                return [
                    'actual_balance' => $actualBalance,
                    'expected_balance' => $expectedBalance,
                ];
            }

            return null;
        });

        if ($discrepancy !== null) {

            $user->update([
                'status' => 'suspicious',
            ]);

            throw new WalletException(
                'Financial integrity check failed.'
            );
        }
    }
}