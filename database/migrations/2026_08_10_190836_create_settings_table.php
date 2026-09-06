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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('type', 50)->default('general');

            $table->timestamps();
        });
        DB::table('settings')->insert([
            [
                'key'          => 'user_task_commission_percent',
                'value'        => '70',
                'created_at'   => now(),
                'updated_at'   => now() 
            ],
            [
                'key'          => 'referral_commission_percent',
                'value'        => '10',
                'created_at'   => now(),
                'updated_at'   => now()
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
