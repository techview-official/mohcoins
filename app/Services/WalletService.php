<?php
namespace App\Services;

use App\Models\User;
use App\Models\SecurityLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;
use Exception\WalletException;
use Exception\InsufficientBalanceException;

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
    | Quick duplicate check (Idempotency)
    |--------------------------------------------------------------------------
    */

    if ($externalTransactionId) {

        $exists = Transaction::where(
            'external_transaction_id',
            $externalTransactionId
        )
        ->exists();


        if ($exists) {

            Log::info('Duplicate deposit ignored', [
                'user_id' => $user->id,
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
                'user_id' => $user->id
            ]);


            throw new WalletException(
                'Wallet not found.'
            );
        }



        /*
        |--------------------------------------------------------------------------
        | Update wallet balance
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

            'user_id' => $user->id,

            'transaction_id' => $transaction->id,

            'amount' => $amount,

            'external_id' => $externalTransactionId,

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
    | Quick duplicate check (Idempotency)
    |--------------------------------------------------------------------------
    */

    if ($externalTransactionId) {

        $exists = Transaction::where(
            'external_transaction_id',
            $externalTransactionId
        )
        ->exists();


        if ($exists) {

            Log::info('Duplicate withdrawal ignored', [
                'user_id' => $user->id,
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
        | Lock wallet row
        |--------------------------------------------------------------------------
        */

        $wallet = $user->wallet()
            ->lockForUpdate()
            ->first();


        if (!$wallet) {

            Log::warning('Wallet not found', [
                'user_id' => $user->id
            ]);

            throw new WalletException(
                'Wallet not found.'
            );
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

            'user_id' => $user->id,

            'transaction_id' => $transaction->id,

            'amount' => $amount,

            'external_id' => $externalTransactionId,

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
            
            if (!wallet) {
                return null;
            }
            $totalDeposit = Transaction::where('user_id', $user->id)
                ->where('type', 'deposit')
                ->sum('amount');

            $totalWithdraw = Transaction::where('user_id', $user->id)
                ->where('type', 'withdraw')
                ->sum('amount');
            
            $expectedBalance = round($totalDeposit - $totalWithdraw, 2);
            $actualBalance = round((float) $wallet->balance, 2);

            if ($actualBalance !== $expectedBalance) {
                Log::alert('Financial discrepancy detected', [
                    'user_id'           => $user->id,
                    'actual_balance'    => $actualBalance,
                    'expected_balance'  => $expectedBalance,
                ]);
                return [
                    'actual_balance'    => $actualBalance,
                    'expected_balance'  => $expectedBalance,
                ];
            }
            return null;
        });
        if($discrepancy !== null) {
            $user->update([
                'status'    => 'suspicious',
            ]);
            throw new WalletException('Financial integrity check failed.');
        }
    }
} 