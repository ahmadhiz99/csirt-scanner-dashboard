<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zap_scan_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('target_id')->constrained('scan_targets')->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('scan_type', 20)->default('baseline');
            $table->integer('total_alerts')->default(0);
            $table->integer('high_count')->default(0);
            $table->integer('medium_count')->default(0);
            $table->integer('low_count')->default(0);
            $table->integer('info_count')->default(0);
            $table->integer('progress_percent')->default(0);
            
            // ✅ PERBAIKAN: current_task jadi TEXT biar muat error panjang
            $table->text('current_task')->nullable();
            
            $table->string('zap_session_id', 100)->nullable();
            $table->text('error_message')->nullable();
            $table->string('raw_report_path')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('target_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zap_scan_runs');
    }
};