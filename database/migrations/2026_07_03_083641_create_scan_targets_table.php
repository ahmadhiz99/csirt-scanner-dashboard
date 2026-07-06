<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scan_targets', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('url', 255)->unique();
            $table->string('opd_pemilik', 150)->nullable();
            $table->boolean('has_server_access')->default(false);
            $table->string('server_host', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('scan_enabled')->default(true);
            $table->text('notes')->nullable();
            $table->string('server_access', 255)->nullable();
             $table->string('scan_type', 50)->default('auto');
             $table->timestamp('last_scanned_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scan_targets');
    }
};