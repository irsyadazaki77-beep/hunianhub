<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_penanganans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tiket_laporan_id')->constrained('tiket_laporans')->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status_update', ['pending', 'proses', 'selesai']);
            $table->text('catatan');
            $table->string('foto_hasil')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_penanganans');
    }
};
