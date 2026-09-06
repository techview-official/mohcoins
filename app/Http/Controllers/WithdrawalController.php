<?php

namespace App\Http\Controllers;

use App\Services\WithdrawalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class WithdrawalController extends Controller
{
    protected $withdrawalService;

    public function __construct(WithdrawalService $withdrawalService)
    {
        $this->withdrawalService = $withdrawalService;
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'currency'           => 'required|string|in:USDT',
            'network'            => 'required|string|in:BEP20,POLYGON,TRC20',
            'wallet_address'     => 'required|string|max:255',
            'amount'             => 'required|numeric|min:0.01',
            'device_fingerprint' => 'nullable|string|max:255',
        ]);

        $user = Auth::user();

        try {

            $this->withdrawalService->createSecureWithdrawal(
                $validated,
                $user,
                $validated['device_fingerprint'] ?? null
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => 'Your withdrawal request has been submitted.',
                ], 200);
            }

            return redirect()
                ->route('withdraw.index')
                ->with(
                    'success',
                    'Withdrawal request submitted.'
                );

        } catch (\Throwable $e) {

            /*
             * پیام پیش‌فرض
             *
             * هیچ پیام داخلی Exception مستقیماً
             * به کاربر نمایش داده نمی‌شود.
             */
            $message = 'An error occurred. Please try again.';

            /*
             * خطاهای مربوط به موجودی
             */
            $errorMessage = strtolower($e->getMessage());

            if (
                str_contains($errorMessage, 'balance') ||
                str_contains($errorMessage, 'insufficient')
            ) {
                $message = 'Insufficient balance.';
            }

            /*
             * خطاهای مربوط به وضعیت حساب
             */
            elseif (
                str_contains($errorMessage, 'suspended') ||
                str_contains($errorMessage, 'not active')
            ) {
                $message = 'Your account is not active.';
            }

            /*
             * ارز یا شبکه پشتیبانی‌نشده
             */
            elseif (str_contains($errorMessage, 'unsupported')) {
                $message = $e->getMessage();
            }

            /*
             * ثبت خطای واقعی در Log
             *
             * اطلاعات حساس مثل موجودی،
             * wallet address کامل یا fingerprint
             * در اینجا ثبت نمی‌شوند.
             */
            Log::error('Withdrawal request failed', [
                'user_id'  => $user->id,
                'currency' => $validated['currency'] ?? null,
                'network'  => $validated['network'] ?? null,
                'amount'   => $validated['amount'] ?? null,
                'error'    => $e->getMessage(),
                'exception'=> get_class($e),
            ]);

            /*
             * پاسخ JSON
             */
            if ($request->expectsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $message,
                ], 422);
            }

            /*
             * درخواست معمولی Blade
             */
            return back()
                ->withErrors([
                    'error' => $message,
                ])
                ->withInput();
        }
    }
}