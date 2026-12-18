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
            throw new WalletException('Invalid deposit amount.');
        }

        if ($user->status !== 'active') {
            Log::warning('Wallet deposit blocked for inactive user.', [
                'user_id' => $user->id,
                'status' => $user->status,
                'amount' => $amount,
            ]);

            throw new WalletException('User account is not active.');
        }

        if ($externalTransactionId) {
            $exists = Transaction::where(
                'external_transaction_id',
                $externalTransactionId
            )->exists();

            if ($exists) {
                Log::warning('Duplicate wallet deposit detected.', [
                    'user_id' => $user->id,
                    'external_transaction_id' => $externalTransactionId,
                    'amount' => $amount,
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
            $wallet = $user->wallet()
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                throw new WalletException('Wallet not found.');
            }

            if ($externalTransactionId) {
                $exists = Transaction::where(
                    'external_transaction_id',
                    $externalTransactionId
                )->exists();

                if ($exists) {
                    Log::warning('Duplicate wallet deposit detected inside transaction.', [
                        'user_id' => $user->id,
                        'external_transaction_id' => $externalTransactionId,
                        'amount' => $amount,
                    ]);

                    return null;
                }
            }

            $wallet->balance += $amount;
            $wallet->total_earned += $amount;
            $wallet->save();

            $transaction = Transaction::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'type' => 'deposit',
                'description' => $description,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'external_transaction_id' => $externalTransactionId,
            ]);

            Log::info('Wallet deposit completed.', [
                'user_id' => $user->id,
                'amount' => $amount,
                'external_transaction_id' => $externalTransactionId,
            ]);

            return $transaction;
        });
    }

    public function refund(
        User $user,
        float $amount,
        string $description,
        ?string $referenceType = null,
        ?int $referenceId = null
    ): ?Transaction {
        $amount = round($amount, 2);
        if($amount <= 0) {
            throw new WalletException('Invalid refund amount.');
        }
        
        return DB::transaction(function () use (
            $user,
            $amount,
            $description,
            $referenceType,
            $referenceId,
        ) {
            $wallet = $user->wallet()
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                throw new WalletException('Wallet not found.');
            }
            $wallet->balance += $amount;
            $wallet->save();

            $transaction = Transaction::create([
                'user_id'       => $user->id,
                'amount'        => $amount,
                'type'          => 'refund',
                'description'   => $description,
                'reference_type'=> $referenceType,
                'reference_id'  => $referenceId
            ]);

            Log::info('Wallet refund completed.', [
                'user_id'           => $user->id,
                'amount'            => $amount,
                'reference_type'    => $referenceType,
                'reference_id'      => $referenceId
            ]);
            return $transaction;
        });
    }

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
            throw new WalletException('Invalid withdrawal amount.');
        }

        if ($user->status !== 'active') {
            Log::warning('Wallet withdrawal blocked for inactive user.', [
                'user_id' => $user->id,
                'status' => $user->status,
                'amount' => $amount,
            ]);

            throw new WalletException('User account is not active.');
        }

        if ($externalTransactionId) {
            $exists = Transaction::where(
                'external_transaction_id',
                $externalTransactionId
            )->exists();

            if ($exists) {
                Log::warning('Duplicate wallet withdrawal detected.', [
                    'user_id' => $user->id,
                    'external_transaction_id' => $externalTransactionId,
                    'amount' => $amount,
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
            $wallet = $user->wallet()
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                throw new WalletException('Wallet not found.');
            }

            if ($externalTransactionId) {
                $exists = Transaction::where(
                    'external_transaction_id',
                    $externalTransactionId
                )->exists();

                if ($exists) {
                    Log::warning('Duplicate wallet withdrawal detected inside transaction.', [
                        'user_id' => $user->id,
                        'external_transaction_id' => $externalTransactionId,
                        'amount' => $amount,
                    ]);

                    return null;
                }
            }

            if ($wallet->balance < $amount) {
                Log::warning('Wallet withdrawal blocked due to insufficient balance.', [
                    'user_id' => $user->id,
                    'balance' => $wallet->balance,
                    'amount' => $amount,
                ]);

                throw new InsufficientBalanceException();
            }

            $wallet->balance -= $amount;
            $wallet->total_spent += $amount;
            $wallet->save();

            $transaction = Transaction::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'type' => 'withdraw',
                'description' => $description,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'external_transaction_id' => $externalTransactionId,
            ]);

            Log::info('Wallet withdrawal completed.', [
                'user_id' => $user->id,
                'amount' => $amount,
                'external_transaction_id' => $externalTransactionId,
            ]);

            return $transaction;
        });
    }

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
            throw new WalletException('Invalid reversal amount.');
        }

        if ($externalTransactionId) {
            $exists = Transaction::where(
                'external_transaction_id',
                $externalTransactionId
            )->exists();

            if ($exists) {
                Log::warning('Duplicate wallet reversal detected.', [
                    'user_id' => $user->id,
                    'external_transaction_id' => $externalTransactionId,
                    'amount' => $amount,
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
            $wallet = $user->wallet()
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                throw new WalletException('Wallet not found.');
            }

            if ($externalTransactionId) {
                $exists = Transaction::where(
                    'external_transaction_id',
                    $externalTransactionId
                )->exists();

                if ($exists) {
                    Log::warning('Duplicate wallet reversal detected inside transaction.', [
                        'user_id' => $user->id,
                        'external_transaction_id' => $externalTransactionId,
                        'amount' => $amount,
                    ]);

                    return null;
                }
            }

            /*
             * Reversal is allowed to make the wallet balance negative.
             *
             * This is intentional for Offerwall chargebacks:
             * a reward may already have been spent before the network
             * sends a reversal. The resulting negative balance represents
             * the user's outstanding reward debt and can be cleared by
             * future deposits.
             *
             * IMPORTANT:
             * The balance check used by withdraw() is intentionally NOT
             * used here.
             */
            $wallet->balance -= $amount;

            // Reversal does not modify total_earned.
            // Reversal does not modify total_spent.
            $wallet->save();

            $transaction = Transaction::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'type' => 'reversal',
                'description' => $description,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'external_transaction_id' => $externalTransactionId,
            ]);

            Log::info('Wallet reversal completed.', [
                'user_id' => $user->id,
                'amount' => $amount,
                'external_transaction_id' => $externalTransactionId,
                'new_balance' => $wallet->balance,
            ]);

            return $transaction;
        });
    }

    public function verifyAndGuardWallet(User $user): void
    {
        $discrepancy = DB::transaction(function () use ($user) {
            $wallet = $user->wallet()
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                return null;
            }

            $totalDeposit = Transaction::where(
                'user_id',
                $user->id
            )
                ->where('type', 'deposit')
                ->sum('amount');

            $totalRefund = Transaction::where(
                'user_id',
                $user->id,
            )
                ->where('type', 'refund')
                ->sum('amount');

            $totalWithdraw = Transaction::where(
                'user_id',
                $user->id
            )
                ->where('type', 'withdraw')
                ->sum('amount');

            $totalReversal = Transaction::where(
                'user_id',
                $user->id
            )
                ->where('type', 'reversal')
                ->sum('amount');

            $expectedBalance = round(
                $totalDeposit +
                $totalRefund -
                $totalWithdraw -
                $totalReversal,
                2
            );

            $actualBalance = round((float) $wallet->balance, 2);

            if ($actualBalance !== $expectedBalance) {
                Log::alert('Wallet balance integrity discrepancy detected.', [
                    'user_id' => $user->id,
                    'actual_balance' => $actualBalance,
                    'expected_balance' => $expectedBalance,
                ]);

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