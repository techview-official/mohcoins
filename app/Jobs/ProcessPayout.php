<?php

namespace App\Jobs;

use App\Models\Withdrawal;
use App\Services\CryptoPayoutService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessPayout implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public Withdrawal $withdrawal;

    public int $tries = 3;

    public function __construct(Withdrawal $withdrawal)
    {
        $this->withdrawal = $withdrawal;
    }

    public function handle(CryptoPayoutService $cryptoPayoutService): void
    {
        /*
         * Withdrawal ممکن است بعد از dispatch تغییر کرده باشد،
         * بنابراین آخرین وضعیت را از دیتابیس می‌خوانیم.
         */
        $withdrawal = Withdrawal::find($this->withdrawal->id);

        if (!$withdrawal) {
            Log::warning('Payout job: withdrawal not found', [
                'withdrawal_id' => $this->withdrawal->id,
            ]);

            return;
        }

        /*
         * فقط Withdrawalهای approved باید وارد فرآیند پرداخت شوند.
         */
        if ($withdrawal->status !== 'approved') {
            Log::warning('Payout job skipped: invalid withdrawal status', [
                'withdrawal_id' => $withdrawal->id,
                'status'        => $withdrawal->status,
            ]);

            return;
        }

        /*
         * ارسال پرداخت به NOWPayments
         *
         * CryptoPayoutService خودش بعد از موفقیت:
         * approved → processing
         *
         * را انجام می‌دهد.
         */
        $cryptoPayoutService->payout($withdrawal);

        Log::info('Payout job completed successfully', [
            'withdrawal_id' => $withdrawal->id,
        ]);
    }

    /**
     * وقتی Job بعد از تمام retryها شکست خورد.
     */
    public function failed(Throwable $exception): void
    {
        Log::error('Payout job permanently failed', [
            'withdrawal_id' => $this->withdrawal->id,
            'error'         => $exception->getMessage(),
            'exception'     => get_class($exception),
        ]);

        /*
         * عمداً اینجا withdrawal را failed نمی‌کنیم.
         *
         * چون ممکن است درخواست به NOWPayments رسیده باشد
         * ولی پاسخ به سرور ما نرسیده باشد.
         *
         * تغییر اشتباه status در این مرحله می‌تواند باعث
         * پرداخت دوباره شود.
         */
    }
}