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
        Schema::create('offerwall_trackings', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Monlix Sub ID
            |--------------------------------------------------------------------------
            |
            | This ID is sent to Monlix as "subId".
            | It identifies the user's offerwall tracking/session.
            |
            */
            $table->string('tracking_id', 64)->unique();

            /*
            |--------------------------------------------------------------------------
            | User
            |--------------------------------------------------------------------------
            */
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Offerwall Task
            |--------------------------------------------------------------------------
            */
            $table->foreignId('task_id')
                ->constrained('tasks')
                ->cascadeOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Offerwall Network
            |--------------------------------------------------------------------------
            */
            $table->string('network', 50);

            /*
            |--------------------------------------------------------------------------
            | Tracking Status
            |--------------------------------------------------------------------------
            |
            | This is NOT the status of an individual Monlix conversion.
            |
            | Example:
            |
            | pending  = tracking/session is active
            | completed = tracking/session has ended/been closed
            |
            | Individual conversions are tracked through transactions.
            |
            */
            $table->string('status', 20)
                ->default('pending');

            /*
            |--------------------------------------------------------------------------
            | Expected Reward
            |--------------------------------------------------------------------------
            |
            | Optional value for the tracking/session.
            | It is NOT the authoritative financial record.
            |
            | Actual payouts are stored in transactions.
            |
            */
            $table->decimal('expected_reward', 15, 2)
                ->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Indexes
            |--------------------------------------------------------------------------
            */
            $table->index('user_id');
            $table->index('task_id');
            $table->index('network');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offerwall_trackings');
    }
};