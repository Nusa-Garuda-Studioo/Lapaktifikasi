<?php

namespace Tests\Feature;

use App\Enums\PembelianStatus;
use App\Models\CustomerModel;
use App\Models\Laporan;
use App\Models\Pembelian;
use App\Models\Produk;
use App\Models\Toko;
use App\Models\User;
use App\Models\Voucher;
use App\Services\Laporan\LaporanService;
use App\Services\Telegram\FlowHandler;
use App\Services\Telegram\NotificationRouter;
use App\Services\Telegram\TelegramClient;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class SecurityAndRegressionFixesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->cleanUpTables([
            'tbl_toko_badge',
            'tbl_seller_badge',
            'tbl_review',
            'tbl_screenshots_produk',
            'tbl_laporan',
            'tbl_pembayaran',
            'tbl_pembelian',
            'tbl_voucher',
            'tbl_varian_layanan',
            'tbl_tipe_layanan',
            'tbl_produk',
            'tbl_toko',
            'tbl_customer',
            'setting_websites',
            'tbl_setting_komisi',
            'personal_access_tokens',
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

        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id();
            $t->morphs('tokenable');
            $t->string('name');
            $t->string('token', 64)->unique();
            $t->text('abilities')->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable();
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
            $t->timestamps();
        });

        Schema::create('tbl_customer', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('nomor_telepon')->nullable();
            $t->string('kode_referral')->nullable();
            $t->unsignedBigInteger('direferensikan_oleh')->nullable();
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
            $t->decimal('rating_rata_rata', 3, 2)->default(0);
            $t->integer('jumlah_review')->default(0);
            $t->integer('rating_1_star')->default(0);
            $t->integer('rating_2_star')->default(0);
            $t->integer('rating_3_star')->default(0);
            $t->integer('rating_4_star')->default(0);
            $t->integer('rating_5_star')->default(0);
            $t->timestamp('telegram_grace_due_at')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_produk', function (Blueprint $t) {
            $t->id('id_produk');
            $t->unsignedBigInteger('id_toko');
            $t->string('nama_produk');
            $t->string('tipe_produk')->default('premium');
            $t->text('deskripsi')->nullable();
            $t->string('gambar')->nullable();
            $t->string('status')->default('aktif');
            $t->timestamps();
        });

        Schema::create('tbl_screenshots_produk', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('produk_id');
            $t->string('folder')->nullable();
            $t->string('gambar')->nullable();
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
            $t->string('status', 50)->default('pending');
            $t->string('payment_gateway', 50)->nullable();
            $t->string('gateway_reference')->nullable();
            $t->timestamp('reserved_until')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_pembayaran', function (Blueprint $t) {
            $t->id('id_pembayaran');
            $t->unsignedBigInteger('id_pembelian');
            $t->string('metode_pembayaran')->nullable();
            $t->string('status_pembayaran')->nullable();
            $t->decimal('jumlah_dibayar', 12, 2)->default(0);
            $t->timestamp('waktu_bayar')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_voucher', function (Blueprint $t) {
            $t->id('id_voucher');
            $t->string('kode')->unique();
            $t->string('tipe_diskon');
            $t->decimal('nilai_diskon', 12, 2);
            $t->decimal('maksimal_potongan', 12, 2)->nullable();
            $t->decimal('minimal_transaksi', 12, 2)->default(0);
            $t->integer('kuota_total')->nullable();
            $t->integer('kuota_terpakai')->default(0);
            $t->string('scope')->default('global');
            $t->unsignedBigInteger('id_toko')->nullable();
            $t->unsignedBigInteger('dibuat_oleh')->nullable();
            $t->timestamp('berlaku_dari')->nullable();
            $t->timestamp('berlaku_sampai')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('tbl_review', function (Blueprint $t) {
            $t->id('id_review');
            $t->unsignedBigInteger('id_pembelian');
            $t->unsignedBigInteger('id_toko');
            $t->unsignedBigInteger('id_customer');
            $t->unsignedTinyInteger('rating')->default(5);
            $t->text('komentar')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_seller_badge', function (Blueprint $t) {
            $t->id('id_badge');
            $t->string('nama_badge');
            $t->string('deskripsi')->nullable();
            $t->string('kriteria_tipe')->nullable();
            $t->integer('kriteria_nilai')->default(0);
            $t->timestamps();
        });

        Schema::create('tbl_toko_badge', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_toko');
            $t->unsignedBigInteger('id_badge');
            $t->timestamp('diperoleh_pada')->nullable();
        });

        Schema::create('tbl_laporan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('id_pembelian')->nullable();
            $t->unsignedBigInteger('assigned_to')->nullable();
            $t->string('judul');
            $t->text('deskripsi')->nullable();
            $t->string('status')->default('pending');
            $t->timestamps();
        });

        DB::table('setting_websites')->insert(['id' => 1, 'site_name' => 'Lapaktifikasi']);
        DB::table('tbl_setting_komisi')->insert(['id' => 1, 'komisi_default' => 10, 'is_maintenance' => false]);
    }

    public function test_models_have_expected_fillable_attributes(): void
    {
        $user = User::create([
            'name' => 'Seller Baru',
            'email' => 'new-seller@example.com',
            'password' => bcrypt('password12345'),
            'role_id' => 3,
            'must_change_password' => true,
        ]);
        $this->assertTrue((bool) $user->fresh()->must_change_password);

        $toko = Toko::create([
            'user_id' => $user->id,
            'nama_toko' => 'Toko Fillable',
            'slug' => 'toko-fillable',
            'status' => 'aktif',
            'rating_rata_rata' => 4.85,
            'jumlah_review' => 12,
        ]);
        $this->assertEquals(4.85, (float) $toko->fresh()->rating_rata_rata);
        $this->assertEquals(12, (int) $toko->fresh()->jumlah_review);

        $produk = Produk::create([
            'id_toko' => $toko->id_toko,
            'nama_produk' => 'Template Desain',
            'tipe_produk' => 'digital',
            'status' => 'aktif',
        ]);
        $this->assertEquals('digital', $produk->fresh()->tipe_produk);
    }

    public function test_api_seller_voucher_blocks_mass_assignment_of_scope_and_store_id(): void
    {
        $seller = User::create([
            'name' => 'Seller A',
            'email' => 'sellera@example.com',
            'password' => bcrypt('password12345'),
            'role_id' => 3,
        ]);
        $toko = Toko::create([
            'user_id' => $seller->id,
            'nama_toko' => 'Toko A',
            'slug' => 'toko-a',
            'status' => 'aktif',
        ]);

        Sanctum::actingAs($seller);

        // Attempt mass-assigning global scope & another store ID on store
        $createRes = $this->postJson('/api/v1/seller/voucher', [
            'kode' => 'HACKGLOBAL',
            'nama_voucher' => 'Promo Seller',
            'tipe_diskon' => 'nominal',
            'nilai_diskon' => 5000,
            'minimal_transaksi' => 10000,
            'scope' => 'global',
            'id_toko' => 9999,
        ]);
        $createRes->assertStatus(201);

        $voucher = Voucher::where('kode', 'HACKGLOBAL')->firstOrFail();
        $this->assertEquals('toko_spesifik', $voucher->scope);
        $this->assertEquals($toko->id_toko, $voucher->id_toko);

        // Attempt mass-assigning global scope & another store ID on update
        $this->putJson("/api/v1/seller/voucher/{$voucher->id_voucher}", [
            'kode' => 'HACKGLOBAL',
            'nama_voucher' => 'Promo Seller Updated',
            'tipe_diskon' => 'nominal',
            'nilai_diskon' => 5000,
            'minimal_transaksi' => 10000,
            'scope' => 'global',
            'id_toko' => 8888,
        ])->assertOk();

        $voucher->refresh();
        $this->assertEquals('toko_spesifik', $voucher->scope);
        $this->assertEquals($toko->id_toko, $voucher->id_toko);
    }

    public function test_api_register_and_admin_dashboard_and_product_detail_work_without_sql_column_bugs(): void
    {
        // 1. Register customer without crashing on non-existent nama_customer column
        $regRes = $this->postJson('/api/v1/auth/register', [
            'name' => 'Pelanggan API',
            'email' => 'api-cust@example.com',
            'password' => 'StrongPass123!',
            'no_whatsapp' => '081234567890',
        ]);
        $regRes->assertStatus(201);

        // 2. Admin dashboard sums jumlah_dibayar and counts global vouchers
        $admin = User::create([
            'name' => 'Admin API',
            'email' => 'admin-api@example.com',
            'password' => bcrypt('password12345'),
            'role_id' => 1,
        ]);
        DB::table('tbl_pembayaran')->insert([
            'id_pembelian' => 1,
            'jumlah_dibayar' => 1500000,
            'status_pembayaran' => 'settlement',
        ]);
        Voucher::create([
            'kode' => 'GLOBAL1',
            'nama_voucher' => 'Global',
            'tipe_diskon' => 'nominal',
            'nilai_diskon' => 5000,
            'minimal_transaksi' => 10000,
            'scope' => 'global',
            'is_active' => true,
        ]);

        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_revenue', 1500000)
            ->assertJsonPath('data.total_voucher_admin', 1);

        // 3. Product detail queries id_produk (not id)
        $toko = Toko::create([
            'user_id' => $admin->id,
            'nama_toko' => 'Toko API',
            'slug' => 'toko-api',
            'status' => 'aktif',
        ]);
        $toko->update(['status' => 'aktif']);
        $produk = Produk::create([
            'id_toko' => $toko->id_toko,
            'nama_produk' => 'Canva Pro',
            'tipe_produk' => 'premium',
            'status' => 'aktif',
        ]);

        $this->getJson("/api/v1/produk/{$produk->id_produk}")
            ->assertOk()
            ->assertJsonPath('data.nama_produk', 'Canva Pro');
    }

    public function test_laporan_service_admin_buttons_use_valid_2d_inline_keyboard(): void
    {
        $service = new LaporanService(
            Mockery::mock(NotificationRouter::class),
            Mockery::mock(TelegramClient::class)
        );
        $laporan = new Laporan();
        $laporan->id = 42;
        $laporan->status = 'pending';

        $markup = $service->buildAdminActionButtons($laporan);
        $this->assertArrayHasKey('inline_keyboard', $markup);
        foreach ($markup['inline_keyboard'] as $row) {
            $this->assertIsArray($row);
            foreach ($row as $button) {
                $this->assertIsArray($button);
                $this->assertArrayHasKey('text', $button);
            }
        }
    }

    public function test_flow_handler_blocks_dangerous_document_mime_types(): void
    {
        $client = Mockery::mock(TelegramClient::class);
        $client->shouldNotReceive('getFile');
        $client->shouldNotReceive('downloadFile');

        $handler = new class($client, Mockery::mock(LaporanService::class)) extends FlowHandler {
            public function exposeAttachment(array $message): ?string
            {
                return $this->handleIncomingAttachment($message);
            }
        };

        $this->assertNull($handler->exposeAttachment([
            'document' => [
                'file_id' => 'file_php',
                'file_name' => 'shell.php',
                'mime_type' => 'application/x-php',
                'file_size' => 1024,
            ],
        ]));

        $this->assertNull($handler->exposeAttachment([
            'document' => [
                'file_id' => 'file_svg',
                'file_name' => 'xss.svg',
                'mime_type' => 'image/svg+xml',
                'file_size' => 1024,
            ],
        ]));
    }

    public function test_customer_riwayat_status_filter_works_via_auth_id(): void
    {
        $user = User::create([
            'name' => 'Filter User',
            'email' => 'filter@example.com',
            'password' => bcrypt('password12345'),
            'role_id' => 2,
        ]);
        $customer = CustomerModel::create([
            'user_id' => $user->id,
            'nomor_telepon' => '081234567890',
        ]);
        $toko = Toko::create([
            'user_id' => 99,
            'nama_toko' => 'Toko Filter',
            'slug' => 'toko-filter',
            'status' => 'aktif',
        ]);
        $produk = Produk::create([
            'id_toko' => $toko->id_toko,
            'nama_produk' => 'Spotify Premium',
            'tipe_produk' => 'premium',
            'status' => 'aktif',
        ]);
        DB::table('tbl_tipe_layanan')->insert(['id_tipe' => 1, 'id_produk' => $produk->id_produk, 'nama_tipe' => 'Famplan', 'status' => 'aktif']);
        DB::table('tbl_varian_layanan')->insert(['id_varian' => 1, 'id_tipe' => 1, 'nama_varian' => '1 Bulan', 'harga' => 15000, 'durasi_hari' => 30, 'status' => 'aktif']);

        Pembelian::create([
            'order_id' => 'ORD-FILTER-OK',
            'id_customer' => $customer->id,
            'id_varian' => 1,
            'harga_saat_beli' => 15000,
            'status' => PembelianStatus::SUCCESS,
        ]);
        Pembelian::create([
            'order_id' => 'ORD-FILTER-EXP',
            'id_customer' => $customer->id,
            'id_varian' => 1,
            'harga_saat_beli' => 15000,
            'status' => PembelianStatus::EXPIRED,
        ]);

        $this->actingAs($user)
            ->get('/premium/riwayat?status=success')
            ->assertOk()
            ->assertSee('ORD-FILTER-OK')
            ->assertDontSee('ORD-FILTER-EXP');
    }
}
