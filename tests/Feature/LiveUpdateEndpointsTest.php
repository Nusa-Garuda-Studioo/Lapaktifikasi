<?php

namespace Tests\Feature;

use App\Enums\PembelianStatus;
use App\Enums\StokStatus;
use App\Models\CustomerModel;
use App\Models\Pembelian;
use App\Models\StokAkun;
use App\Models\Toko;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LiveUpdateEndpointsTest extends TestCase
{
    protected User $admin;
    protected User $seller;
    protected User $customerUser;
    protected CustomerModel $customer;
    protected Toko $toko;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        foreach ([
            'tbl_event_reminder', 'tbl_event_item', 'tbl_event_promo',
            'tbl_laporan_pesan', 'tbl_laporan', 'tbl_mutasi_saldo',
            'tbl_pembayaran', 'tbl_stok_akun', 'tbl_pembelian',
            'tbl_varian_layanan', 'tbl_tipe_layanan', 'tbl_produk',
            'tbl_toko', 'tbl_customer', 'setting_websites', 'tbl_setting_komisi', 'users',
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
            $t->bigInteger('telegram_chat_id')->nullable();
            $t->string('telegram_username')->nullable();
            $t->timestamp('telegram_linked_at')->nullable();
            $t->timestamp('telegram_blocked_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('setting_websites', function (Blueprint $t) {
            $t->id();
            $t->string('site_name')->default('Lapaktifikasi');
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
            $t->decimal('saldo', 12, 2)->default(125000);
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
            $t->string('status')->default('tersedia');
            $t->unsignedBigInteger('id_pembelian')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_pembelian', function (Blueprint $t) {
            $t->id('id_pembelian');
            $t->string('order_id')->unique();
            $t->unsignedBigInteger('id_customer');
            $t->unsignedBigInteger('id_varian');
            $t->unsignedBigInteger('id_stok')->nullable();
            $t->decimal('harga_saat_beli', 12, 2);
            $t->string('status')->default('pending');
            $t->timestamp('reserved_until')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_pembayaran', function (Blueprint $t) {
            $t->id('id_pembayaran');
            $t->unsignedBigInteger('id_pembelian');
            $t->decimal('jumlah_dibayar', 12, 2)->default(0);
            $t->timestamp('wa_sent_at')->nullable();
            $t->integer('wa_retry_count')->default(0);
            $t->timestamps();
        });

        Schema::create('tbl_mutasi_saldo', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_toko');
            $t->string('tipe');
            $t->decimal('nominal', 12, 2);
            $t->decimal('saldo_akhir', 12, 2);
            $t->string('keterangan')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_laporan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('id_pembelian')->nullable();
            $t->string('judul');
            $t->text('deskripsi');
            $t->string('status')->default('pending');
            $t->timestamps();
        });

        Schema::create('tbl_laporan_pesan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('laporan_id');
            $t->unsignedBigInteger('sender_user_id');
            $t->string('sender_role', 20);
            $t->text('body');
            $t->string('sumber', 20)->default('web');
            $t->timestamps();
        });

        DB::table('setting_websites')->insert(['id' => 1, 'site_name' => 'Lapaktifikasi']);
        DB::table('tbl_setting_komisi')->insert(['id' => 1, 'komisi_default' => 10, 'is_maintenance' => false]);

        $this->admin = User::create(['name' => 'Admin', 'email' => 'adm@live.test', 'password' => bcrypt('password12345'), 'role_id' => 1]);
        $this->seller = User::create(['name' => 'Seller', 'email' => 'sel@live.test', 'password' => bcrypt('password12345'), 'role_id' => 3]);
        $this->customerUser = User::create(['name' => 'Buyer', 'email' => 'buy@live.test', 'password' => bcrypt('password12345'), 'role_id' => 2]);
        $this->customer = CustomerModel::create(['user_id' => $this->customerUser->id, 'nomor_telepon' => '081234567890']);

        $this->toko = Toko::create([
            'user_id' => $this->seller->id,
            'nama_toko' => 'Toko Live',
            'status' => 'aktif',
            'is_banned' => false,
            'saldo' => 125000,
        ]);
        $this->toko->update(['status' => 'aktif']);

        DB::table('tbl_produk')->insert(['id_produk' => 1, 'id_toko' => $this->toko->id_toko, 'nama_produk' => 'Spotify', 'tipe_produk' => 'premium', 'status' => 'aktif']);
        DB::table('tbl_tipe_layanan')->insert(['id_tipe' => 1, 'id_produk' => 1, 'nama_tipe' => 'Individual', 'status' => 'aktif']);
        DB::table('tbl_varian_layanan')->insert(['id_varian' => 1, 'id_tipe' => 1, 'nama_varian' => '1 Bulan', 'harga' => 30000, 'durasi_hari' => 30, 'status' => 'aktif']);

        StokAkun::create([
            'id_varian' => 1,
            'email_username' => 'live1@spotify.test',
            'password_encrypted' => 'secret1',
            'status' => StokStatus::TERSEDIA,
        ]);
    }

    public function test_live_badges_and_role_authorization_boundaries(): void
    {
        Pembelian::create([
            'order_id' => 'ORD-LIVE-PENDING',
            'id_customer' => $this->customer->id,
            'id_varian' => 1,
            'harga_saat_beli' => 30000,
            'status' => PembelianStatus::PENDING,
            'reserved_until' => now()->addMinutes(10),
        ]);

        $this->actingAs($this->customerUser)->getJson(route('live.badges'))
            ->assertOk()
            ->assertJsonPath('badges.customer_pending_orders', 1);

        // Customer tidak boleh akses endpoint seller/admin dashboard
        $this->actingAs($this->customerUser)->getJson(route('live.seller.dashboard'))->assertForbidden();
        $this->actingAs($this->customerUser)->getJson(route('live.admin.dashboard'))->assertForbidden();

        // Seller tidak boleh akses admin dashboard
        $this->actingAs($this->seller)->getJson(route('live.admin.dashboard'))->assertForbidden();
        $this->actingAs($this->seller)->getJson(route('live.seller.dashboard'))
            ->assertOk()
            ->assertJsonPath('saldo_toko', 125000);

        // Admin bisa akses admin dashboard
        $this->actingAs($this->admin)->getJson(route('live.admin.dashboard'))
            ->assertOk()
            ->assertJsonPath('order_hari_ini', 1);
    }

    public function test_live_produk_riwayat_and_telegram_link_status_endpoints(): void
    {
        // Publik live produk mengembalikan stok varian
        $this->getJson(route('live.produk', 1))
            ->assertOk()
            ->assertJsonPath('variants.1.stok', 1)
            ->assertJsonPath('variants.1.harga_efektif', 30000);

        // Customer live riwayat
        $order = Pembelian::create([
            'order_id' => 'ORD-LIVE-RIWAYAT',
            'id_customer' => $this->customer->id,
            'id_varian' => 1,
            'harga_saat_beli' => 30000,
            'status' => PembelianStatus::PENDING,
            'reserved_until' => now()->addMinutes(10),
        ]);

        $this->actingAs($this->customerUser)
            ->getJson(route('live.riwayat') . '?order_ids=' . $order->order_id)
            ->assertOk()
            ->assertJsonPath("orders.{$order->order_id}.status", 'pending');

        // Telegram link-status auto-detect
        $this->actingAs($this->customerUser)->getJson(route('telegram.link_status'))
            ->assertOk()
            ->assertJson(['linked' => false]);

        $this->customerUser->update([
            'telegram_chat_id' => 99887766,
            'telegram_username' => 'buyer_tg',
            'telegram_linked_at' => now(),
        ]);

        $this->actingAs($this->customerUser)->getJson(route('telegram.link_status'))
            ->assertOk()
            ->assertJson(['linked' => true, 'username' => 'buyer_tg']);
    }

    public function test_live_inventaris_histori_and_mutasi_endpoints(): void
    {
        $this->actingAs($this->seller)->getJson(route('live.inventaris'))
            ->assertOk()
            ->assertJsonPath('varian_summary.1.tersedia', 1);

        $this->actingAs($this->seller)->getJson(route('live.histori'))
            ->assertOk()
            ->assertJsonStructure(['orders', 'total_count', 'hash']);

        $this->actingAs($this->seller)->getJson(route('live.mutasi'))
            ->assertOk()
            ->assertJsonPath('saldo', 125000);
    }
}
