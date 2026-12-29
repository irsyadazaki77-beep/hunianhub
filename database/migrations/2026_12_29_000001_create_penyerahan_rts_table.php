<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penyerahan_rts', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_surat')->unique();
            $table->date('tanggal_setor');
            $table->string('tujuan_rt', 100)->default('RT 04 / RW 02');
            $table->unsignedInteger('jumlah_penghuni')->default(0);
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('penyerahan_rt_id')
                ->nullable()
                ->after('status_lapor_rt')
                ->constrained('penyerahan_rts')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('penyerahan_rt_id');
        });

        Schema::dropIfExists('penyerahan_rts');
    }
};
