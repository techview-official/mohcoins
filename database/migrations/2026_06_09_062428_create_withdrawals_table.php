<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // ارز دیجیتال
            $table->string('currency', 20);
            $table->string('network', 30);
            $table->string('wallet_address', 255);
            $table->decimal('crypto_amount', 20, 8);

            // مبلغ دلاری کسرشده
            $table->decimal('usd_amount', 15, 2);

            // وضعیت و مدیریت
            $table->string('status', 20)->default('pending')->index();
            $table->string('nowpayments_payout_id')->nullable()->index();
            $table->text('payout_error')->nullable();
            $table->text('admin_message')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();

            // امنیتی
            $table->string('transaction_id')->nullable()->unique();
            $table->string('transaction_hash')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->string('device_fingerprint')->nullable()->index();
            $table->boolean('is_suspicious')->default(false)->index();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
    }
};