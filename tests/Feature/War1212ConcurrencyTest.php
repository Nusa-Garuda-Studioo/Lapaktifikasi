<?php

namespace Tests\Feature;

use App\Enums\PembelianStatus;
use App\Enums\StokStatus;
use App\Models\CustomerModel;
use App\Models\EventItem;
use App\Models\EventPromo;
use App\Models\Pembelian;
use App\Models\StokAkun;
use App\Models\Toko;
use App\Models\User;
use App\Models\WarDropAttempt;
use App\Services\EventPromoService;
use App\Services\PaymentProcessingService;
use App\Services\WarDropService;
use App\Services\WarModeService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class War1212ConcurrencyTest extends TestCase
{
    protected Toko $toko;
    protected int $varianId;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        WarDropService::resetRuntimeCaches();
        WarModeService::resetSchemaCache();
        EventPromoService::resetSchemaCache();
        Mail::fake();
        Queue::fake();

        config([
            'services.turnstile.enabled' => false,
            'services.turnstile.site_key' => null,
            'services.turnstile.secret_key' => null,
        ]);

        $this->cleanUpTables([
            'tbl_war_drop_attempts',
            'tbl_pembelian_payment_attempts',
            'tbl_event_reminder',
            'tbl_event_item',
            'tbl_event_promo',
            'tbl_mutasi_saldo',
            'tbl_pembelian_log',
            'tbl_pembayaran',
            'tbl_voucher_klaim',
            'tbl_voucher',
            'tbl_stok_akun',
            'tbl_pembelian',
            'tbl_varian_layanan',
            'tbl_tipe_layanan',
            'tbl_produk',
            'tbl_toko',
            'tbl_customer',
            'tbl_customer_tier',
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
            $t->boolean('referral_credited')->default(false);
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
            $t->string('status')->default('aktif');
            $t->timestamps();
        });

        Schema::create('tbl_stok_akun', function (Blueprint $t) {
            $t->id('id_stok');
            $t->unsignedBigInteger('id_varian');
            $t->unsignedBigInteger('id_pembelian')->nullable();
            $t->string('email_akun')->nullable();
            $t->string('password_akun')->nullable();
            $t->string('status')->default('tersedia');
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

        Schema::create('tbl_pembayaran', function (Blueprint $t) {
            $t->id('id_pembayaran');
            $t->unsignedBigInteger('id_pembelian');
            $t->string('metode_pembayaran')->nullable();
            $t->string('payment_gateway')->nullable();
            $t->decimal('jumlah_dibayar', 12, 2)->default(0);
            $t->string('midtrans_transaction_id')->nullable();
            $t->timestamp('tanggal_bayar')->nullable();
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
            $t->decimal('saldo_awal', 12, 2)->default(0);
            $t->decimal('saldo_akhir', 12, 2)->default(0);
            $t->string('referensi')->nullable();
            $t->text('keterangan')->nullable();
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
            $t->id();
            $t->unsignedBigInteger('id_voucher');
            $t->unsignedBigInteger('id_customer');
            $t->unsignedBigInteger('id_pembelian')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('tbl_event_promo', function (Blueprint $t) {
            $t->id('id_event');
            $t->string('nama_event');
            $t->string('slug')->unique();
            $t->string('tipe_event')->default('tanggal_kembar');
            $t->string('tagline')->nullable();
            $t->text('deskripsi')->nullable();
            $t->string('banner_image')->nullable();
            $t->string('accent_color')->default('#5417D7');
            $t->timestamp('teaser_mulai_pada')->nullable();
            $t->timestamp('mulai_pada');
            $t->timestamp('selesai_pada');
            $t->boolean('is_active')->default(true);
            $t->boolean('war_mode_enabled')->default(false);
            $t->unsignedSmallInteger('war_window_before_minutes')->default(10);
            $t->unsignedSmallInteger('war_window_after_minutes')->default(20);
            $t->unsignedSmallInteger('war_payment_ttl_minutes')->default(5);
            $t->integer('priority')->default(20);
            $t->boolean('allow_voucher_stacking')->default(false);
            $t->integer('default_max_per_customer')->default(1);
            $t->timestamp('auto_broadcast_sent_at')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_event_item', function (Blueprint $t) {
            $t->id('id_event_item');
            $t->unsignedBigInteger('id_event');
            $t->unsignedBigInteger('id_varian');
            $t->unsignedBigInteger('id_toko');
            $t->decimal('harga_normal_snapshot', 12, 2);
            $t->decimal('harga_promo', 12, 2);
            $t->integer('kuota_promo');
            $t->integer('kuota_direservasi')->default(0);
            $t->integer('kuota_terpakai')->default(0);
            $t->integer('max_per_customer')->default(1);
            $t->string('status')->default('approved');
            $t->boolean('is_war_item')->default(false);
            $t->boolean('war_lock_before_start')->default(true);
            $t->unsignedSmallInteger('war_payment_ttl_minutes')->nullable();
            $t->timestamp('war_sold_out_at')->nullable();
            $t->unsignedInteger('war_elapsed_ms')->nullable();
            $t->string('war_winner_display_name', 60)->nullable();
            $t->unsignedBigInteger('submitted_by')->nullable();
            $t->text('rejection_reason')->nullable();
            $t->integer('urutan')->default(0);
            $t->timestamps();
        });

        Schema::create('tbl_event_reminder', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_event');
            $t->unsignedBigInteger('user_id');
            $t->string('channel')->default('both');
            $t->timestamp('notified_at')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_pembelian_payment_attempts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_pembelian');
            $t->string('order_id')->unique();
            $t->string('payment_gateway')->nullable();
            $t->string('gateway_reference')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('tbl_war_drop_attempts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_event_item');
            $t->unsignedBigInteger('user_id')->nullable();
            $t->unsignedBigInteger('id_pembelian')->nullable();
            $t->string('status', 32);
            $t->unsignedInteger('elapsed_ms')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->string('user_agent_hash', 64)->nullable();
            $t->string('drop_token_id', 64)->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        DB::table('setting_websites')->insert(['site_name' => 'Lapaktifikasi']);
        DB::table('tbl_setting_komisi')->insert(['komisi_default' => 10, 'is_maintenance' => false]);

        $seller = User::create([
            'name' => 'Seller Official',
            'email' => 'seller@war.test',
            'password' => bcrypt('password123'),
            'role_id' => 3,
        ]);

        $this->toko = Toko::create([
            'user_id' => $seller->id,
            'nama_toko' => 'Lapaktifikasi Official',
            'slug' => 'lapaktifikasi-official',
            'status' => 'aktif',
            'is_banned' => false,
            'saldo' => 0,
        ]);
        $this->toko->update(['status' => 'aktif']);

        $produkId = DB::table('tbl_produk')->insertGetId([
            'id_toko' => $this->toko->id_toko,
            'nama_produk' => 'ChatGPT Plus 1 Bulan',
            'tipe_produk' => 'premium',
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $tipeId = DB::table('tbl_tipe_layanan')->insertGetId([
            'id_produk' => $produkId,
            'nama_tipe' => 'Private',
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->varianId = DB::table('tbl_varian_layanan')->insertGetId([
            'id_tipe' => $tipeId,
            'nama_varian' => '1 Bulan Full Garansi',
            'harga' => 320000,
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createCustomerUser(string $name, string $email): array
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => bcrypt('password123'),
            'role_id' => 2,
        ]);

        $customer = CustomerModel::create([
            'user_id' => $user->id,
            'nomor_telepon' => '0812' . rand(10000000, 99999999),
        ]);

        return [$user, $customer];
    }

    private function seedStock(int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            StokAkun::create([
                'id_varian' => $this->varianId,
                'email_akun' => "chatgpt{$i}@example.com",
                'password_akun' => "pass{$i}",
                'status' => StokStatus::TERSEDIA,
            ]);
        }
    }

    public function test_pre_start_lock_blocks_war_web_checkout_and_api_before_start_time(): void
    {
        $this->seedStock(1);
        [$user] = $this->createCustomerUser('Early Bird', 'early@war.test');

        $event = EventPromo::create([
            'nama_event' => 'War 12.12 Upcoming',
            'slug' => 'war-12-12-upcoming',
            'tipe_event' => 'tanggal_kembar',
            'teaser_mulai_pada' => now()->subHour(),
            'mulai_pada' => now()->addMinutes(5),
            'selesai_pada' => now()->addHours(2),
            'is_active' => true,
        ]);

        $item = EventItem::create([
            'id_event' => $event->id_event,
            'id_varian' => $this->varianId,
            'id_toko' => $this->toko->id_toko,
            'harga_normal_snapshot' => 320000,
            'harga_promo' => 0,
            'kuota_promo' => 1,
            'max_per_customer' => 1,
            'status' => 'approved',
            'is_war_item' => true,
            'war_lock_before_start' => true,
        ]);

        // 1. Minta Drop Token sebelum 12:12 -> 425 Too Early
        $this->actingAs($user)
            ->postJson("/api/war/token/{$item->id_event_item}")
            ->assertStatus(425)
            ->assertJsonPath('status', 'too_early');

        // 2. Tembak langsung /api/war/claim sebelum 12:12 -> 425 Too Early
        $this->actingAs($user)
            ->postJson("/api/war/claim/{$item->id_event_item}", ['drop_token' => 'fake'])
            ->assertStatus(425)
            ->assertJsonPath('status', 'too_early');

        // 3. Coba colong start lewat form checkout reguler /proses_checkout_premium
        $this->actingAs($user)
            ->post('/proses_checkout_premium', ['id_varian' => $this->varianId])
            ->assertRedirect()
            ->assertSessionHas('error');

        // 4. Coba colong start lewat API /api/v1/checkout -> 403 Forbidden
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/checkout', ['id_varian' => $this->varianId])
            ->assertStatus(403);

        $this->assertSame(0, Pembelian::count());
        $this->assertSame(1, StokAkun::where('status', StokStatus::TERSEDIA)->count());
    }

    public function test_atomic_one_stock_rp0_main_prize_allows_exactly_one_winner_and_transparent_sold_out(): void
    {
        $this->seedStock(1);

        $event = EventPromo::create([
            'nama_event' => 'Event 12.12 Main Drop',
            'slug' => 'event-12-12-live',
            'tipe_event' => 'tanggal_kembar',
            'mulai_pada' => now()->subSeconds(2),
            'selesai_pada' => now()->addHours(2),
            'is_active' => true,
            'war_mode_enabled' => true,
        ]);

        $item = EventItem::create([
            'id_event' => $event->id_event,
            'id_varian' => $this->varianId,
            'id_toko' => $this->toko->id_toko,
            'harga_normal_snapshot' => 320000,
            'harga_promo' => 0,
            'kuota_promo' => 1,
            'max_per_customer' => 1,
            'status' => 'approved',
            'is_war_item' => true,
            'war_lock_before_start' => true,
        ]);

        $participants = [];
        for ($i = 1; $i <= 15; $i++) {
            $name = $i === 1 ? 'Rizki Pratama' : "Peserta {$i}";
            [$u] = $this->createCustomerUser($name, "peserta{$i}@war.test");
            $participants[] = $u;
        }

        // Semua 15 user dapat Drop Token secara sah (simulasi 15 user sudah siap tepat 12:12:00)
        $tokens = [];
        foreach ($participants as $u) {
            $tokRes = $this->actingAs($u)->postJson("/api/war/token/{$item->id_event_item}");
            $tokRes->assertStatus(200);
            $tokens[$u->id] = $tokRes->json('drop_token');
        }

        // 15 user menembak klaim serentak
        $wonCount = 0;
        $soldOutCount = 0;
        $lastSoldOutBody = null;

        foreach ($participants as $u) {
            $res = $this->actingAs($u)->postJson("/api/war/claim/{$item->id_event_item}", [
                'drop_token' => $tokens[$u->id],
            ]);
            $res->assertStatus(200);
            $status = $res->json('status');

            if ($status === 'won') {
                $wonCount++;
                $this->assertTrue((bool) $res->json('is_free'));
                $this->assertNotEmpty($res->json('order_id'));
            } elseif ($status === 'sold_out') {
                $soldOutCount++;
                $lastSoldOutBody = $res->json();
            }
        }

        $this->assertSame(1, $wonCount, 'Harus tepat 1 pemenang untuk stok 1.');
        $this->assertSame(14, $soldOutCount, 'Sisa 14 peserta harus langsung dapat status sold_out.');
        $this->assertSame(1, Pembelian::count(), 'Tidak boleh ada oversell di tbl_pembelian.');

        $order = Pembelian::first();
        $this->assertSame(PembelianStatus::SUCCESS, $order->status);
        $this->assertEquals(0, (int) round((float) $order->harga_saat_beli));
        $this->assertNotNull($order->id_stok);
        $this->assertSame(StokStatus::TERJUAL, StokAkun::find($order->id_stok)->status);

        $item->refresh();
        $this->assertSame(1, (int) $item->kuota_terpakai);
        $this->assertSame(0, (int) $item->kuota_direservasi);
        $this->assertSame('R***i', $item->war_winner_display_name);
        $this->assertNotNull($item->war_elapsed_ms);

        // Peserta yang kalah menerima transparansi nama tersamarkan + CTA promo
        $this->assertSame('R***i', $lastSoldOutBody['winner_display_name']);
        $this->assertSame('#diskon-app', $lastSoldOutBody['redirect_promo_anchor']);

        // Audit log pemenang tercatat
        $this->assertSame(1, WarDropAttempt::where('id_event_item', $item->id_event_item)->where('status', 'won')->count());
    }

    public function test_replay_drop_token_and_per_user_limit_are_blocked(): void
    {
        $this->seedStock(5);
        [$user] = $this->createCustomerUser('Double Clicker', 'dc@war.test');

        $event = EventPromo::create([
            'nama_event' => 'War Multi Kuota',
            'slug' => 'war-multi',
            'tipe_event' => 'flash_sale',
            'mulai_pada' => now()->subMinutes(1),
            'selesai_pada' => now()->addHours(2),
            'is_active' => true,
        ]);

        $item = EventItem::create([
            'id_event' => $event->id_event,
            'id_varian' => $this->varianId,
            'id_toko' => $this->toko->id_toko,
            'harga_normal_snapshot' => 320000,
            'harga_promo' => 0,
            'kuota_promo' => 5,
            'max_per_customer' => 1,
            'status' => 'approved',
            'is_war_item' => true,
        ]);

        $tok = $this->actingAs($user)
            ->postJson("/api/war/token/{$item->id_event_item}")
            ->assertStatus(200)
            ->json('drop_token');

        // Klaim pertama berhasil
        $this->actingAs($user)
            ->postJson("/api/war/claim/{$item->id_event_item}", ['drop_token' => $tok])
            ->assertStatus(200)
            ->assertJsonPath('status', 'won');

        // Replay token yang sama -> 403 invalid_token
        $this->actingAs($user)
            ->postJson("/api/war/claim/{$item->id_event_item}", ['drop_token' => $tok])
            ->assertStatus(403)
            ->assertJsonPath('status', 'invalid_token');

        // Simulasikan setelah lewat jendela rate limit 10 detik: minta token baru -> harus ditolak 409 limit_reached
        $this->travel(11)->seconds();

        $tok2 = $this->actingAs($user)
            ->postJson("/api/war/token/{$item->id_event_item}")
            ->assertStatus(200)
            ->json('drop_token');

        $this->actingAs($user)
            ->postJson("/api/war/claim/{$item->id_event_item}", ['drop_token' => $tok2])
            ->assertStatus(409)
            ->assertJsonPath('status', 'limit_reached');

        $this->assertSame(1, Pembelian::count());
    }

    public function test_paid_war_item_uses_5_minute_ttl_and_releases_slot_on_expiration(): void
    {
        $this->seedStock(1);
        [$userA] = $this->createCustomerUser('User A', 'a@war.test');
        [$userB] = $this->createCustomerUser('User B', 'b@war.test');

        $event = EventPromo::create([
            'nama_event' => 'War Diskon 90%',
            'slug' => 'war-90',
            'tipe_event' => 'tanggal_kembar',
            'mulai_pada' => now()->subMinute(),
            'selesai_pada' => now()->addHours(2),
            'is_active' => true,
            'war_payment_ttl_minutes' => 5,
        ]);

        $item = EventItem::create([
            'id_event' => $event->id_event,
            'id_varian' => $this->varianId,
            'id_toko' => $this->toko->id_toko,
            'harga_normal_snapshot' => 320000,
            'harga_promo' => 15000,
            'kuota_promo' => 1,
            'max_per_customer' => 1,
            'status' => 'approved',
            'is_war_item' => true,
            'war_payment_ttl_minutes' => 5,
        ]);

        // User A amankan slot berbayar
        $tokA = $this->actingAs($userA)->postJson("/api/war/token/{$item->id_event_item}")->json('drop_token');
        $resA = $this->actingAs($userA)->postJson("/api/war/claim/{$item->id_event_item}", ['drop_token' => $tokA]);
        $resA->assertStatus(200)
            ->assertJsonPath('status', 'reserved')
            ->assertJsonPath('payment_ttl_minutes', 5);

        $orderA = Pembelian::where('order_id', $resA->json('order_id'))->first();
        $this->assertNotNull($orderA);
        $this->assertTrue(now()->diffInMinutes($orderA->reserved_until, false) <= 5);
        $this->assertTrue(now()->diffInMinutes($orderA->reserved_until, false) >= 4);

        // User B melihat kuota habis saat User A belum bayar
        $this->actingAs($userB)
            ->postJson("/api/war/token/{$item->id_event_item}")
            ->assertStatus(200)
            ->assertJsonPath('status', 'sold_out');

        // Simulasikan pesanan User A kedaluwarsa (>5 menit) -> dilepas oleh PaymentProcessingService
        app(PaymentProcessingService::class)->markAsFailed($orderA, 'expired', 'war_test');

        // Slot harus langsung kembali terbuka untuk User B
        $tokB = $this->actingAs($userB)
            ->postJson("/api/war/token/{$item->id_event_item}")
            ->assertStatus(200)
            ->assertJsonPath('status', 'ready')
            ->json('drop_token');

        $this->actingAs($userB)
            ->postJson("/api/war/claim/{$item->id_event_item}", ['drop_token' => $tokB])
            ->assertStatus(200)
            ->assertJsonPath('status', 'reserved');
    }

    public function test_api_v1_checkout_is_blocked_for_active_war_item(): void
    {
        $this->seedStock(1);
        [$user] = $this->createCustomerUser('Bot Script', 'bot@war.test');

        $event = EventPromo::create([
            'nama_event' => 'War Live API Block',
            'slug' => 'war-api-block',
            'tipe_event' => 'tanggal_kembar',
            'mulai_pada' => now()->subMinute(),
            'selesai_pada' => now()->addHours(2),
            'is_active' => true,
        ]);

        EventItem::create([
            'id_event' => $event->id_event,
            'id_varian' => $this->varianId,
            'id_toko' => $this->toko->id_toko,
            'harga_normal_snapshot' => 320000,
            'harga_promo' => 0,
            'kuota_promo' => 1,
            'max_per_customer' => 1,
            'status' => 'approved',
            'is_war_item' => true,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/checkout', ['id_varian' => $this->varianId])
            ->assertStatus(403);

        $this->assertSame(0, Pembelian::count());
    }

    public function test_turnstile_verification_blocks_bots_and_allows_valid_humans(): void
    {
        $this->seedStock(1);
        [$user] = $this->createCustomerUser('Human Buyer', 'human@war.test');

        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
        ]);

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::sequence()
                ->push(['success' => false, 'error-codes' => ['invalid-input-response']], 200)
                ->push(['success' => true], 200),
        ]);

        $event = EventPromo::create([
            'nama_event' => 'War Turnstile',
            'slug' => 'war-turnstile',
            'tipe_event' => 'tanggal_kembar',
            'mulai_pada' => now()->subMinute(),
            'selesai_pada' => now()->addHours(2),
            'is_active' => true,
        ]);

        $item = EventItem::create([
            'id_event' => $event->id_event,
            'id_varian' => $this->varianId,
            'id_toko' => $this->toko->id_toko,
            'harga_normal_snapshot' => 320000,
            'harga_promo' => 0,
            'kuota_promo' => 1,
            'max_per_customer' => 1,
            'status' => 'approved',
            'is_war_item' => true,
        ]);

        $tok = $this->actingAs($user)->postJson("/api/war/token/{$item->id_event_item}")->json('drop_token');

        // 1. Tanpa token Turnstile -> 422 turnstile_failed
        $this->actingAs($user)
            ->postJson("/api/war/claim/{$item->id_event_item}", ['drop_token' => $tok])
            ->assertStatus(422)
            ->assertJsonPath('status', 'turnstile_failed');

        // 2. Token Turnstile invalid (mock gagal) -> 422 turnstile_failed
        $this->actingAs($user)
            ->postJson("/api/war/claim/{$item->id_event_item}", [
                'drop_token' => $tok,
                'turnstile_token' => 'bad-bot-token',
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'turnstile_failed');

        $this->assertSame(2, WarDropAttempt::where('status', 'rejected_bot')->count());

        // 3. User sah dengan Token Turnstile valid -> lolos & menang (user baru agar tidak kena rate-limit 2/10s dari percobaan bot di atas)
        [$human2] = $this->createCustomerUser('Valid Human', 'human2@war.test');
        $tok2 = $this->actingAs($human2)->postJson("/api/war/token/{$item->id_event_item}")->json('drop_token');

        $this->actingAs($human2)
            ->postJson("/api/war/claim/{$item->id_event_item}", [
                'drop_token' => $tok2,
                'turnstile_token' => 'valid-human-token',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'won');
    }

    public function test_war_mode_pauses_live_badges_and_exposes_server_clock_status(): void
    {
        [$user] = $this->createCustomerUser('Viewer', 'viewer@war.test');

        // Event mulai 5 menit lagi (masuk jendela otomatis H-10 menit)
        $event = EventPromo::create([
            'nama_event' => 'Event 12.12 H-5',
            'slug' => 'event-12-12-h5',
            'tipe_event' => 'tanggal_kembar',
            'mulai_pada' => now()->addMinutes(5),
            'selesai_pada' => now()->addHours(2),
            'is_active' => true,
            'war_window_before_minutes' => 10,
            'war_window_after_minutes' => 20,
        ]);

        $item = EventItem::create([
            'id_event' => $event->id_event,
            'id_varian' => $this->varianId,
            'id_toko' => $this->toko->id_toko,
            'harga_normal_snapshot' => 320000,
            'harga_promo' => 0,
            'kuota_promo' => 1,
            'status' => 'approved',
            'is_war_item' => true,
        ]);

        // /api/live/badges harus langsung pause tanpa query berat saat War Mode aktif
        $this->actingAs($user)
            ->getJson('/api/live/badges')
            ->assertStatus(200)
            ->assertJsonPath('war_mode', true)
            ->assertJsonPath('paused', true);

        // /api/war/status/{slug} mengembalikan server_now_ms dan status item upcoming
        $this->getJson("/api/war/status/{$event->slug}")
            ->assertStatus(200)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('war_mode', true)
            ->assertJsonPath("items.{$item->id_event_item}.status", 'upcoming')
            ->assertJsonPath("items.{$item->id_event_item}.is_free", true);
    }

    public function test_admin_can_create_rp0_war_item_reject_invalid_sub1000_and_toggle_war_mode(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@war.test',
            'password' => bcrypt('password123'),
            'role_id' => 1,
        ]);

        $event = EventPromo::create([
            'nama_event' => 'Admin Event 12.12',
            'slug' => 'admin-12-12',
            'tipe_event' => 'tanggal_kembar',
            'mulai_pada' => now()->addHour(),
            'selesai_pada' => now()->addHours(3),
            'is_active' => true,
        ]);

        // Nominal ganjil Rp 500 harus ditolak
        $this->actingAs($admin)
            ->post(route('admin.event.items.store', $event->id_event), [
                'id_varian' => $this->varianId,
                'harga_promo' => 500,
                'kuota_promo' => 1,
                'is_war_item' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, EventItem::count());

        // Nominal Rp 0 (Gratis 100%) diterima
        $this->actingAs($admin)
            ->post(route('admin.event.items.store', $event->id_event), [
                'id_varian' => $this->varianId,
                'harga_promo' => 0,
                'kuota_promo' => 1,
                'is_war_item' => 1,
                'war_lock_before_start' => 1,
                'war_payment_ttl_minutes' => 5,
            ])
            ->assertRedirect(route('admin.event.show', $event->id_event))
            ->assertSessionHas('success');

        $item = EventItem::first();
        $this->assertNotNull($item);
        $this->assertTrue($item->isFreeDrop());
        $this->assertTrue($item->isWarProtected());

        // Toggle War Mode manual
        $this->actingAs($admin)
            ->post(route('admin.event.toggle_war_mode', $event->id_event))
            ->assertRedirect()
            ->assertSessionHas('success');

        $event->refresh();
        $this->assertTrue((bool) $event->war_mode_enabled);
    }
}
