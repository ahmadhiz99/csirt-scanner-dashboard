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
            $table->string('risk_level', 20)->default('Low'); // VARCHAR bukan ENUM
            $table->integer('confidence')->default(1);
            $table->string('affected_url')->nullable();
            $table->text('description')->nullable();
            $table->text('solution')->nullable();
            $table->integer('cwe_id')->nullable();
            $table->unsignedBigInteger('first_seen_run_id')->nullable();
            $table->boolean('is_new')->default(false);
            $table->string('status', 20)->default('open'); // VARCHAR bukan ENUM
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