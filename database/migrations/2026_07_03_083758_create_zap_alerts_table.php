<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zap_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scan_run_id')->constrained('zap_scan_runs')->cascadeOnDelete();
            $table->foreignId('target_id')->constrained('scan_targets')->cascadeOnDelete();
            $table->string('alert_name');
            $table->string('risk_level', 20)->default('Low');
            
            // ✅ PERBAIKAN 1: confidence jadi string, bukan integer
            $table->string('confidence', 20)->default('Medium');
            
            $table->string('affected_url')->nullable();
            $table->text('description')->nullable();
            $table->text('solution')->nullable();
            
            // ✅ PERBAIKAN 2: Tambah kolom yang dikirim ZAP
            $table->text('evidence')->nullable();
            $table->string('parameter')->nullable();
            $table->string('cwe_id', 20)->nullable();
            $table->string('wasc_id', 20)->nullable();
            $table->text('reference')->nullable();
            
            $table->unsignedBigInteger('first_seen_run_id')->nullable();
            $table->boolean('is_new')->default(false);
            $table->string('status', 20)->default('open');
            $table->timestamps();

            $table->index('target_id');
            $table->index('scan_run_id');
            $table->index('risk_level');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zap_alerts');
    }
};