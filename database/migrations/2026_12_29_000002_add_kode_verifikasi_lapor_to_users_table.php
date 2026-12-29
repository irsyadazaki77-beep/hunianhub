<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('kode_verifikasi_lapor', 64)
                ->nullable()
                ->unique()
                ->after('penyerahan_rt_id');
        });

        // Backfill existing penghuni records with random UUID tokens
        $ids = DB::table('users')
            ->where('role', 'penghuni')
            ->whereNull('kode_verifikasi_lapor')
            ->pluck('id');

        foreach ($ids as $id) {
            DB::table('users')
                ->where('id', $id)
                ->update(['kode_verifikasi_lapor' => (string) Str::uuid()]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['kode_verifikasi_lapor']);
            $table->dropColumn('kode_verifikasi_lapor');
        });
    }
};
