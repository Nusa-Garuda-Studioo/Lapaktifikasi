<?php

namespace Tests\Feature;

use App\Models\CustomerModel;
use App\Models\EventPromo;
use App\Models\EventReminder;
use App\Models\User;
use App\Models\Voucher;
use App\Services\EventPromoService;
use App\Services\Telegram\TelegramClient;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class EventPromoLifecycleTest extends TestCase
{
    protected User $admin;
    protected User $customerUser;
    protected CustomerModel $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cleanUpTables([
            'tbl_event_reminder',
            'tbl_event_item',
            'tbl_event_promo',
            'tbl_voucher_klaim',
            'tbl_voucher',
            'tbl_pembelian',
            'tbl_stok_akun',
            'tbl_varian_layanan',
            'tbl_tipe_layanan',
            'tbl_produk',
            'tbl_toko',
            'tbl_customer',
            'push_subscriptions',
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
            $t->string('telegram_chat_id')->nullable();
            $t->string('telegram_username')->nullable();
            $t->timestamp('telegram_linked_at')->nullable();
            $t->timestamp('telegram_blocked_at')->nullable();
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
            $t->string('status', 30)->default('tersedia');
            $t->timestamps();
        });

        Schema::create('tbl_pembelian', function (Blueprint $t) {
            $t->id('id_pembelian');
            $t->string('order_id', 40)->unique();
            $t->unsignedBigInteger('id_customer');
            $t->unsignedBigInteger('id_varian');
            $t->decimal('harga_saat_beli', 12, 2);
            $t->unsignedBigInteger('id_voucher_dipakai')->nullable();
            $t->decimal('nominal_diskon', 12, 2)->default(0);
            $t->string('status', 50)->default('pending');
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

        Schema::create('tbl_voucher_klaim', function (Blueprint $t) {
            $t->id('id_klaim');
            $t->unsignedBigInteger('id_voucher');
            $t->unsignedBigInteger('id_customer');
            $t->unsignedBigInteger('id_pembelian')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('push_subscriptions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->text('endpoint');
            $t->string('endpoint_hash', 64)->unique();
            $t->string('public_key')->nullable();
            $t->string('auth_token')->nullable();
            $t->string('content_encoding')->nullable();
            $t->timestamps();
        });

        // Jalankan migrasi additive asli kita pada SQLite :memory:
        $migration = require database_path('migrations/2026_12_10_000001_create_event_promo_tables.php');
        $migration->up();

        DB::table('setting_websites')->insert(['id' => 1, 'site_name' => 'Lapaktifikasi']);
        DB::table('tbl_setting_komisi')->insert(['id' => 1, 'komisi_default' => 10, 'is_maintenance' => false]);

        $this->admin = User::create([
            'name' => 'Admin Event',
            'email' => 'admin-ev@example.com',
            'password' => bcrypt('password12345'),
            'role_id' => 1,
        ]);

        $this->customerUser = User::create([
            'name' => 'Customer Event',
            'email' => 'cust-ev@example.com',
            'password' => bcrypt('password12345'),
            'role_id' => 2,
            'telegram_chat_id' => '99887766',
            'telegram_linked_at' => now(),
        ]);

        $this->customer = CustomerModel::create([
            'user_id' => $this->customerUser->id,
            'nomor_telepon' => '081234567890',
        ]);
    }

    public function test_additive_migration_creates_event_tables_and_columns(): void
    {
        $this->assertTrue(Schema::hasTable('tbl_event_promo'));
        $this->assertTrue(Schema::hasTable('tbl_event_item'));
        $this->assertTrue(Schema::hasTable('tbl_event_reminder'));
        $this->assertTrue(Schema::hasColumn('tbl_voucher', 'id_event'));
        $this->assertTrue(Schema::hasColumn('tbl_voucher', 'is_flash_drop'));
        $this->assertTrue(Schema::hasColumn('tbl_pembelian', 'id_event_item'));
        $this->assertTrue(Schema::hasColumn('tbl_pembelian', 'potongan_event'));
    }

    public function test_preset_generator_builds_tanggal_kembar_and_payday_schedules(): void
    {
        $service = new EventPromoService();

        $dec9 = Carbon::create(2026, 12, 9, 10, 0, 0, 'Asia/Jakarta');
        $preset1212 = $service->buildPreset('tanggal_kembar', null, null, $dec9);
        $this->assertStringContainsString('12.12', $preset1212['nama_event']);
        $this->assertStringStartsWith('2026-12-12', $preset1212['mulai_pada']);
        $this->assertStringStartsWith('2026-12-09', $preset1212['teaser_mulai_pada']);

        $dec15 = Carbon::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta');
        $preset11 = $service->buildPreset('tanggal_kembar', null, null, $dec15);
        $this->assertStringContainsString('1.1', $preset11['nama_event']);
        $this->assertStringStartsWith('2027-01-01', $preset11['mulai_pada']);

        $payday = $service->buildPreset('payday', null, null, $dec9);
        $this->assertEquals('payday', $payday['tipe_event']);
        $this->assertStringStartsWith('2026-12-25', $payday['mulai_pada']);
    }

    public function test_admin_can_create_event_voucher_drop_and_featured_priority_picks_live_over_teaser(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.event.store'), [
                'nama_event' => 'Promo Tanggal Kembar 12.12',
                'tipe_event' => 'tanggal_kembar',
                'tagline' => 'Diskon besar 12.12!',
                'teaser_mulai_pada' => now()->subDay()->format('Y-m-d\TH:i'),
                'mulai_pada' => now()->subHour()->format('Y-m-d\TH:i'),
                'selesai_pada' => now()->addHours(10)->format('Y-m-d\TH:i'),
                'priority' => 30,
                'is_active' => 1,
                'default_max_per_customer' => 1,
            ])
            ->assertRedirect();

        $liveEvent = EventPromo::firstOrFail();
        $this->assertEquals('live', $liveEvent->phase());

        // Buat event teaser dengan priority lebih tinggi: Live tetap menang untuk featured banner!
        EventPromo::create([
            'nama_event' => 'Teaser 1.1',
            'slug' => 'teaser-1-1',
            'tipe_event' => 'tanggal_kembar',
            'teaser_mulai_pada' => now()->subHour(),
            'mulai_pada' => now()->addDays(2),
            'selesai_pada' => now()->addDays(3),
            'is_active' => true,
            'priority' => 99,
        ]);

        $featured = app(EventPromoService::class)->getFeaturedBannerEvent();
        $this->assertNotNull($featured);
        $this->assertEquals($liveEvent->id_event, $featured->id_event);

        // Admin menambahkan Voucher Drop yang baru buka 2 jam lagi & yang sudah buka
        $this->actingAs($this->admin)
            ->post(route('admin.event.vouchers.store', $liveEvent->id_event), [
                'kode' => 'DROPOPEN',
                'drop_label' => 'Drop Sekarang',
                'tipe_diskon' => 'nominal',
                'nilai_diskon' => 5000,
                'minimal_transaksi' => 10000,
                'kuota_total' => 20,
                'berlaku_dari' => now()->subMinutes(10)->format('Y-m-d\TH:i'),
                'berlaku_sampai' => now()->addHours(5)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect();

        $vOpen = Voucher::where('kode', 'DROPOPEN')->firstOrFail();

        $vLocked = Voucher::create([
            'kode' => 'DROPLOCKED',
            'tipe_diskon' => 'nominal',
            'nilai_diskon' => 10000,
            'minimal_transaksi' => 10000,
            'kuota_total' => 10,
            'kuota_terpakai' => 0,
            'scope' => 'global',
            'id_event' => $liveEvent->id_event,
            'is_flash_drop' => true,
            'drop_label' => 'Drop 20:00 WIB',
            'berlaku_dari' => now()->addHours(2),
            'berlaku_sampai' => now()->addHours(5),
            'is_active' => true,
        ]);

        // Customer klaim voucher belum dibuka -> gagal dengan error
        $this->actingAs($this->customerUser)
            ->post(route('event.voucher.claim', [$liveEvent->id_event, $vLocked->id_voucher]))
            ->assertRedirect()
            ->assertSessionHas('error');

        // Customer klaim voucher sudah dibuka -> sukses
        $this->actingAs($this->customerUser)
            ->post(route('event.voucher.claim', [$liveEvent->id_event, $vOpen->id_voucher]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tbl_voucher_klaim', [
            'id_voucher' => $vOpen->id_voucher,
            'id_customer' => $this->customer->id,
        ]);
    }

    public function test_event_reminder_and_idempotent_notification_command(): void
    {
        Config::set('services.telegram.enabled', true);

        $event = EventPromo::create([
            'nama_event' => 'Promo 12.12 Live',
            'slug' => 'promo-12-12-live',
            'tipe_event' => 'tanggal_kembar',
            'tagline' => 'Promo 12.12 sudah dimulai!',
            'teaser_mulai_pada' => now()->subDays(2),
            'mulai_pada' => now()->subMinutes(5),
            'selesai_pada' => now()->addHours(6),
            'is_active' => true,
            'priority' => 30,
        ]);

        // Customer mengaktifkan pengingat
        $this->actingAs($this->customerUser)
            ->post(route('event.remind', $event->id_event), ['channel' => 'telegram'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tbl_event_reminder', [
            'id_event' => $event->id_event,
            'user_id' => $this->customerUser->id,
            'notified_at' => null,
        ]);

        // Mock TelegramClient: harus terpanggil TEPAT 1 kali meskipun command dijalankan 2 kali!
        $mockTg = Mockery::mock(TelegramClient::class);
        $mockTg->shouldReceive('sendMessage')->once()->andReturn(['ok' => true]);
        $this->app->instance(TelegramClient::class, $mockTg);

        $this->artisan('event:process-notifications')->assertExitCode(0);
        $this->artisan('event:process-notifications')->assertExitCode(0);

        $event->refresh();
        $reminder = EventReminder::firstOrFail();
        $this->assertNotNull($event->auto_broadcast_sent_at);
        $this->assertNotNull($reminder->notified_at);
    }
}
