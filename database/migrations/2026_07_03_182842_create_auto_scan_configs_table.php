<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auto_scan_configs', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(false);
            $table->time('schedule_time')->default('02:00:00');
            $table->json('selected_targets')->nullable();
            $table->boolean('telegram_enabled')->default(false);
            $table->string('telegram_bot_token')->nullable();
            $table->string('telegram_chat_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auto_scan_configs');
    }
};