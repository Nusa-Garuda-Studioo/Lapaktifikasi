<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_pembelian_payment_attempts')) {
            Schema::create('tbl_pembelian_payment_attempts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_pembelian');
                $table->string('order_id', 100)->unique('uq_payment_attempt_order_id');
                $table->string('payment_gateway', 30)->nullable();
                $table->string('gateway_reference', 150)->nullable();
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->foreign('id_pembelian')
                    ->references('id_pembelian')
                    ->on('tbl_pembelian')
                    ->onDelete('cascade');

                $table->index(['id_pembelian', 'status'], 'idx_payment_attempt_pembelian_status');
            });
        }

        Schema::table('tbl_pembelian', function (Blueprint $table) {
            if (!Schema::hasColumn('tbl_pembelian', 'saldo_dikreditkan_at')) {
                $table->timestamp('saldo_dikreditkan_at')->nullable();
            }
            if (!Schema::hasColumn('tbl_pembelian', 'stok_terpenuhi_at')) {
                $table->timestamp('stok_terpenuhi_at')->nullable();
            }
        });

        // Backfill order SUCCESS eksisting yang sudah punya stok agar konsisten
        DB::table('tbl_pembelian')
            ->where('status', 'success')
            ->whereNotNull('id_stok')
            ->whereNull('saldo_dikreditkan_at')
            ->update([
                'saldo_dikreditkan_at' => DB::raw('updated_at'),
                'stok_terpenuhi_at' => DB::raw('updated_at'),
            ]);

        // Index bantu untuk cek batas order PENDING aktif per customer & 1 tiket aktif per order
        try {
            Schema::table('tbl_pembelian', function (Blueprint $table) {
                $table->index(['id_customer', 'status'], 'idx_pembelian_customer_status');
            });
        } catch (\Throwable $e) {
            // Index sudah ada
        }

        try {
            Schema::table('tbl_laporan', function (Blueprint $table) {
                $table->index(['id_pembelian', 'status'], 'idx_laporan_pembelian_status');
            });
        } catch (\Throwable $e) {
            // Index sudah ada
        }

        // Unique constraints integritas data (hanya dipasang jika belum ada duplikat eksisting)
        try {
            Schema::table('tbl_pembayaran', function (Blueprint $table) {
                $table->unique('id_pembelian', 'uq_pembayaran_id_pembelian');
            });
        } catch (\Throwable $e) {
            // Biarkan aman jika index sudah ada atau data legacy duplikat
        }

        try {
            Schema::table('tbl_voucher_klaim', function (Blueprint $table) {
                $table->unique(['id_voucher', 'id_customer'], 'uq_voucher_klaim_voucher_customer');
            });
        } catch (\Throwable $e) {
            // Biarkan aman jika index sudah ada atau data legacy duplikat
        }
    }

    public function down(): void
    {
        try {
            Schema::table('tbl_voucher_klaim', function (Blueprint $table) {
                $table->dropUnique('uq_voucher_klaim_voucher_customer');
            });
        } catch (\Throwable $e) {
        }

        try {
            Schema::table('tbl_pembayaran', function (Blueprint $table) {
                $table->dropUnique('uq_pembayaran_id_pembelian');
            });
        } catch (\Throwable $e) {
        }

        try {
            Schema::table('tbl_laporan', function (Blueprint $table) {
                $table->dropIndex('idx_laporan_pembelian_status');
            });
        } catch (\Throwable $e) {
        }

        try {
            Schema::table('tbl_pembelian', function (Blueprint $table) {
                $table->dropIndex('idx_pembelian_customer_status');
            });
        } catch (\Throwable $e) {
        }

        Schema::table('tbl_pembelian', function (Blueprint $table) {
            $drops = [];
            if (Schema::hasColumn('tbl_pembelian', 'saldo_dikreditkan_at')) {
                $drops[] = 'saldo_dikreditkan_at';
            }
            if (Schema::hasColumn('tbl_pembelian', 'stok_terpenuhi_at')) {
                $drops[] = 'stok_terpenuhi_at';
            }
            if (!empty($drops)) {
                $table->dropColumn($drops);
            }
        });

        Schema::dropIfExists('tbl_pembelian_payment_attempts');
    }
};
