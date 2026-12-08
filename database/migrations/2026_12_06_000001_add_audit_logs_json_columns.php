<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->json('nilai_lama')->nullable()->after('keterangan');
            $table->json('nilai_baru')->nullable()->after('nilai_lama');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropColumn(['nilai_lama', 'nilai_baru']);
        });
    }
};
