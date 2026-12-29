<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tiket_laporans', function (Blueprint $table) {
            $table->json('foto_tambahan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tiket_laporans', function (Blueprint $table) {
            $table->dropColumn('foto_tambahan');
        });
    }
};
