<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_review', function (Blueprint $table) {
            $table->unsignedInteger('produk_id')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->index(['produk_id', 'is_hidden', 'created_at'], 'review_produk_visible_idx');
            $table->index(['id_toko', 'is_hidden'], 'review_toko_visible_idx');
        });
        Schema::table('tbl_produk', function (Blueprint $table) {
            $table->decimal('rating_avg', 3, 2)->nullable();
            $table->unsignedInteger('rating_count')->nullable();
        });
        Schema::create('tbl_review_foto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ulasan_id')->constrained('tbl_review', 'id_review');
            $table->string('path');
            $table->unsignedTinyInteger('urutan');
            $table->timestamps();
            $table->unique(['ulasan_id', 'urutan']);
        });
        Schema::create('tbl_review_balasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ulasan_id')->unique()->constrained('tbl_review', 'id_review');
            $table->foreignId('seller_id')->constrained('users');
            $table->string('balasan', 1000);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('tbl_review_foto')->exists() || DB::table('tbl_review_balasan')->exists()
            || DB::table('tbl_review')->whereNotNull('produk_id')->orWhere('is_hidden', true)->exists()
            || DB::table('tbl_produk')->whereNotNull('rating_avg')->orWhereNotNull('rating_count')->exists()) {
            throw new RuntimeException('Rollback dibatalkan karena data ulasan baru ada; matikan fitur atau pulihkan backup.');
        }
        Schema::dropIfExists('tbl_review_balasan');
        Schema::dropIfExists('tbl_review_foto');
        Schema::table('tbl_produk', function (Blueprint $table) { $table->dropColumn(['rating_avg', 'rating_count']); });
        Schema::table('tbl_review', function (Blueprint $table) {
            $table->dropIndex('review_produk_visible_idx');
            $table->dropIndex('review_toko_visible_idx');
            $table->dropColumn(['produk_id', 'is_hidden']);
        });
    }
};
