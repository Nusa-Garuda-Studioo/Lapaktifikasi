<?php

namespace Tests\Feature;

use App\Enums\StokStatus;
use App\Models\CustomerModel;
use App\Models\EventItem;
use App\Models\EventPromo;
use App\Models\StokAkun;
use App\Models\Toko;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventSellerModerationAndApiTest extends TestCase
{
    protected User $admin;
    protected User $sellerUser;
    protected User $customerUser;
    protected Toko $toko;
    protected EventPromo $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cleanUpTables([
            'tbl_event_reminder',
            'tbl_event_item',
            'tbl_event_promo',
            'tbl_pembelian',
            'tbl_stok_akun',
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
            $t->string('gambar')->nullable();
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
            $t->unsignedBigInteger('id_pembelian')->nullable();
            $t->string('email_username');
            $t->text('password_encrypted');
            $t->string('status', 30)->default('tersedia');
            $t->timestamp('reserved_at')->nullable();
            $t->timestamp('reserved_expired_at')->nullable();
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
            $t->timestamp('reserved_until')->nullable();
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
            $t->timestamp('berlaku_dari')->nullable();
            $t->timestamp('berlaku_sampai')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        $migration = require database_path('migrations/2026_12_10_000001_create_event_promo_tables.php');
        $migration->up();

        DB::table('setting_websites')->insert(['id' => 1, 'site_name' => 'Lapaktifikasi']);
        DB::table('tbl_setting_komisi')->insert(['id' => 1, 'komisi_default' => 10, 'is_maintenance' => false]);

        $this->admin = User::create([
            'name' => 'Admin Mod',
            'email' => 'admin-mod@example.com',
            'password' => bcrypt('password12345'),
            'role_id' => 1,
        ]);

        $this->sellerUser = User::create([
            'name' => 'Seller Mod',
            'email' => 'seller-mod@example.com',
            'password' => bcrypt('password12345'),
            'role_id' => 3,
        ]);

        $this->customerUser = User::create([
            'name' => 'Customer API',
            'email' => 'cust-api@example.com',
            'password' => bcrypt('password12345'),
            'role_id' => 2,
        ]);

        CustomerModel::create([
            'user_id' => $this->customerUser->id,
            'nomor_telepon' => '081234567890',
        ]);

        $this->toko = Toko::create([
            'user_id' => $this->sellerUser->id,
            'nama_toko' => 'Toko Mod',
            'slug' => 'toko-mod',
            'status' => 'aktif',
            'is_banned' => false,
        ]);
        $this->toko->update(['status' => 'aktif']);

        DB::table('tbl_produk')->insert([
            'id_produk' => 1,
            'id_toko' => $this->toko->id_toko,
            'nama_produk' => 'Spotify Family',
            'tipe_produk' => 'premium',
            'status' => 'aktif',
        ]);
        DB::table('tbl_tipe_layanan')->insert([
            'id_tipe' => 1,
            'id_produk' => 1,
            'nama_tipe' => 'Famplan',
            'status' => 'aktif',
        ]);
        DB::table('tbl_varian_layanan')->insert([
            'id_varian' => 1,
            'id_tipe' => 1,
            'nama_varian' => '1 Bulan',
            'harga' => 25000,
            'durasi_hari' => 30,
            'status' => 'aktif',
        ]);
        StokAkun::create([
            'id_varian' => 1,
            'email_username' => 'spot1@test.com',
            'password_encrypted' => 'secret',
            'status' => StokStatus::TERSEDIA,
        ]);

        $this->event = EventPromo::create([
            'nama_event' => 'Promo Payday Desember',
            'slug' => 'promo-payday-desember',
            'tipe_event' => 'payday',
            'mulai_pada' => now()->subHour(),
            'selesai_pada' => now()->addHours(12),
            'is_active' => true,
            'priority' => 20,
            'allow_voucher_stacking' => false,
            'default_max_per_customer' => 1,
        ]);
    }

    public function test_hybrid_seller_submission_moderation_and_resubmission_workflow(): void
    {
        // 1. Harga promo >= harga normal ditolak
        $this->actingAs($this->sellerUser)
            ->post(route('seller.event.submit', $this->event->id_event), [
                'id_varian' => 1,
                'harga_promo' => 25000,
                'kuota_promo' => 10,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // 2. Pengajuan valid -> status pending (belum tampil di halaman publik)
        $this->actingAs($this->sellerUser)
            ->post(route('seller.event.submit', $this->event->id_event), [
                'id_varian' => 1,
                'harga_promo' => 15000,
                'kuota_promo' => 10,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $item = EventItem::firstOrFail();
        $this->assertEquals('pending', $item->status);

        $this->get(route('event.show', $this->event->slug))
            ->assertOk()
            ->assertDontSee('Spotify Family');

        // 3. Admin menolak dengan alasan -> Seller bisa mengajukan ulang -> Admin menyetujui
        $this->actingAs($this->admin)
            ->post(route('admin.event.items.reject', [$this->event->id_event, $item->id_event_item]), [
                'rejection_reason' => 'Diskon minimal 50% untuk Payday.',
            ])
            ->assertRedirect();

        $item->refresh();
        $this->assertEquals('rejected', $item->status);
        $this->assertStringContainsString('50%', $item->rejection_reason);

        // Seller ajukan ulang harga Rp 12.000
        $this->actingAs($this->sellerUser)
            ->post(route('seller.event.submit', $this->event->id_event), [
                'id_varian' => 1,
                'harga_promo' => 12000,
                'kuota_promo' => 8,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $item->refresh();
        $this->assertEquals('pending', $item->status);
        $this->assertEquals(12000.0, (float) $item->harga_promo);

        // Admin menyetujui -> langsung tayang di halaman /event/{slug}!
        $this->actingAs($this->admin)
            ->post(route('admin.event.items.approve', [$this->event->id_event, $item->id_event_item]))
            ->assertRedirect();

        $this->get(route('event.show', $this->event->slug))
            ->assertOk()
            ->assertSee('Spotify Family')
            ->assertSee('Rp 12.000');
    }

    public function test_api_v1_events_reminders_and_flash_sale_checkout(): void
    {
        EventItem::create([
            'id_event' => $this->event->id_event,
            'id_varian' => 1,
            'id_toko' => $this->toko->id_toko,
            'harga_normal_snapshot' => 25000,
            'harga_promo' => 12000,
            'kuota_promo' => 10,
            'max_per_customer' => 1,
            'status' => 'approved',
        ]);

        // Public endpoints
        $this->getJson('/api/v1/events')
            ->assertOk()
            ->assertJsonPath('data.featured_event.slug', 'promo-payday-desember');

        $this->getJson('/api/v1/events/promo-payday-desember')
            ->assertOk()
            ->assertJsonPath('data.items.0.harga_promo', 12000)
            ->assertJsonPath('data.items.0.remaining_quota', 10);

        // Authenticated reminder & Flash Sale API checkout
        Sanctum::actingAs($this->customerUser);

        $this->postJson("/api/v1/events/{$this->event->id_event}/remind", ['channel' => 'both'])
            ->assertStatus(201);

        $this->deleteJson("/api/v1/events/{$this->event->id_event}/remind")
            ->assertOk();

        $checkoutRes = $this->postJson('/api/v1/checkout', ['id_varian' => 1]);
        $checkoutRes->assertStatus(201);
        $this->assertEquals(12000.0, (float) $checkoutRes->json('data.harga_saat_beli'));
    }
}
