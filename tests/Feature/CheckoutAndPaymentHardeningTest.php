<?php

namespace Tests\Feature;

use App\Enums\PembelianStatus;
use App\Enums\StokStatus;
use App\Models\CustomerModel;
use App\Models\Laporan;
use App\Models\MutasiSaldo;
use App\Models\Pembelian;
use App\Models\PembelianPaymentAttempt;
use App\Models\StokAkun;
use App\Models\Toko;
use App\Models\User;
use App\Models\Voucher;
use App\Services\PaymentProcessingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CheckoutAndPaymentHardeningTest extends TestCase
{
    protected User $sellerUser;
    protected User $customerUser;
    protected User $customerUser2;
    protected CustomerModel $customer;
    protected CustomerModel $customer2;
    protected Toko $toko;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        foreach ([
            'tbl_laporan_log', 'tbl_laporan_pesan', 'tbl_laporan',
            'tbl_pembelian_payment_attempts', 'tbl_mutasi_saldo',
            'tbl_pembelian_log', 'tbl_pembayaran', 'tbl_voucher_klaim',
            'tbl_voucher', 'tbl_stok_akun', 'tbl_pembelian',
            'tbl_varian_layanan', 'tbl_tipe_layanan', 'tbl_produk',
            'tbl_toko', 'tbl_customer', 'tbl_customer_tier',
            'setting_websites', 'tbl_setting_komisi', 'tripay_webhook_logs', 'users',
        ] as $tbl) {
            Schema::dropIfExists($tbl);
        }

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->unsignedTinyInteger('role_id')->default(2);
            $t->boolean('is_banned')->default(false);
            $t->boolean('must_change_password')->default(false);
            $t->string('profile_picture')->nullable();
            $t->bigInteger('telegram_chat_id')->nullable();
            $t->string('telegram_username')->nullable();
            $t->timestamp('telegram_linked_at')->nullable();
            $t->timestamp('telegram_blocked_at')->nullable();
            $t->string('notif_channel_laporan')->default('auto');
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('setting_websites', function (Blueprint $t) {
            $t->id();
            $t->string('site_name')->default('Lapaktifikasi');
            $t->boolean('is_midtrans_active')->default(true);
            $t->boolean('is_tripay_active')->default(true);
            $t->boolean('is_pakasir_active')->default(true);
            $t->integer('sla_respon_jam')->default(3);
            $t->timestamps();
        });

        Schema::create('tbl_setting_komisi', function (Blueprint $t) {
            $t->id();
            $t->decimal('komisi_default', 5, 2)->default(10);
            $t->boolean('is_maintenance')->default(false);
            $t->integer('digital_file_limit_mb')->default(250);
            $t->timestamps();
        });

        Schema::create('tbl_customer_tier', function (Blueprint $t) {
            $t->id('id_tier');
            $t->string('nama_tier');
            $t->decimal('minimal_belanja', 12, 2)->default(0);
            $t->integer('urutan')->default(1);
            $t->timestamps();
        });

        Schema::create('tbl_customer', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('nomor_telepon')->nullable();
            $t->string('kode_referral')->nullable();
            $t->decimal('total_belanja_akumulasi', 12, 2)->default(0);
            $t->unsignedBigInteger('id_tier_saat_ini')->nullable();
            $t->unsignedBigInteger('direferensikan_oleh')->nullable();
            $t->integer('jumlah_referral_sukses')->default(0);
            $t->timestamps();
        });

        Schema::create('tbl_toko', function (Blueprint $t) {
            $t->id('id_toko');
            $t->unsignedBigInteger('user_id');
            $t->string('nama_toko');
            $t->string('slug')->nullable();
            $t->string('status')->default('aktif');
            $t->boolean('is_banned')->default(false);
            $t->decimal('komisi_override', 5, 2)->nullable();
            $t->decimal('saldo', 12, 2)->default(0);
            $t->timestamp('telegram_grace_due_at')->nullable();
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

        Schema::create('tbl_stok_akun', function (Blueprint $t) {
            $t->id('id_stok');
            $t->unsignedBigInteger('id_varian');
            $t->string('email_username');
            $t->text('password_encrypted');
            $t->text('catatan')->nullable();
            $t->string('status')->default('tersedia');
            $t->unsignedBigInteger('id_pembelian')->nullable();
            $t->timestamp('reserved_at')->nullable();
            $t->timestamp('reserved_expired_at')->nullable();
            $t->timestamp('tanggal_terjual')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_pembelian', function (Blueprint $t) {
            $t->id('id_pembelian');
            $t->string('order_id')->unique();
            $t->unsignedBigInteger('id_customer');
            $t->unsignedBigInteger('id_varian');
            $t->unsignedBigInteger('id_stok')->nullable();
            $t->decimal('harga_saat_beli', 12, 2);
            $t->unsignedBigInteger('id_voucher_dipakai')->nullable();
            $t->unsignedBigInteger('id_event_item')->nullable();
            $t->decimal('harga_normal_sebelum_promo', 12, 2)->nullable();
            $t->decimal('potongan_event', 12, 2)->default(0);
            $t->decimal('nominal_diskon', 12, 2)->default(0);
            $t->string('payment_gateway')->nullable();
            $t->string('gateway_reference')->nullable();
            $t->string('status')->default('pending');
            $t->timestamp('reserved_until')->nullable();
            $t->timestamp('saldo_dikreditkan_at')->nullable();
            $t->timestamp('stok_terpenuhi_at')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_pembelian_payment_attempts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_pembelian');
            $t->string('order_id', 100)->unique();
            $t->string('payment_gateway', 30)->nullable();
            $t->string('gateway_reference', 150)->nullable();
            $t->string('status', 20)->default('active');
            $t->timestamps();
        });

        Schema::create('tbl_pembayaran', function (Blueprint $t) {
            $t->id('id_pembayaran');
            $t->unsignedBigInteger('id_pembelian')->unique();
            $t->string('metode_pembayaran')->nullable();
            $t->string('payment_gateway')->nullable();
            $t->decimal('jumlah_dibayar', 12, 2);
            $t->string('midtrans_transaction_id')->nullable();
            $t->timestamp('tanggal_bayar')->nullable();
            $t->timestamp('wa_sent_at')->nullable();
            $t->integer('wa_retry_count')->default(0);
            $t->timestamp('wa_last_retry_at')->nullable();
            $t->unsignedBigInteger('wa_last_retry_by')->nullable();
            $t->text('wa_response')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_pembelian_log', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_pembelian');
            $t->string('status_lama')->nullable();
            $t->string('status_baru');
            $t->string('sumber_perubahan')->nullable();
            $t->text('keterangan')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_mutasi_saldo', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_toko');
            $t->string('tipe');
            $t->decimal('nominal', 12, 2);
            $t->decimal('saldo_akhir', 12, 2);
            $t->string('keterangan')->nullable();
            $t->unsignedBigInteger('id_beli_produk')->nullable();
            $t->unsignedBigInteger('dibuat_oleh')->nullable();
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
            $t->timestamp('berlaku_dari')->nullable();
            $t->timestamp('berlaku_sampai')->nullable();
            $t->string('scope')->default('global');
            $t->unsignedBigInteger('id_toko')->nullable();
            $t->unsignedBigInteger('id_event')->nullable();
            $t->boolean('is_flash_drop')->default(false);
            $t->string('drop_label')->nullable();
            $t->unsignedBigInteger('dibuat_oleh')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('tbl_voucher_klaim', function (Blueprint $t) {
            $t->id('id_klaim');
            $t->unsignedBigInteger('id_voucher');
            $t->unsignedBigInteger('id_customer');
            $t->unsignedBigInteger('id_pembelian')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->unique(['id_voucher', 'id_customer']);
        });

        Schema::create('tbl_laporan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('id_pembelian')->nullable();
            $t->unsignedBigInteger('assigned_to')->nullable();
            $t->string('judul');
            $t->text('deskripsi');
            $t->string('gambar')->nullable();
            $t->string('status')->default('pending');
            $t->timestamp('first_response_at')->nullable();
            $t->timestamp('sla_due_at')->nullable();
            $t->timestamp('selesai_at')->nullable();
            $t->timestamp('escalated_at')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_laporan_pesan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('laporan_id');
            $t->unsignedBigInteger('sender_user_id');
            $t->string('sender_role', 20);
            $t->text('body');
            $t->string('sumber', 20)->default('web');
            $t->string('lampiran')->nullable();
            $t->bigInteger('telegram_message_id')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_laporan_log', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('laporan_id');
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('status_lama')->nullable();
            $t->string('status_baru');
            $t->string('sumber_perubahan')->nullable();
            $t->text('keterangan')->nullable();
            $t->timestamps();
        });

        Schema::create('tripay_webhook_logs', function (Blueprint $t) {
            $t->id();
            $t->string('reference')->nullable();
            $t->string('merchant_ref')->nullable();
            $t->integer('amount')->default(0);
            $t->string('status')->nullable();
            $t->json('payload')->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
        });

        DB::table('setting_websites')->insert(['id' => 1, 'site_name' => 'Lapaktifikasi']);
        DB::table('tbl_setting_komisi')->insert(['id' => 1, 'komisi_default' => 10, 'is_maintenance' => false]);

        $this->sellerUser = User::create([
            'name' => 'Seller Utama',
            'email' => 'seller@test.local',
            'password' => bcrypt('password12345'),
            'role_id' => 3,
        ]);

        $this->customerUser = User::create([
            'name' => 'Pembeli Satu',
            'email' => 'buyer1@test.local',
            'password' => bcrypt('password12345'),
            'role_id' => 2,
        ]);

        $this->customerUser2 = User::create([
            'name' => 'Pembeli Dua',
            'email' => 'buyer2@test.local',
            'password' => bcrypt('password12345'),
            'role_id' => 2,
        ]);

        $this->customer = CustomerModel::create([
            'user_id' => $this->customerUser->id,
            'nomor_telepon' => '081234567890',
        ]);

        $this->customer2 = CustomerModel::create([
            'user_id' => $this->customerUser2->id,
            'nomor_telepon' => '081234567899',
        ]);

        $this->toko = Toko::create([
            'user_id' => $this->sellerUser->id,
            'nama_toko' => 'Toko Uji',
            'slug' => 'toko-uji',
            'status' => 'aktif',
            'is_banned' => false,
            'saldo' => 0,
        ]);
        $this->toko->update(['status' => 'aktif']);

        DB::table('tbl_produk')->insert([
            'id_produk' => 1,
            'id_toko' => $this->toko->id_toko,
            'nama_produk' => 'Netflix Premium',
            'tipe_produk' => 'premium',
            'status' => 'aktif',
        ]);

        DB::table('tbl_tipe_layanan')->insert([
            'id_tipe' => 1,
            'id_produk' => 1,
            'nama_tipe' => 'Private',
            'status' => 'aktif',
        ]);

        for ($v = 1; $v <= 4; $v++) {
            DB::table('tbl_varian_layanan')->insert([
                'id_varian' => $v,
                'id_tipe' => 1,
                'nama_varian' => "{$v} Bulan",
                'harga' => 20000 * $v,
                'durasi_hari' => 30 * $v,
                'status' => 'aktif',
            ]);

            for ($s = 1; $s <= 2; $s++) {
                StokAkun::create([
                    'id_varian' => $v,
                    'email_username' => "akun_v{$v}_s{$s}@netflix.test",
                    'password_encrypted' => "pass_v{$v}_s{$s}",
                    'status' => StokStatus::TERSEDIA,
                ]);
            }
        }
    }

    public function test_checkout_idempotency_prevents_double_order_on_double_click(): void
    {
        $key = 'idem-checkout-click-12345678';

        $r1 = $this->actingAs($this->customerUser)->post('/proses_checkout_premium', [
            'id_varian' => 1,
            'expected_price' => 20000,
            '_idempotency_key' => $key,
        ]);

        $r2 = $this->actingAs($this->customerUser)->post('/proses_checkout_premium', [
            'id_varian' => 1,
            'expected_price' => 20000,
            '_idempotency_key' => $key,
        ]);

        $r1->assertRedirect();
        $r2->assertRedirect();
        $this->assertEquals(1, Pembelian::count());
        $this->assertEquals($r1->headers->get('Location'), $r2->headers->get('Location'));
    }

    public function test_checkout_reuses_pending_order_for_same_variant_and_enforces_max_3_pending_cap(): void
    {
        // Order 1 (varian 1)
        $this->actingAs($this->customerUser)->post('/proses_checkout_premium', ['id_varian' => 1])->assertRedirect();
        $order1 = Pembelian::firstOrFail();

        // Tab kedua coba pesan varian 1 lagi -> redirect ke order1 yang sama, tidak buat order baru
        $dup = $this->actingAs($this->customerUser)->post('/proses_checkout_premium', ['id_varian' => 1]);
        $dup->assertRedirect(route('metode_pembayaran', $order1->order_id));
        $this->assertEquals(1, Pembelian::count());

        // Order 2 & 3 (varian 2 & 3) -> diizinkan sampai 3 PENDING aktif
        $this->actingAs($this->customerUser)->post('/proses_checkout_premium', ['id_varian' => 2])->assertRedirect();
        $this->actingAs($this->customerUser)->post('/proses_checkout_premium', ['id_varian' => 3])->assertRedirect();
        $this->assertEquals(3, Pembelian::count());

        // Order 4 (varian 4) -> ditolak oleh batas anti-hoarding maks 3 PENDING
        $fourth = $this->actingAs($this->customerUser)->post('/proses_checkout_premium', ['id_varian' => 4]);
        $fourth->assertSessionHas('error');
        $this->assertEquals(3, Pembelian::count());
    }

    public function test_checkout_rejects_silent_price_jump_when_expected_price_mismatches(): void
    {
        $res = $this->actingAs($this->customerUser)->post('/proses_checkout_premium', [
            'id_varian' => 1,
            'expected_price' => 15000, // Harga aktual di DB adalah 20000
        ]);

        $res->assertSessionHas('error');
        $this->assertEquals(0, Pembelian::count());
    }

    public function test_voucher_quota_prevents_concurrent_pending_oversell(): void
    {
        Voucher::create([
            'kode' => 'LIMIT1',
            'tipe_diskon' => 'nominal',
            'nilai_diskon' => 5000,
            'minimal_transaksi' => 10000,
            'kuota_total' => 1,
            'kuota_terpakai' => 0,
            'scope' => 'global',
            'is_active' => true,
        ]);

        // Pembeli 1 checkout dengan voucher LIMIT1 (status masih PENDING)
        $this->actingAs($this->customerUser)->post('/proses_checkout_premium', [
            'id_varian' => 1,
            'kode_voucher' => 'LIMIT1',
        ])->assertRedirect();
        $this->assertEquals(1, Pembelian::count());

        // Pembeli 2 mencoba pakai kuota terakhir yang sama sementara Pembeli 1 masih PENDING -> DITOLAK!
        $res2 = $this->actingAs($this->customerUser2)->post('/proses_checkout_premium', [
            'id_varian' => 1,
            'kode_voucher' => 'LIMIT1',
        ]);
        $res2->assertSessionHas('error');
        $this->assertEquals(1, Pembelian::count());
    }

    public function test_switch_metode_records_attempt_and_late_webhook_with_old_order_id_succeeds(): void
    {
        Queue::fake();
        Mail::fake();
        config(['tripay.private_key' => 'secret-tripay-key']);

        $this->actingAs($this->customerUser)->post('/proses_checkout_premium', ['id_varian' => 1])->assertRedirect();
        $order = Pembelian::firstOrFail();
        $oldOrderId = $order->order_id;

        // Customer tekan Ganti Metode -> order_id dirotasi ke ULID baru
        $switchRes = $this->actingAs($this->customerUser)
            ->postJson(route('metode_pembayaran.switch', $oldOrderId));
        $switchRes->assertStatus(200)->assertJson(['success' => true]);

        $order->refresh();
        $this->assertNotEquals($oldOrderId, $order->order_id);
        $this->assertDatabaseHas('tbl_pembelian_payment_attempts', [
            'id_pembelian' => $order->id_pembelian,
            'order_id' => $oldOrderId,
            'status' => 'superseded',
        ]);

        // Tab lama yang polling dengan oldOrderId langsung mendapat status 'rotated' + redirect_url baru
        $pollOld = $this->actingAs($this->customerUser)->getJson(route('bukti_pembayaran.status_api', $oldOrderId));
        $pollOld->assertOk()->assertJson([
            'status' => 'rotated',
            'new_order_id' => $order->order_id,
        ]);

        // Webhook PAID dari TriPay masuk membawa oldOrderId -> TIDAK 404, langsung melunasi pesanan!
        $payload = json_encode([
            'reference' => 'DEV-T123',
            'merchant_ref' => $oldOrderId,
            'status' => 'PAID',
            'total_amount' => 20000,
            'fee_customer' => 0,
            'payment_method' => 'QRIS',
        ]);
        $sig = hash_hmac('sha256', $payload, 'secret-tripay-key');

        $cb = $this->call('POST', '/api/callback/tripay', [], [], [], [
            'HTTP_X-Callback-Signature' => $sig,
            'HTTP_X-Callback-Event' => 'payment_status',
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        $cb->assertStatus(200);
        $this->assertEquals(PembelianStatus::SUCCESS, $order->fresh()->status);
    }

    public function test_late_payment_after_expired_when_stock_is_zero_prevents_credential_leak_withholds_seller_saldo_and_allows_idempotent_fulfillment(): void
    {
        Queue::fake();
        Mail::fake();

        // Sisakan tepat 1 stok di varian 1
        StokAkun::where('id_varian', 1)->skip(1)->take(10)->delete();
        $this->assertEquals(1, StokAkun::where('id_varian', 1)->count());
        $onlyStok = StokAkun::where('id_varian', 1)->firstOrFail();

        // Pembeli A checkout -> reserve onlyStok
        $this->actingAs($this->customerUser)->post('/proses_checkout_premium', ['id_varian' => 1])->assertRedirect();
        $orderA = Pembelian::firstOrFail();

        // Order A expired -> stok dilepas DAN orderA.id_stok wajib dikosongkan
        app(PaymentProcessingService::class)->markAsFailed($orderA, 'expired', 'tripay');
        $orderA->refresh();
        $this->assertNull($orderA->id_stok);
        $this->assertEquals(StokStatus::TERSEDIA, $onlyStok->fresh()->status);

        // Pembeli B membeli onlyStok hingga lunas
        $this->actingAs($this->customerUser2)->post('/proses_checkout_premium', ['id_varian' => 1])->assertRedirect();
        $orderB = Pembelian::where('id_customer', $this->customer2->id)->firstOrFail();
        app(PaymentProcessingService::class)->markAsSuccess($orderB, [
            'payment_type' => 'qris',
            'payment_gateway' => 'tripay',
            'gross_amount' => 20000,
            'transaction_id' => 'TX-B',
        ]);
        $this->assertEquals(18000.0, (float) $this->toko->fresh()->saldo); // 90% dari 20000

        // Pembeli A TELAT BAYAR saat stok varian 1 sudah 0!
        app(PaymentProcessingService::class)->markAsSuccess($orderA, [
            'payment_type' => 'qris',
            'payment_gateway' => 'tripay',
            'gross_amount' => 20000,
            'transaction_id' => 'TX-A-LATE',
        ]);

        $orderA->refresh();
        $this->assertEquals(PembelianStatus::SUCCESS, $orderA->status);
        $this->assertNull($orderA->id_stok); // TIDAK boleh menunjuk stok Pembeli B!
        $this->assertEquals(18000.0, (float) $this->toko->fresh()->saldo); // Saldo seller DITAHAN untuk Order A!
        $this->assertEquals(1, Laporan::where('id_pembelian', $orderA->id_pembelian)->count()); // Tiket prioritas otomatis dibuat!

        // Pembeli A coba klik "Lihat Akun" -> tidak boleh bocor kredensial Pembeli B!
        $kredRes = $this->actingAs($this->customerUser)->getJson(route('premium.kredensial', $orderA->order_id));
        $kredRes->assertStatus(202)->assertJson(['awaiting_stock' => true]);
        $this->assertArrayNotHasKey('password', $kredRes->json());

        // Seller menambahkan 1 stok baru lalu klik "Penuhi Stok Otomatis"
        $replacementStok = StokAkun::create([
            'id_varian' => 1,
            'email_username' => 'pengganti@netflix.test',
            'password_encrypted' => 'secret_pengganti',
            'status' => StokStatus::TERSEDIA,
        ]);

        $fulfillRes = $this->actingAs($this->sellerUser)
            ->postJson(route('premium.order.fulfill_stock', $orderA->order_id));
        $fulfillRes->assertOk()->assertJson(['success' => true, 'saldo_credited' => true]);

        $orderA->refresh();
        $this->assertEquals($replacementStok->id_stok, $orderA->id_stok);
        $this->assertEquals(36000.0, (float) $this->toko->fresh()->saldo); // Saldo Order A baru cair sekarang!

        // Klik Penuhi Stok ke-2 kali ditolak cleanly (saldo tidak pernah dikreditkan 2x)
        $fulfillAgain = $this->actingAs($this->sellerUser)
            ->postJson(route('premium.order.fulfill_stock', $orderA->order_id));
        $fulfillAgain->assertStatus(422);
        $this->assertEquals(36000.0, (float) $this->toko->fresh()->saldo);
        $this->assertEquals(2, MutasiSaldo::where('id_toko', $this->toko->id_toko)->count());

        // Pembeli A sekarang bisa melihat kredensial penggantinya sendiri
        $kredOk = $this->actingAs($this->customerUser)->getJson(route('premium.kredensial', $orderA->order_id));
        $kredOk->assertOk()->assertJson([
            'email_username' => 'pengganti@netflix.test',
            'password' => 'secret_pengganti',
        ]);
    }

    public function test_banned_store_blocks_pending_payment_and_cancels_order(): void
    {
        $this->actingAs($this->customerUser)->post('/proses_checkout_premium', ['id_varian' => 1])->assertRedirect();
        $order = Pembelian::firstOrFail();

        // Admin mem-ban toko di tengah order PENDING
        $this->toko->update(['is_banned' => true, 'status' => 'nonaktif']);

        $res = $this->actingAs($this->customerUser)
            ->postJson(route('metode_pembayaran.generate', $order->order_id), [
                'gateway' => 'tripay',
                'channel' => 'QRIS',
            ]);

        $res->assertStatus(422)->assertJson(['error_code' => 'STORE_DISABLED']);
        $this->assertEquals(PembelianStatus::CANCELLED, $order->fresh()->status);
    }
}
