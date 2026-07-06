<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('target_id')->nullable()->constrained('scan_targets')->nullOnDelete();
            $table->string('notif_type', 50); // VARCHAR bukan ENUM
            $table->text('message');
            $table->timestamp('sent_at');
            $table->string('channel', 20)->default('telegram'); // VARCHAR bukan ENUM
            $table->timestamps();

            $table->index('sent_at');
            $table->index('notif_type');
            $table->index('target_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};