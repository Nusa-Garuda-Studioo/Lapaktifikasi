<?php

namespace Tests\Feature;

use App\Enums\PembelianStatus;
use App\Enums\StokStatus;
use App\Models\CustomerModel;
use App\Models\Pembelian;
use App\Models\StokAkun;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherKlaim;
use App\Services\PaymentProcessingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VoucherAndFreeCheckoutTest extends TestCase
{
    protected User $user;
    protected CustomerModel $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cleanUpTables([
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
            $t->string('status_pembayaran')->nullable();
            $t->string('midtrans_transaction_id')->nullable();
            $t->decimal('jumlah_dibayar', 12, 2)->default(0);
            $t->timestamp('tanggal_bayar')->nullable();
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

        $seller = User::create([
            'name' => 'Seller Test',
            'email' => 'seller@example.com',
            'password' => bcrypt('password12345'),
            'role_id' => 3,
        ]);

        $this->user = User::create([
            'name' => 'Customer Test',
            'email' => 'cust@example.com',
            'password' => bcrypt('password12345'),
            'role_id' => 2,
        ]);

        $this->customer = CustomerModel::create([
            'user_id' => $this->user->id,
            'nomor_telepon' => '081234567890',
        ]);

        DB::table('tbl_toko')->insert([
            'id_toko' => 1,
            'user_id' => $seller->id,
            'nama_toko' => 'Toko Voucher',
            'slug' => 'toko-voucher',
            'status' => 'aktif',
            'is_banned' => false,
            'saldo' => 0,
        ]);

        DB::table('tbl_produk')->insert([
            ['id_produk' => 1, 'id_toko' => 1, 'nama_produk' => 'Netflix Premium', 'tipe_produk' => 'premium', 'status' => 'aktif'],
            ['id_produk' => 2, 'id_toko' => 1, 'nama_produk' => 'Ebook Laravel', 'tipe_produk' => 'digital', 'status' => 'aktif'],
        ]);

        DB::table('tbl_tipe_layanan')->insert([
            ['id_tipe' => 1, 'id_produk' => 1, 'nama_tipe' => 'Private', 'status' => 'aktif'],
            ['id_tipe' => 2, 'id_produk' => 2, 'nama_tipe' => 'PDF Full', 'status' => 'aktif'],
        ]);

        DB::table('tbl_varian_layanan')->insert([
            ['id_varian' => 1, 'id_tipe' => 1, 'nama_varian' => '1 Bulan', 'harga' => 50000, 'durasi_hari' => 30, 'file_path' => null, 'status' => 'aktif'],
            ['id_varian' => 2, 'id_tipe' => 2, 'nama_varian' => 'Edisi Lengkap', 'harga' => 25000, 'durasi_hari' => 0, 'file_path' => 'sample.pdf', 'status' => 'aktif'],
        ]);
    }

    public function test_web_checkout_applies_persen_voucher_as_percentage_not_nominal(): void
    {
        StokAkun::create([
            'id_varian' => 1,
            'email_username' => 'user1@netflix.com',
            'password_encrypted' => 'pass1',
            'status' => StokStatus::TERSEDIA,
        ]);

        Voucher::create([
            'kode' => 'HEMAT20',
            'nama_voucher' => 'Diskon 20%',
            'tipe_diskon' => 'persen',
            'nilai_diskon' => 20,
            'minimal_transaksi' => 10000,
            'scope' => 'global',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)
            ->post('/proses_checkout_premium', [
                'id_varian' => 1,
                'kode_voucher' => 'HEMAT20',
            ]);

        $response->assertRedirect();
        $pembelian = Pembelian::first();
        $this->assertNotNull($pembelian);
        $this->assertEquals(10000.0, (float) $pembelian->nominal_diskon);
        $this->assertEquals(40000.0, (float) $pembelian->harga_saat_beli);
    }

    public function test_web_checkout_blocks_voucher_reuse_by_same_customer(): void
    {
        StokAkun::create([
            'id_varian' => 1,
            'email_username' => 'user2@netflix.com',
            'password_encrypted' => 'pass2',
            'status' => StokStatus::TERSEDIA,
        ]);

        $voucher = Voucher::create([
            'kode' => 'ONCEONLY',
            'nama_voucher' => 'Sekali Pakai',
            'tipe_diskon' => 'nominal',
            'nilai_diskon' => 5000,
            'minimal_transaksi' => 10000,
            'scope' => 'global',
            'is_active' => true,
        ]);

        VoucherKlaim::create([
            'id_voucher' => $voucher->id_voucher,
            'id_customer' => $this->customer->id,
            'id_pembelian' => 999,
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->user)
            ->post('/proses_checkout_premium', [
                'id_varian' => 1,
                'kode_voucher' => 'ONCEONLY',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertEquals(0, Pembelian::count());
    }

    public function test_web_checkout_100_percent_voucher_auto_completes_without_gateway(): void
    {
        Queue::fake();

        $stok = StokAkun::create([
            'id_varian' => 1,
            'email_username' => 'free@netflix.com',
            'password_encrypted' => 'freepass',
            'status' => StokStatus::TERSEDIA,
        ]);

        Voucher::create([
            'kode' => 'GRATIS100',
            'nama_voucher' => 'Gratis 100%',
            'tipe_diskon' => 'persen',
            'nilai_diskon' => 100,
            'minimal_transaksi' => 0,
            'scope' => 'global',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)
            ->post('/proses_checkout_premium', [
                'id_varian' => 1,
                'kode_voucher' => 'GRATIS100',
            ]);

        $pembelian = Pembelian::first();
        $this->assertNotNull($pembelian);
        $this->assertEquals(PembelianStatus::SUCCESS, $pembelian->status);
        $this->assertEquals(0.0, (float) $pembelian->harga_saat_beli);
        $this->assertEquals('voucher', $pembelian->payment_gateway);
        $response->assertRedirect(route('premium.riwayat'));

        $stok->refresh();
        $this->assertEquals(StokStatus::TERJUAL, $stok->status);
    }

    public function test_web_checkout_rejects_sub_minimum_amount_cleanly(): void
    {
        $stok = StokAkun::create([
            'id_varian' => 1,
            'email_username' => 'submin@netflix.com',
            'password_encrypted' => 'pass',
            'status' => StokStatus::TERSEDIA,
        ]);

        Voucher::create([
            'kode' => 'POT49500',
            'nama_voucher' => 'Potong 49500',
            'tipe_diskon' => 'nominal',
            'nilai_diskon' => 49500,
            'minimal_transaksi' => 0,
            'scope' => 'global',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)
            ->post('/proses_checkout_premium', [
                'id_varian' => 1,
                'kode_voucher' => 'POT49500',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertEquals(0, Pembelian::count());
        $stok->refresh();
        $this->assertEquals(StokStatus::TERSEDIA, $stok->status);
    }

    public function test_digital_product_success_does_not_send_out_of_stock_mail_and_mark_as_failed_cannot_revert_success(): void
    {
        Queue::fake();
        Mail::fake();

        $pembelian = Pembelian::create([
            'order_id' => 'ORD-DIGITAL-01',
            'id_customer' => $this->customer->id,
            'id_varian' => 2,
            'id_stok' => null,
            'harga_saat_beli' => 25000,
            'status' => PembelianStatus::PENDING,
            'reserved_until' => now()->addMinutes(15),
        ]);

        $service = app(PaymentProcessingService::class);
        $service->markAsSuccess($pembelian, [
            'payment_type' => 'qris',
            'payment_gateway' => 'tripay',
            'gross_amount' => 25000,
            'transaction_id' => 'TX-DIG-01',
        ]);

        $this->assertEquals(PembelianStatus::SUCCESS, $pembelian->fresh()->status);
        // Normal receipt mailable sent to customer, NO raw admin out-of-stock email triggered
        Mail::assertSent(\App\Mail\MailPremiumBeli::class);
        Mail::assertSentCount(1);

        // Attempting to mark a SUCCESS order as failed must be ignored
        $service->markAsFailed($pembelian->fresh(), 'expire', 'system');
        $this->assertEquals(PembelianStatus::SUCCESS, $pembelian->fresh()->status);
    }
}
