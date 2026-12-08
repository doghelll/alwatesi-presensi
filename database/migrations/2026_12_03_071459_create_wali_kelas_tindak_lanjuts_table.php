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
        Schema::create('wali_kelas_tindak_lanjuts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('absensi_id')->constrained('absensi')->restrictOnDelete();
            $table->foreignId('wali_kelas_id')->constrained('guru')->restrictOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamp('ditindaklanjuti_at')->useCurrent();
            $table->timestamps();

            $table->unique(['absensi_id', 'wali_kelas_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wali_kelas_tindak_lanjuts');
    }
};
