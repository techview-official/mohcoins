<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table){
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('type', 20);
            $table->string('status', 20)->default('pending');
            $table->string('description')->nullable();
            $table->unsignedBigInteger('task_user_id')->nullable();
            $table->foreign('task_user_id')->references('id')->on('task_user')->nullOnDelete();
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('external_transaction_id')->nullable()->unique();
            $table->ipAddress('ip_address')->nullable();
            $table->string('device_fingerprint')->nullable();
            $table->string('payment_method')->nullable();
            $table->string('wallet_address')->nullable();
            $table->string('transaction_hash')->nullable();
            $table->json('payment_details')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_suspicious')->default(false);
            
            $table->index('type');
            $table->index('status');
            $table->index('created_at');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
