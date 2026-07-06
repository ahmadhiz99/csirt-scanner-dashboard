<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auto_scan_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('target_id')->constrained('scan_targets')->onDelete('cascade');
            $table->foreignId('scan_run_id')->nullable()->constrained('zap_scan_runs')->onDelete('set null');
            $table->string('status'); // pending, running, completed, failed
            $table->integer('total_alerts')->default(0);
            $table->integer('high_count')->default(0);
            $table->integer('medium_count')->default(0);
            $table->integer('low_count')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auto_scan_logs');
    }
};