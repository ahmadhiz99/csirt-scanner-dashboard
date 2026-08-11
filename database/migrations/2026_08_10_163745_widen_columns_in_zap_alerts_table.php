<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zap_alerts', function (Blueprint $table) {
            $table->text('affected_url')->change();
            $table->text('alert_name')->change();
            $table->text('parameter')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('zap_alerts', function (Blueprint $table) {
            $table->string('affected_url')->nullable()->change();
            $table->string('alert_name')->change();
            $table->string('parameter')->nullable()->change();
        });
    }
};
