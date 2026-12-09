<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_laporan', function (Blueprint $table) {
            $table->unsignedBigInteger('id_pembelian')->nullable()->index('laporan_pembelian_idx');
            $table->timestamp('selesai_at')->nullable();
        });
        Schema::create('tbl_laporan_balasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_id')->constrained('tbl_laporan');
            $table->foreignId('pengirim_id')->constrained('users');
            $table->string('pengirim_role', 20);
            $table->text('pesan');
            $table->string('lampiran')->nullable();
            $table->timestamps();
            $table->index(['laporan_id', 'created_at']);
            $table->index(['laporan_id', 'id']);
        });
        Schema::create('tbl_laporan_pembacaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_id')->constrained('tbl_laporan');
            $table->foreignId('user_id')->constrained('users');
            $table->unsignedBigInteger('dibaca_sampai')->default(0);
            $table->unique(['laporan_id', 'user_id']);
        });
    }

    public function down(): void
    {
        if (DB::table('tbl_laporan_balasan')->exists()
            || DB::table('tbl_laporan_pembacaan')->exists()
            || DB::table('tbl_laporan')->whereNotNull('id_pembelian')->orWhereNotNull('selesai_at')->exists()) {
            throw new RuntimeException('Rollback dibatalkan: data tiket baru masih ada. Matikan FEATURE_TICKET_THREAD atau pulihkan backup.');
        }
        Schema::dropIfExists('tbl_laporan_pembacaan');
        Schema::dropIfExists('tbl_laporan_balasan');
        Schema::table('tbl_laporan', function (Blueprint $table) {
            $table->dropIndex('laporan_pembelian_idx');
            $table->dropColumn(['id_pembelian', 'selesai_at']);
        });
    }
};
