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
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type'); 
            $table->string('link');
            $table->decimal('reward_amount', 15, 2)->unsigned()->default(0);

            $table->unsignedInteger('max_per_user')->default(1);
            $table->unsignedInteger('daily_limit')->nullable();
            $table->unsignedInteger('total_limit')->nullable();
            $table->unsignedInteger('completed_count')->default(0);
            
            $table->unsignedInteger('min_watch_seconds')->default(0);
            $table->boolean('requires_proof')->default(false);
            $table->string('proof_guide')->nullable();
            
            $table->string('status')->default('active');
            $table->timestamps();

            $table->index('status');
            $table->index('type');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
