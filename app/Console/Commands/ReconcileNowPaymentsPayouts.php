<?php

namespace App\Console\Commands;

use App\Models\Withdrawal;
use App\Services\CryptoPayoutService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReconcileNowPaymentsPayouts extends Command 
{
    protected $signature = 'nowpayments:reconcile-payouts';

    protected $description = 'Reconcile withdrawals stuck in an ambiguous state after a NOWPayments payout timeout.';

    public function handle(CryptoPayoutService $cryptoPayoutService): int {
        $withdrawals = Withdrawal::where('is_suspicious', true)
            ->where('status', 'processing')
            ->whereNotNull('nowpayments_payout_id')
            ->get();
        
        if ($withdrawals->isEmpty()) {
            $this->info('Nothing to reconcile.');
            return self::SUCCESS;
        }
        foreach ($withdrawals as $withdrawal) {
            try {
                $data = $cryptoPayoutService->getPayoutStatus(
                    $withdrawal->nowpayments_payout_id
                );
                $status = strtoupper((string) ($data['status'] ?? ''));
                $hash = $data['hash'] ?? null;
                
                switch ($status) {
                    case 'FINISHED':
                        $withdrawal->update([
                            'status'            => 'paid',
                            'transaction_hash'  => $hash,
                            'processed_at'      => now(),
                            'is_suspicious'     => false,
                            'admin_message'     => null,
                        ]);
                        $this->info("Withdrawal #{$withdrawal->id}: reconciled as paid.");
                        break;
                    case 'REJECTED':
                    case 'REJECTED_NOT_CHECKED':
                        $withdrawal->update([
                            'status'        => 'failed',
                            'payout_error'  => 'Reconciled as rejected by NOWPayments.',
                            'is_suspicious' => false,
                        ]);
                        $this->warn("Withdrawal #{$withdrawal->id}: reconciled as failed.");
                        break;
                    default: 
                        $this->line("Withdrawal #{$withdrawal->id}: still {$status}, skipping.");
                        break;
                }
            } catch (Throwable $e) {
                Log::error('Reconciliation failed for withdrawal.', [
                    'withdrawal_id' => $withdrawal->id,
                    'error'         => $e->getMessage(),
                ]);
                $this->error("Withdrawal #{$withdrawal->id}: reconciliation error - {$e->getMessage()}");
            }
        }
        return self::SUCCESS;
    }
}