<?php

namespace Tests\Feature;

use App\Services\CheckoutVoucherService;
use App\Services\Gateways\TriPayGateway;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use App\Models\User;
use Tests\TestCase;

class CheckoutBreakdownTest extends TestCase
{
    public function test_fee_endpoint_is_disabled_when_flag_is_off(): void
    {
        config(['features.checkout_breakdown' => false]);
        $user = new User();
        $user->forceFill(['id' => 1, 'role_id' => 2]);
        $this->actingAs($user)->getJson('/metode_pembayaran/test-order/fee?channel=QRIS')->assertNotFound();
    }

    public function test_vouchers_are_filtered_and_limited_with_one_query(): void
    {
        Schema::create('tbl_voucher', function (Blueprint $table) {
            $table->id('id_voucher');
            $table->string('kode');
            $table->decimal('minimal_transaksi')->default(0);
            $table->string('scope');
            $table->unsignedBigInteger('id_toko')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('kuota_total')->nullable();
            $table->integer('kuota_terpakai')->default(0);
            $table->timestamp('berlaku_dari')->nullable();
            $table->timestamp('berlaku_sampai')->nullable();
        });
        DB::table('tbl_voucher')->insert(['kode' => 'GLOBAL', 'scope' => 'global']);
        DB::table('tbl_voucher')->insert(['kode' => 'TOKO', 'scope' => 'toko_spesifik', 'id_toko' => 1]);
        DB::table('tbl_voucher')->insert(['kode' => 'LAIN', 'scope' => 'toko_spesifik', 'id_toko' => 2]);
        DB::table('tbl_voucher')->insert(['kode' => 'HABIS', 'scope' => 'global', 'kuota_total' => 1, 'kuota_terpakai' => 1]);
        DB::table('tbl_voucher')->insert(['kode' => 'EXPIRED', 'scope' => 'global', 'berlaku_sampai' => now()->subDay()]);
        DB::table('tbl_voucher')->insert(['kode' => 'BELUM', 'scope' => 'global', 'berlaku_dari' => now()->addDay()]);
        DB::table('tbl_voucher')->insert(['kode' => 'MATI', 'scope' => 'global', 'is_active' => false]);
        DB::enableQueryLog();
        $vouchers = app(CheckoutVoucherService::class)->available(1);
        $this->assertSame(['GLOBAL', 'TOKO'], $vouchers->pluck('kode')->all());
        $this->assertCount(1, DB::getQueryLog());
        DB::disableQueryLog();
    }

    public function test_tripay_fee_comes_from_gateway_and_handles_unavailable_response(): void
    {
        config(['tripay.api_key' => 'test', 'tripay.base_url' => 'https://example.test/']);
        Http::fake(['example.test/*' => Http::response(['success' => true, 'data' => [['code' => 'QRIS', 'total_fee' => ['customer' => 750]]]])]);
        $this->assertSame(750, (new TriPayGateway())->calculateCustomerFee('QRIS', 10000));
        $this->assertNull((new TriPayGateway())->calculateCustomerFee('BRIVA', 10000));
        Http::assertSent(fn ($request) => $request['amount'] === 10000 && $request['code'] === 'QRIS');
    }
}
