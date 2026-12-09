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
use App\Models\Voucher;
use App\Services\PaymentProcessingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EventCheckoutAndQuotaTest extends TestCase
{
    protected User $customerUser;
    protected CustomerModel $customer;
    protected Toko $toko;
    protected EventPromo $event;
    protected EventItem $eventItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cleanUpTables([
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
            $t->integer('durasi_hari')->default(30);
            $t->string('file_path')->nullable();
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
            $t->id('id_pembelian_log');
            $t->unsignedBigInteger('id_pembelian');
            $t->string('status_lama')->nullable();
            $t->string('status_baru')->nullable();
            $t->string('sumber_perubahan')->nullable();
            $t->text('keterangan')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_mutasi_saldo', function (Blueprint $t) {
            $t->id('id_mutasi');
            $t->unsignedBigInteger('id_toko');
            $t->string('tipe');
            $t->decimal('nominal', 12, 2);
            $t->decimal('saldo_akhir', 12, 2)->default(0);
            $t->text('keterangan')->nullable();
            $t->unsignedBigInteger('id_beli_produk')->nullable();
            $t->unsignedBigInteger('dibuat_oleh')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        $migration = require database_path('migrations/2026_12_10_000001_create_event_promo_tables.php');
        $migration->up();

        DB::table('setting_websites')->insert(['id' => 1, 'site_name' => 'Lapaktifikasi']);
        DB::table('tbl_setting_komisi')->insert(['id' => 1, 'komisi_default' => 10, 'is_maintenance' => false]);

        $seller = User::create([
            'name' => 'Seller Flash',
            'email' => 'seller-flash@example.com',
            'password' => bcrypt('password12345'),
            'role_id' => 3,
        ]);

        $this->customerUser = User::create([
            'name' => 'Buyer Flash',
            'email' => 'buyer-flash@example.com',
            'password' => bcrypt('password12345'),
            'role_id' => 2,
        ]);

        $this->customer = CustomerModel::create([
            'user_id' => $this->customerUser->id,
            'nomor_telepon' => '081234567890',
        ]);

        $this->toko = Toko::create([
            'user_id' => $seller->id,
            'nama_toko' => 'Toko Flash',
            'slug' => 'toko-flash',
            'status' => 'aktif',
            'is_banned' => false,
            'saldo' => 0,
        ]);
        $this->toko->update(['status' => 'aktif']);

        DB::table('tbl_produk')->insert([
            'id_produk' => 1,
            'id_toko' => $this->toko->id_toko,
            'nama_produk' => 'Netflix Premium 4K',
            'tipe_produk' => 'premium',
            'status' => 'aktif',
        ]);

        DB::table('tbl_tipe_layanan')->insert([
            'id_tipe' => 1,
            'id_produk' => 1,
            'nama_tipe' => 'Private',
            'status' => 'aktif',
        ]);

        DB::table('tbl_varian_layanan')->insert([
            'id_varian' => 1,
            'id_tipe' => 1,
            'nama_varian' => '1 Bulan',
            'harga' => 50000,
            'durasi_hari' => 30,
            'status' => 'aktif',
        ]);

        StokAkun::create([
            'id_varian' => 1,
            'email_username' => 'flash1@netflix.test',
            'password_encrypted' => 'pass1',
            'status' => StokStatus::TERSEDIA,
        ]);
        StokAkun::create([
            'id_varian' => 1,
            'email_username' => 'flash2@netflix.test',
            'password_encrypted' => 'pass2',
            'status' => StokStatus::TERSEDIA,
        ]);

        $this->event = EventPromo::create([
            'nama_event' => 'Flash Sale 12.12',
            'slug' => 'flash-sale-12-12',
            'tipe_event' => 'tanggal_kembar',
            'mulai_pada' => now()->subHour(),
            'selesai_pada' => now()->addHours(5),
            'is_active' => true,
            'priority' => 30,
            'allow_voucher_stacking' => false,
            'default_max_per_customer' => 1,
        ]);

        $this->eventItem = EventItem::create([
            'id_event' => $this->event->id_event,
            'id_varian' => 1,
            'id_toko' => $this->toko->id_toko,
            'harga_normal_snapshot' => 50000,
            'harga_promo' => 30000,
            'kuota_promo' => 5,
            'kuota_direservasi' => 0,
            'kuota_terpakai' => 0,
            'max_per_customer' => 1,
            'status' => 'approved',
        ]);
    }

    public function test_flash_sale_checkout_reserves_quota_enforces_anti_borong_and_commits_on_success(): void
    {
        Queue::fake();
        Mail::fake();

        // 1. Checkout pertama -> otomatis harga promo Rp 30.000 & kuota_direservasi = 1
        $this->actingAs($this->customerUser)
            ->post('/proses_checkout_premium', ['id_varian' => 1])
            ->assertRedirect();

        $pembelian = Pembelian::firstOrFail();
        $this->assertEquals(30000.0, (float) $pembelian->harga_saat_beli);
        $this->assertEquals(50000.0, (float) $pembelian->harga_normal_sebelum_promo);
        $this->assertEquals(20000.0, (float) $pembelian->potongan_event);
        $this->assertEquals($this->eventItem->id_event_item, $pembelian->id_event_item);

        $this->eventItem->refresh();
        $this->assertEquals(1, $this->eventItem->kuota_direservasi);
        $this->assertEquals(0, $this->eventItem->kuota_terpakai);

        // 2. Checkout kedua oleh customer yang sama ditolak oleh batas max_per_customer = 1
        $this->actingAs($this->customerUser)
            ->post('/proses_checkout_premium', ['id_varian' => 1])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertEquals(1, Pembelian::count());

        // 3. Pembayaran lunas -> kuota_direservasi = 0, kuota_terpakai = 1, saldo seller = 90% dari Rp 30.000 = Rp 27.000
        app(PaymentProcessingService::class)->markAsSuccess($pembelian, [
            'payment_type' => 'qris',
            'payment_gateway' => 'tripay',
            'gross_amount' => 30000,
            'transaction_id' => 'TX-EV-01',
        ]);

        $this->eventItem->refresh();
        $this->toko->refresh();
        $this->assertEquals(0, $this->eventItem->kuota_direservasi);
        $this->assertEquals(1, $this->eventItem->kuota_terpakai);
        $this->assertEquals(27000.0, (float) $this->toko->saldo);
    }

    public function test_non_stackable_event_blocks_voucher_and_stackable_event_allows_voucher(): void
    {
        Voucher::create([
            'kode' => 'EXTRA5K',
            'tipe_diskon' => 'nominal',
            'nilai_diskon' => 5000,
            'minimal_transaksi' => 10000,
            'scope' => 'global',
            'is_active' => true,
        ]);

        // 1. Default allow_voucher_stacking = false -> ditolak bersih tanpa bocor kuota/stok
        $this->actingAs($this->customerUser)
            ->post('/proses_checkout_premium', [
                'id_varian' => 1,
                'kode_voucher' => 'EXTRA5K',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertEquals(0, Pembelian::count());
        $this->assertEquals(0, $this->eventItem->fresh()->kuota_direservasi);

        // 2. Aktifkan allow_voucher_stacking = true -> Rp 30.000 - Rp 5.000 = Rp 25.000
        $this->event->update(['allow_voucher_stacking' => true]);

        $this->actingAs($this->customerUser)
            ->post('/proses_checkout_premium', [
                'id_varian' => 1,
                'kode_voucher' => 'EXTRA5K',
            ])
            ->assertRedirect();

        $pembelian = Pembelian::firstOrFail();
        $this->assertEquals(25000.0, (float) $pembelian->harga_saat_beli);
        $this->assertEquals(20000.0, (float) $pembelian->potongan_event);
        $this->assertEquals(5000.0, (float) $pembelian->nominal_diskon);
    }

    public function test_failed_or_expired_order_releases_reserved_flash_sale_quota(): void
    {
        $this->actingAs($this->customerUser)
            ->post('/proses_checkout_premium', ['id_varian' => 1])
            ->assertRedirect();

        $pembelian = Pembelian::firstOrFail();
        $this->assertEquals(1, $this->eventItem->fresh()->kuota_direservasi);

        app(PaymentProcessingService::class)->markAsFailed($pembelian, 'expire', 'system');

        $this->eventItem->refresh();
        $this->assertEquals(0, $this->eventItem->kuota_direservasi);
        $this->assertEquals(0, $this->eventItem->kuota_terpakai);
        $this->assertEquals(5, $this->eventItem->remainingQuota());
    }
}
