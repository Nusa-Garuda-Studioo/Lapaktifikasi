<?php

namespace Tests\Feature;

use App\Services\Telegram\CommandRouter;
use App\Services\Telegram\TelegramClient;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class TelegramCustomerOrdersTest extends TestCase
{
    public function test_customer_cannot_access_another_customers_order(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('telegram_chat_id')->nullable();
            $table->boolean('is_banned')->default(false); $table->timestamp('telegram_blocked_at')->nullable(); $table->integer('role_id');
        });
        Schema::create('tbl_customer', function (Blueprint $table) { $table->id(); $table->unsignedBigInteger('user_id'); });
        Schema::create('tbl_pembelian', function (Blueprint $table) {
            $table->id('id_pembelian'); $table->unsignedBigInteger('id_customer'); $table->unsignedInteger('id_varian');
            $table->string('order_id'); $table->string('status'); $table->timestamps();
        });
        DB::table('users')->insert(['id' => 1, 'telegram_chat_id' => 123, 'role_id' => 2]);
        DB::table('tbl_customer')->insert(['id' => 2, 'user_id' => 2]);
        DB::table('tbl_pembelian')->insert(['id_customer' => 2, 'id_varian' => 1, 'order_id' => 'ORDER-B', 'status' => 'success']);
        config(['features.telegram_bot' => true]);
        $client = Mockery::mock(TelegramClient::class);
        $client->shouldReceive('sendMessage')->once()->with(123, 'Pesanan tidak ditemukan.');
        (new CommandRouter($client))->handle(['chat' => ['id' => 123, 'type' => 'private'], 'from' => ['id' => 123], 'text' => '/order ORDER-B']);
    }
}
