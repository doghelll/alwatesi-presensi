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
        Schema::create('absensi_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('absensi_id')->constrained('absensi')->restrictOnDelete();
            $table->string('status_lama');
            $table->string('status_baru');
            $table->text('catatan_lama')->nullable();
            $table->text('catatan_baru')->nullable();
            $table->foreignId('diubah_oleh')->constrained('guru')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi_log');
    }
};
