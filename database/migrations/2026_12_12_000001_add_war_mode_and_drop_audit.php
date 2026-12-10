<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tbl_event_promo')) {
            Schema::table('tbl_event_promo', function (Blueprint $table) {
                if (!Schema::hasColumn('tbl_event_promo', 'war_mode_enabled')) {
                    $table->boolean('war_mode_enabled')->default(false)->after('is_active');
                }
                if (!Schema::hasColumn('tbl_event_promo', 'war_window_before_minutes')) {
                    $table->unsignedSmallInteger('war_window_before_minutes')->default(10)->after('war_mode_enabled');
                }
                if (!Schema::hasColumn('tbl_event_promo', 'war_window_after_minutes')) {
                    $table->unsignedSmallInteger('war_window_after_minutes')->default(20)->after('war_window_before_minutes');
                }
                if (!Schema::hasColumn('tbl_event_promo', 'war_payment_ttl_minutes')) {
                    $table->unsignedSmallInteger('war_payment_ttl_minutes')->default(5)->after('war_window_after_minutes');
                }
            });
        }

        if (Schema::hasTable('tbl_event_item')) {
            Schema::table('tbl_event_item', function (Blueprint $table) {
                if (!Schema::hasColumn('tbl_event_item', 'is_war_item')) {
                    $table->boolean('is_war_item')->default(false)->after('status');
                }
                if (!Schema::hasColumn('tbl_event_item', 'war_lock_before_start')) {
                    $table->boolean('war_lock_before_start')->default(true)->after('is_war_item');
                }
                if (!Schema::hasColumn('tbl_event_item', 'war_payment_ttl_minutes')) {
                    $table->unsignedSmallInteger('war_payment_ttl_minutes')->nullable()->after('war_lock_before_start');
                }
                if (!Schema::hasColumn('tbl_event_item', 'war_sold_out_at')) {
                    $table->timestamp('war_sold_out_at')->nullable()->after('war_payment_ttl_minutes');
                }
                if (!Schema::hasColumn('tbl_event_item', 'war_elapsed_ms')) {
                    $table->unsignedInteger('war_elapsed_ms')->nullable()->after('war_sold_out_at');
                }
                if (!Schema::hasColumn('tbl_event_item', 'war_winner_display_name')) {
                    $table->string('war_winner_display_name', 60)->nullable()->after('war_elapsed_ms');
                }
            });
        }

        if (!Schema::hasTable('tbl_war_drop_attempts')) {
            Schema::create('tbl_war_drop_attempts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_event_item');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('id_pembelian')->nullable();
                $table->string('status', 32); // won, reserved, sold_out, rejected_early, rejected_bot, rejected_limit, failed_db
                $table->unsignedInteger('elapsed_ms')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent_hash', 64)->nullable();
                $table->string('drop_token_id', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['id_event_item', 'status', 'created_at'], 'idx_war_attempt_item_status');
                $table->index(['id_event_item', 'user_id'], 'idx_war_attempt_item_user');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_war_drop_attempts');

        if (Schema::hasTable('tbl_event_item')) {
            Schema::table('tbl_event_item', function (Blueprint $table) {
                $cols = [
                    'is_war_item',
                    'war_lock_before_start',
                    'war_payment_ttl_minutes',
                    'war_sold_out_at',
                    'war_elapsed_ms',
                    'war_winner_display_name',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('tbl_event_item', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('tbl_event_promo')) {
            Schema::table('tbl_event_promo', function (Blueprint $table) {
                $cols = [
                    'war_mode_enabled',
                    'war_window_before_minutes',
                    'war_window_after_minutes',
                    'war_payment_ttl_minutes',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('tbl_event_promo', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
