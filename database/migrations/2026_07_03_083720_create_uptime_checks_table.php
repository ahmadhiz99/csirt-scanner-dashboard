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
        Schema::create('uptime_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('target_id')->constrained('scan_targets')->onDelete('cascade');
            $table->timestamp('checked_at')->useCurrent();
            $table->integer('http_status')->nullable();
            $table->integer('response_time_ms')->nullable();
            $table->string('content_hash', 64)->nullable();
            $table->boolean('content_hash_changed')->default(false);
            $table->string('suspicious_keyword_found', 255)->nullable();
            $table->boolean('is_error')->default(false);
            $table->index(['target_id', 'checked_at']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('uptime_checks');
    }
};
