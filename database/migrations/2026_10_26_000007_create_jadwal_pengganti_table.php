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
        Schema::create('jadwal_pengganti', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_id')->constrained('jadwal')->restrictOnDelete();
            $table->date('tanggal');
            $table->foreignId('guru_pengganti_id')->constrained('guru')->restrictOnDelete();
            $table->text('alasan')->nullable();
            $table->timestamps();

            $table->unique(['jadwal_id', 'tanggal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_pengganti');
    }
};
