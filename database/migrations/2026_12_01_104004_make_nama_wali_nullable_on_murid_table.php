<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('murid', function (Blueprint $table) {
            $table->string('nama_wali')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('murid')
            ->whereNull('nama_wali')
            ->update(['nama_wali' => 'Belum ditentukan']);

        Schema::table('murid', function (Blueprint $table) {
            $table->string('nama_wali')->nullable(false)->change();
        });
    }
};
