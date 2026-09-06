<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('task_id')->constrained()->onDelete('cascade');
            $table->foreignId('task_session_id')->nullable()->constrained('task_sessions')->nullOnDelete();
            
            $table->string('status')->default('pending');
            $table->decimal('reward_earned', 15, 2)->default(0);
            $table->json('proof_data')->nullable();
            
            $table->string('external_transaction_id')->nullable()->unique();
            
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->boolean('is_suspicious')->default(false);
            
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('device_fingerprint')->nullable();
            
            $table->timestamps();
            
            $table->index('status');

            });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_user');
    }
};
