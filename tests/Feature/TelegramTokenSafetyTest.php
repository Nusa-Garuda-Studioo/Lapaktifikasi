<?php

namespace Tests\Feature;

use App\Services\Telegram\Exceptions\TelegramLinkException;
use App\Services\Telegram\TelegramLinkService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TelegramTokenSafetyTest extends TestCase
{
    public function test_expired_token_is_rejected(): void
    {
        Schema::create('tbl_telegram_link_tokens', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('user_id'); $table->string('token_hash');
            $table->timestamp('expires_at'); $table->timestamp('used_at')->nullable(); $table->timestamps();
        });
        DB::table('tbl_telegram_link_tokens')->insert(['user_id' => 1, 'token_hash' => hash('sha256', 'expired'), 'expires_at' => now()->subMinute()]);
        $this->expectException(TelegramLinkException::class);
        app(TelegramLinkService::class)->link('expired', 123);
    }

    public function test_used_token_is_rejected(): void
    {
        Schema::create('tbl_telegram_link_tokens', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('user_id'); $table->string('token_hash');
            $table->timestamp('expires_at'); $table->timestamp('used_at')->nullable(); $table->timestamps();
        });
        DB::table('tbl_telegram_link_tokens')->insert(['user_id' => 1, 'token_hash' => hash('sha256', 'used'), 'expires_at' => now()->addMinutes(5), 'used_at' => now()]);
        $this->expectException(TelegramLinkException::class);
        app(TelegramLinkService::class)->link('used', 123);
    }

    public function test_webhook_rejects_missing_secret(): void
    {
        config(['services.telegram.webhook_secret' => 'secret']);
        $this->postJson('/api/telegram/webhook', ['update_id' => 1])->assertForbidden();
    }
}
