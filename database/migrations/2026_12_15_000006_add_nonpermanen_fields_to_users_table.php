<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nik', 16)->nullable()->after('no_hp');
            $table->string('asal_daerah', 100)->nullable()->after('nik');
            $table->enum('status_penghuni', ['mahasiswa', 'pekerja', 'lainnya'])->nullable()->after('asal_daerah');
            $table->string('kontak_darurat', 50)->nullable()->after('status_penghuni');
            $table->enum('status_lapor_rt', ['belum_lapor', 'menunggu_verifikasi', 'tercatat_rt'])
                ->default('belum_lapor')
                ->after('kontak_darurat');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'nik',
                'asal_daerah',
                'status_penghuni',
                'kontak_darurat',
                'status_lapor_rt',
            ]);
        });
    }
};
