<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tbl_event_promo')) {
            Schema::create('tbl_event_promo', function (Blueprint $table) {
                $table->id('id_event');
                $table->string('nama_event', 150);
                $table->string('slug', 170)->unique();
                $table->string('tipe_event', 30)->default('tanggal_kembar'); // tanggal_kembar, payday, ramadan, flash_sale, custom
                $table->string('tagline', 220)->nullable();
                $table->text('deskripsi')->nullable();
                $table->string('banner_image', 255)->nullable();
                $table->string('accent_color', 20)->default('#5417D7');
                $table->timestamp('teaser_mulai_pada')->nullable();
                $table->timestamp('mulai_pada')->nullable();
                $table->timestamp('selesai_pada')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('priority')->default(10);
                $table->boolean('allow_voucher_stacking')->default(false);
                $table->unsignedSmallInteger('default_max_per_customer')->default(1);
                $table->timestamp('auto_broadcast_sent_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['is_active', 'mulai_pada', 'selesai_pada'], 'idx_event_promo_schedule');
                $table->index(['is_active', 'teaser_mulai_pada'], 'idx_event_promo_teaser');
            });
        }

        if (!Schema::hasTable('tbl_event_item')) {
            Schema::create('tbl_event_item', function (Blueprint $table) {
                $table->id('id_event_item');
                $table->unsignedBigInteger('id_event');
                $table->unsignedBigInteger('id_varian');
                $table->unsignedBigInteger('id_toko');
                $table->decimal('harga_normal_snapshot', 12, 2);
                $table->decimal('harga_promo', 12, 2);
                $table->unsignedInteger('kuota_promo')->default(10);
                $table->unsignedInteger('kuota_direservasi')->default(0);
                $table->unsignedInteger('kuota_terpakai')->default(0);
                $table->unsignedSmallInteger('max_per_customer')->default(1);
                $table->string('status', 20)->default('pending'); // pending, approved, rejected
                $table->unsignedBigInteger('submitted_by')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->integer('urutan')->default(0);
                $table->timestamps();

                $table->unique(['id_event', 'id_varian'], 'uq_event_item_event_varian');
                $table->index(['id_event', 'status'], 'idx_event_item_status');
                $table->index(['id_varian', 'status'], 'idx_event_item_varian_status');
                $table->index('id_toko', 'idx_event_item_toko');
            });
        }

        if (!Schema::hasTable('tbl_event_reminder')) {
            Schema::create('tbl_event_reminder', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_event');
                $table->unsignedBigInteger('user_id');
                $table->string('channel', 20)->default('both'); // webpush, telegram, both
                $table->timestamp('notified_at')->nullable();
                $table->timestamps();

                $table->unique(['id_event', 'user_id'], 'uq_event_reminder_user');
                $table->index(['id_event', 'notified_at'], 'idx_event_reminder_pending');
            });
        }

        if (Schema::hasTable('tbl_voucher')) {
            Schema::table('tbl_voucher', function (Blueprint $table) {
                if (!Schema::hasColumn('tbl_voucher', 'id_event')) {
                    $table->unsignedBigInteger('id_event')->nullable()->after('id_toko');
                    $table->index('id_event', 'idx_voucher_id_event');
                }
                if (!Schema::hasColumn('tbl_voucher', 'is_flash_drop')) {
                    $table->boolean('is_flash_drop')->default(false)->after('id_event');
                }
                if (!Schema::hasColumn('tbl_voucher', 'drop_label')) {
                    $table->string('drop_label', 60)->nullable()->after('is_flash_drop');
                }
            });
        }

        if (Schema::hasTable('tbl_pembelian')) {
            Schema::table('tbl_pembelian', function (Blueprint $table) {
                if (!Schema::hasColumn('tbl_pembelian', 'id_event_item')) {
                    $table->unsignedBigInteger('id_event_item')->nullable()->after('id_voucher_dipakai');
                    $table->index('id_event_item', 'idx_pembelian_id_event_item');
                }
                if (!Schema::hasColumn('tbl_pembelian', 'harga_normal_sebelum_promo')) {
                    $table->decimal('harga_normal_sebelum_promo', 12, 2)->nullable()->after('id_event_item');
                }
                if (!Schema::hasColumn('tbl_pembelian', 'potongan_event')) {
                    $table->decimal('potongan_event', 12, 2)->default(0)->after('harga_normal_sebelum_promo');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tbl_pembelian')) {
            Schema::table('tbl_pembelian', function (Blueprint $table) {
                if (Schema::hasColumn('tbl_pembelian', 'potongan_event')) {
                    $table->dropColumn('potongan_event');
                }
                if (Schema::hasColumn('tbl_pembelian', 'harga_normal_sebelum_promo')) {
                    $table->dropColumn('harga_normal_sebelum_promo');
                }
                if (Schema::hasColumn('tbl_pembelian', 'id_event_item')) {
                    $table->dropIndex('idx_pembelian_id_event_item');
                    $table->dropColumn('id_event_item');
                }
            });
        }

        if (Schema::hasTable('tbl_voucher')) {
            Schema::table('tbl_voucher', function (Blueprint $table) {
                if (Schema::hasColumn('tbl_voucher', 'drop_label')) {
                    $table->dropColumn('drop_label');
                }
                if (Schema::hasColumn('tbl_voucher', 'is_flash_drop')) {
                    $table->dropColumn('is_flash_drop');
                }
                if (Schema::hasColumn('tbl_voucher', 'id_event')) {
                    $table->dropIndex('idx_voucher_id_event');
                    $table->dropColumn('id_event');
                }
            });
        }

        Schema::dropIfExists('tbl_event_reminder');
        Schema::dropIfExists('tbl_event_item');
        Schema::dropIfExists('tbl_event_promo');
    }
};
