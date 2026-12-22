<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('foto_ktp_path')->nullable()->after('kontak_darurat');
            $table->date('tanggal_masuk')->nullable()->after('foto_ktp_path');
            $table->date('estimasi_selesai')->nullable()->after('tanggal_masuk');
        });

        Schema::table('units', function (Blueprint $table) {
            $table->string('foto_path')->nullable()->after('status');
            $table->unsignedSmallInteger('luas_m2')->nullable()->after('foto_path');
            $table->unsignedTinyInteger('kapasitas')->default(1)->after('luas_m2');
            $table->text('fasilitas')->nullable()->after('kapasitas');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['foto_ktp_path', 'tanggal_masuk', 'estimasi_selesai']);
        });

        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn(['foto_path', 'luas_m2', 'kapasitas', 'fasilitas']);
        });
    }
};
