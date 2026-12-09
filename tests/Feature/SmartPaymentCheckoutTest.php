<?php

namespace Tests\Feature;

use App\Enums\PembelianStatus;
use App\Enums\StokStatus;
use App\Models\CustomerModel;
use App\Models\Pembelian;
use App\Models\StokAkun;
use App\Models\User;
use App\Services\Gateways\MidtransGateway;
use App\Services\PaymentChannelCatalogService;
use App\Services\PaymentProcessingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SmartPaymentCheckoutTest extends TestCase
{
    protected User $user;
    protected CustomerModel $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cleanUpTables([
            'tripay_webhook_logs',
            'tbl_pembelian_log',
            'tbl_pembayaran',
            'tbl_stok_akun',
            'tbl_pembelian',
            'tbl_varian_layanan',
            'tbl_tipe_layanan',
            'tbl_produk',
            'tbl_toko',
            'tbl_customer',
            'setting_websites',
            'tbl_setting_komisi',
            'users',
        ]);

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->unsignedTinyInteger('role_id')->default(2);
            $t->boolean('is_banned')->default(false);
            $t->boolean('must_change_password')->default(false);
            $t->string('profile_picture')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('setting_websites', function (Blueprint $t) {
            $t->id();
            $t->string('site_name')->default('Lapaktifikasi');
            $t->boolean('is_midtrans_active')->default(true);
            $t->boolean('is_tripay_active')->default(true);
            $t->boolean('is_pakasir_active')->default(true);
            $t->timestamps();
        });

        Schema::create('tbl_setting_komisi', function (Blueprint $t) {
            $t->id();
            $t->decimal('komisi_default', 5, 2)->default(10);
            $t->boolean('is_maintenance')->default(false);
            $t->integer('digital_file_limit_mb')->default(250);
            $t->timestamps();
        });

        Schema::create('tbl_customer', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('nomor_telepon')->nullable();
            $t->string('kode_referral')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_toko', function (Blueprint $t) {
            $t->id('id_toko');
            $t->unsignedBigInteger('user_id');
            $t->string('nama_toko');
            $t->string('slug')->nullable();
            $t->string('status')->default('aktif');
            $t->boolean('is_banned')->default(false);
            $t->decimal('saldo', 12, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('tbl_produk', function (Blueprint $t) {
            $t->id('id_produk');
            $t->unsignedBigInteger('id_toko');
            $t->string('nama_produk');
            $t->string('tipe_produk')->default('premium');
            $t->string('status')->default('aktif');
            $t->timestamps();
        });

        Schema::create('tbl_tipe_layanan', function (Blueprint $t) {
            $t->id('id_tipe');
            $t->unsignedBigInteger('id_produk');
            $t->string('nama_tipe');
            $t->string('status')->default('aktif');
            $t->timestamps();
        });

        Schema::create('tbl_varian_layanan', function (Blueprint $t) {
            $t->id('id_varian');
            $t->unsignedBigInteger('id_tipe');
            $t->string('nama_varian');
            $t->decimal('harga', 12, 2);
            $t->integer('durasi_hari')->default(30);
            $t->string('status')->default('aktif');
            $t->timestamps();
        });

        Schema::create('tbl_pembelian', function (Blueprint $t) {
            $t->id('id_pembelian');
            $t->string('order_id', 40)->unique();
            $t->unsignedBigInteger('id_customer');
            $t->unsignedBigInteger('id_varian');
            $t->unsignedBigInteger('id_stok')->nullable();
            $t->decimal('harga_saat_beli', 12, 2);
            $t->unsignedBigInteger('id_voucher_dipakai')->nullable();
            $t->decimal('nominal_diskon', 12, 2)->default(0);
            $t->string('status', 50)->default('pending');
            $t->string('payment_gateway', 50)->nullable();
            $t->string('gateway_reference')->nullable();
            $t->timestamp('reserved_until')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_stok_akun', function (Blueprint $t) {
            $t->id('id_stok');
            $t->unsignedBigInteger('id_varian');
            $t->unsignedBigInteger('id_pembelian')->nullable();
            $t->string('email_username');
            $t->text('password_encrypted');
            $t->string('status', 30)->default('tersedia');
            $t->timestamp('reserved_at')->nullable();
            $t->timestamp('reserved_expired_at')->nullable();
            $t->timestamp('tanggal_terjual')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_pembayaran', function (Blueprint $t) {
            $t->id('id_pembayaran');
            $t->unsignedBigInteger('id_pembelian');
            $t->string('metode_pembayaran')->nullable();
            $t->string('status_pembayaran')->nullable();
            $t->string('midtrans_transaction_id')->nullable();
            $t->decimal('jumlah_dibayar', 12, 2)->default(0);
            $t->timestamp('waktu_bayar')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_pembelian_log', function (Blueprint $t) {
            $t->id('id_pembelian_log');
            $t->unsignedBigInteger('id_pembelian');
            $t->string('status_lama')->nullable();
            $t->string('status_baru')->nullable();
            $t->string('sumber_perubahan')->nullable();
            $t->text('keterangan')->nullable();
            $t->timestamps();
        });

        Schema::create('tripay_webhook_logs', function (Blueprint $t) {
            $t->id();
            $t->string('reference')->nullable();
            $t->string('merchant_ref')->nullable();
            $t->unsignedBigInteger('amount')->default(0);
            $t->string('status')->nullable();
            $t->json('payload')->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
        });

        DB::table('setting_websites')->insert([
            'id' => 1,
            'site_name' => 'Lapaktifikasi',
            'is_midtrans_active' => true,
            'is_tripay_active' => true,
            'is_pakasir_active' => true,
        ]);

        DB::table('tbl_setting_komisi')->insert([
            'id' => 1,
            'komisi_default' => 10,
            'is_maintenance' => false,
            'digital_file_limit_mb' => 250,
        ]);

        $this->user = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => bcrypt('password12345'),
            'role_id' => 2,
        ]);

        $this->customer = CustomerModel::create([
            'user_id' => $this->user->id,
            'nomor_telepon' => '081234567890',
        ]);

        DB::table('tbl_toko')->insert([
            'id_toko' => 1,
            'user_id' => 99,
            'nama_toko' => 'Toko Uji',
            'slug' => 'toko-uji',
            'status' => 'aktif',
            'is_banned' => false,
        ]);

        DB::table('tbl_produk')->insert([
            'id_produk' => 1,
            'id_toko' => 1,
            'nama_produk' => 'Netflix Premium Ultra HD Super Panjang Lebih Dari Lima Puluh Karakter Untuk Uji Midtrans',
            'tipe_produk' => 'premium',
            'status' => 'aktif',
        ]);

        DB::table('tbl_tipe_layanan')->insert([
            'id_tipe' => 1,
            'id_produk' => 1,
            'nama_tipe' => 'Sharing 1P1U',
            'status' => 'aktif',
        ]);

        DB::table('tbl_varian_layanan')->insert([
            'id_varian' => 1,
            'id_tipe' => 1,
            'nama_varian' => '7 Hari',
            'harga' => 5000,
            'durasi_hari' => 7,
            'status' => 'aktif',
        ]);
    }

    public function test_catalog_disables_va_below_minimum_and_recommends_qris(): void
    {
        $catalogService = new PaymentChannelCatalogService();
        $catalog = $catalogService->buildForOrder(5000, ['tripay', 'midtrans'], []);

        $bca = collect($catalog['options'])->firstWhere('channel', 'BCAVA');
        $qris = collect($catalog['options'])->firstWhere('channel', 'QRIS');

        $this->assertNotNull($bca);
        $this->assertFalse($bca['eligible']);
        $this->assertStringContainsString('Minimal Rp 10.000', $bca['ineligible_reason']);

        $this->assertNotNull($qris);
        $this->assertTrue($qris['eligible']);
        $this->assertNotNull($catalog['recommended']);
        $this->assertEquals('QRIS', $catalog['recommended']['channel']);
    }

    public function test_generate_transaksi_returns_422_payment_rule_when_va_below_minimum(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'data' => []], 200)]);

        $pembelian = Pembelian::create([
            'order_id' => 'ORD-VA-BELOW-MIN',
            'id_customer' => $this->customer->id,
            'id_varian' => 1,
            'harga_saat_beli' => 5000,
            'status' => PembelianStatus::PENDING,
            'reserved_until' => now()->addMinutes(15),
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/metode_pembayaran/{$pembelian->order_id}/generate", [
                'gateway' => 'tripay',
                'channel' => 'BCAVA',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'error_category' => 'payment_rule',
                'error_code' => 'AMOUNT_BELOW_MINIMUM',
            ]);

        $this->assertStringContainsString('Rp 10.000', $response->json('error'));
        $this->assertNotNull($response->json('recommended_option'));
        $this->assertEquals('QRIS', $response->json('recommended_option.channel'));
    }

    public function test_generate_transaksi_classifies_gateway_outage_and_suggests_alternative(): void
    {
        Config::set('tripay.api_key', 'test_api_key');
        Config::set('tripay.private_key', 'test_private_key');
        Config::set('tripay.merchant_code', 'T1234');
        Config::set('tripay.sandbox', true);

        Http::fake([
            '*/merchant/payment-channel*' => Http::response(['success' => true, 'data' => []], 200),
            '*/transaction/create*' => Http::response(['success' => false, 'message' => 'Upstream gateway unavailable'], 503),
        ]);

        $pembelian = Pembelian::create([
            'order_id' => 'ORD-GW-OUTAGE',
            'id_customer' => $this->customer->id,
            'id_varian' => 1,
            'harga_saat_beli' => 15000,
            'status' => PembelianStatus::PENDING,
            'reserved_until' => now()->addMinutes(15),
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/metode_pembayaran/{$pembelian->order_id}/generate", [
                'gateway' => 'tripay',
                'channel' => 'QRIS',
            ]);

        $this->assertContains($response->getStatusCode(), [502, 503]);
        $response->assertJson([
            'success' => false,
            'error_category' => 'system_gateway',
        ]);
        $this->assertNotNull($response->json('recommended_option'));
        $this->assertNotEquals('tripay', $response->json('recommended_option.gateway'));

        // Failed attempt must NOT overwrite payment_gateway on Pembelian
        $pembelian->refresh();
        $this->assertNull($pembelian->payment_gateway);
    }

    public function test_generate_transaksi_rejects_expired_and_already_paid_orders(): void
    {
        $expired = Pembelian::create([
            'order_id' => 'ORD-EXPIRED-01',
            'id_customer' => $this->customer->id,
            'id_varian' => 1,
            'harga_saat_beli' => 15000,
            'status' => PembelianStatus::PENDING,
            'reserved_until' => now()->subMinutes(2),
        ]);

        $this->actingAs($this->user)
            ->postJson("/metode_pembayaran/{$expired->order_id}/generate", [
                'gateway' => 'tripay',
                'channel' => 'QRIS',
            ])
            ->assertStatus(422)
            ->assertJson(['error_code' => 'ORDER_EXPIRED']);

        $paid = Pembelian::create([
            'order_id' => 'ORD-PAID-01',
            'id_customer' => $this->customer->id,
            'id_varian' => 1,
            'harga_saat_beli' => 15000,
            'status' => PembelianStatus::SUCCESS,
            'reserved_until' => now()->addMinutes(10),
        ]);

        $this->actingAs($this->user)
            ->postJson("/metode_pembayaran/{$paid->order_id}/generate", [
                'gateway' => 'tripay',
                'channel' => 'QRIS',
            ])
            ->assertStatus(409);
    }

    public function test_switch_method_and_cancel_order_releases_reserved_stock(): void
    {
        $stok = StokAkun::create([
            'id_varian' => 1,
            'email_username' => 'akun@test.com',
            'password_encrypted' => 'secret',
            'status' => StokStatus::RESERVED,
            'reserved_at' => now(),
            'reserved_expired_at' => now()->addMinutes(15),
        ]);

        $pembelian = Pembelian::create([
            'order_id' => 'ORD-SWITCH-CANCEL',
            'id_customer' => $this->customer->id,
            'id_varian' => 1,
            'id_stok' => $stok->id_stok,
            'harga_saat_beli' => 15000,
            'status' => PembelianStatus::PENDING,
            'payment_gateway' => 'tripay',
            'gateway_reference' => 'DEV-T123-REF',
            'reserved_until' => now()->addMinutes(15),
        ]);

        $stok->update(['id_pembelian' => $pembelian->id_pembelian]);

        // 1. Switch method resets active gateway_reference
        $this->actingAs($this->user)
            ->postJson(route('metode_pembayaran.switch', ['order_id' => $pembelian->order_id]))
            ->assertOk()
            ->assertJson(['success' => true]);

        $pembelian->refresh();
        $this->assertNull($pembelian->gateway_reference);
        $this->assertNull($pembelian->payment_gateway);

        // 2. Cancel order marks cancelled/failed & frees reserved stock
        $this->actingAs($this->user)
            ->postJson(route('metode_pembayaran.cancel', ['order_id' => $pembelian->order_id]))
            ->assertOk()
            ->assertJson(['success' => true]);

        $pembelian->refresh();
        $stok->refresh();
        $this->assertNotEquals(PembelianStatus::PENDING, $pembelian->status);
        $this->assertEquals(StokStatus::TERSEDIA, $stok->status);
        $this->assertNull($stok->id_pembelian);
    }

    public function test_tripay_callback_accepts_total_amount_including_fee_customer(): void
    {
        $privateKey = 'TEST_PRIVATE_KEY_FEE';
        Config::set('tripay.private_key', $privateKey);

        $pembelian = Pembelian::create([
            'order_id' => 'ORD-TRIPAY-FEE',
            'id_customer' => $this->customer->id,
            'id_varian' => 1,
            'harga_saat_beli' => 15000,
            'status' => PembelianStatus::PENDING,
            'payment_gateway' => 'tripay',
            'gateway_reference' => 'DEV-FEE-123',
            'reserved_until' => now()->addMinutes(15),
        ]);

        $mockProcessor = \Mockery::mock(PaymentProcessingService::class);
        $mockProcessor->shouldReceive('markAsSuccess')->once()->andReturnTrue();
        $this->app->instance(PaymentProcessingService::class, $mockProcessor);

        $payload = [
            'reference' => 'DEV-FEE-123',
            'merchant_ref' => 'ORD-TRIPAY-FEE',
            'payment_method' => 'BCAVA',
            'total_amount' => 20500,
            'fee_customer' => 5500,
            'amount_received' => 15000,
            'status' => 'PAID',
        ];
        $json = json_encode($payload);
        $sig = hash_hmac('sha256', $json, $privateKey);

        $this->call('POST', '/api/callback/tripay', [], [], [], [
            'HTTP_X-Callback-Event' => 'payment_status',
            'HTTP_X-Callback-Signature' => $sig,
            'CONTENT_TYPE' => 'application/json',
        ], $json)
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_midtrans_gateway_reuses_existing_snap_token(): void
    {
        Config::set('midtrans.server_key', 'SB-Mid-server-test-key');
        Config::set('midtrans.client_key', 'SB-Mid-client-test-key');
        Config::set('midtrans.is_production', false);

        $pembelian = Pembelian::create([
            'order_id' => 'ORD-MIDTRANS-REUSE',
            'id_customer' => $this->customer->id,
            'id_varian' => 1,
            'harga_saat_beli' => 15000,
            'status' => PembelianStatus::PENDING,
            'payment_gateway' => 'midtrans',
            'gateway_reference' => 'existing-snap-token-12345',
            'reserved_until' => now()->addMinutes(10),
        ]);

        $gateway = new MidtransGateway();
        $result = $gateway->createTransaction($pembelian, 'qris');

        $this->assertEquals('existing-snap-token-12345', $result['token']);
    }

    public function test_metode_pembayaran_works_via_auth_without_session_id(): void
    {
        Http::fake(['*' => Http::response(['success' => true, 'data' => []], 200)]);

        $pembelian = Pembelian::create([
            'order_id' => 'ORD-REMEMBER-ME',
            'id_customer' => $this->customer->id,
            'id_varian' => 1,
            'harga_saat_beli' => 15000,
            'status' => PembelianStatus::PENDING,
            'reserved_until' => now()->addMinutes(15),
        ]);

        // Logged in via Auth::login without setting session('id')
        $this->actingAs($this->user)
            ->get("/metode_pembayaran/{$pembelian->order_id}")
            ->assertOk()
            ->assertSee('ORD-REMEMBER-ME');
    }
}
