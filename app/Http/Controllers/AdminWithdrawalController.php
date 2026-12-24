<?php

namespace App\Http\Controllers;

use App\Models\Withdrawal;
use App\Services\WalletService;
// use App\Jobs\ProcessPayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class AdminWithdrawalController extends Controller
{
    protected $walletService;

    public function __construct(WalletService $walletService)
    {
        $this->walletService = $walletService;
    }

    public function index()
    {
        $withdrawals = Withdrawal::with('user')
            ->where('status', ['pending', 'processing'])
            ->latest()
            ->get();

        return view('admin.withdrawal', compact('withdrawals'));
    }

    public function approve($id)
    {
        try {
            return DB::transaction(function () use ($id) {

                $withdrawal = Withdrawal::lockForUpdate()
                    ->findOrFail($id);

                if ($withdrawal->status !== 'pending') {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'This request has already been processed.'
                    ], 400);
                }

                $withdrawal->update([
                    'status'      => 'processing',
                    'approved_by' => Auth::id(),
                ]);

                /*
                 * Job بعد از موفقیت transaction اجرا می‌شود.
                 */
                // ProcessPayout::dispatch($withdrawal)->afterCommit();

                return response()->json([
                    'status'  => 'processing',
                    'message' => 'Withdrawal approved Awaiting manual payment.'
                ]);
            });

        } catch (Exception $e) {

            Log::error('Withdrawal approve failed', [
                'withdrawal_id' => $id,
                'admin_id'      => Auth::id(),
                'error'         => $e->getMessage(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'An unexpected error occurred. Please try again.'
            ], 500);
        }
    }

    public function markPaid(Request $request, $id) {
        $validated = $request->validate([
            'transaction_hash'  => 'required|string|max:255',
        ]);

        return DB::transaction(function () use ($id, $validated) {
            $withdrawal = Withdrawal::lockForUpdate()
                ->findOrFail($id);

            if ($withdrawal->status !== 'processing' || $withdrawal->transaction_hash) {
                return response()->json([
                    'status'    => 'error',
                    'message'   => 'This withdrawal cannot be marked as paid.',
                ], 400);
            }
            $withdrawal->update([
                'status'            => 'paid',
                'transaction_hash'  => $validated['transaction_hash'],
                'processed_at'      => now(),
            ]);
            return response()->json([
                'status'    => 'success',
                'message'   => 'Withdrawal marked as paid successfully.'
            ]);
        });
    }
    

    public function reject(Request $request, $id)
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:500'
        ]);

        try {

            return DB::transaction(function () use ($id, $validated) {

                $withdrawal = Withdrawal::lockForUpdate()
                    ->findOrFail($id);

                if ($withdrawal->status !== 'pending') {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'This request has already been processed.'
                    ], 400);
                }

                $user = $withdrawal->user;

                /*
                 * بازگرداندن مبلغ برداشت به کیف پول کاربر
                 */
                $this->walletService->refund(
                    $user,
                    $withdrawal->usd_amount,
                    'Refund for rejected withdrawal #' . $withdrawal->id,
                    Withdrawal::class,
                    $withdrawal->id
                );

                $withdrawal->update([
                    'status'           => 'rejected',
                    'rejection_reason' => $validated['rejection_reason'],
                    'approved_by'      => Auth::id(),
                    'processed_at'     => now(),
                ]);

                return response()->json([
                    'status'  => 'success',
                    'message' => 'Withdrawal rejected and USDT refunded to user.'
                ]);
            });

        } catch (Exception $e) {

            Log::error('Withdrawal reject failed', [
                'withdrawal_id' => $id,
                'admin_id'      => Auth::id(),
                'error'         => $e->getMessage(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'An unexpected error occurred. Please try again.'
            ], 500);
        }
    }
}