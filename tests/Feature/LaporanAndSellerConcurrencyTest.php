<?php

namespace Tests\Feature;

use App\Enums\PembelianStatus;
use App\Enums\StokStatus;
use App\Models\CustomerModel;
use App\Models\Laporan;
use App\Models\LaporanPesan;
use App\Models\MutasiSaldo;
use App\Models\Pembelian;
use App\Models\Review;
use App\Models\StokAkun;
use App\Models\Toko;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherKlaim;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LaporanAndSellerConcurrencyTest extends TestCase
{
    protected User $adminUser;
    protected User $sellerUser;
    protected User $customerUser;
    protected CustomerModel $customer;
    protected Toko $toko;
    protected Pembelian $order;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['services.telegram.enabled' => false]);

        foreach ([
            'tbl_review', 'tbl_laporan_log', 'tbl_laporan_pesan', 'tbl_laporan',
            'tbl_mutasi_saldo', 'tbl_voucher_klaim', 'tbl_voucher',
            'tbl_stok_akun', 'tbl_pembelian', 'tbl_varian_layanan',
            'tbl_tipe_layanan', 'tbl_produk', 'tbl_toko', 'tbl_customer',
            'setting_websites', 'tbl_setting_komisi', 'users',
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
            $t->string('notif_channel_laporan')->default('auto');
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('setting_websites', function (Blueprint $t) {
            $t->id();
            $t->string('site_name')->default('Lapaktifikasi');
            $t->integer('sla_respon_jam')->default(3);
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
            $t->decimal('saldo', 12, 2)->default(200000);
            $t->decimal('rating_rata_rata', 4, 2)->default(0);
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
            $t->timestamps();
        });

        Schema::create('tbl_pembelian', function (Blueprint $t) {
            $t->id('id_pembelian');
            $t->string('order_id')->unique();
            $t->unsignedBigInteger('id_customer');
            $t->unsignedBigInteger('id_varian');
            $t->unsignedBigInteger('id_stok')->nullable();
            $t->decimal('harga_saat_beli', 12, 2);
            $t->string('status')->default('success');
            $t->timestamps();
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

        Schema::create('tbl_mutasi_saldo', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_toko');
            $t->string('tipe');
            $t->decimal('nominal', 12, 2);
            $t->decimal('saldo_akhir', 12, 2);
            $t->string('keterangan')->nullable();
            $t->unsignedBigInteger('dibuat_oleh')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_review', function (Blueprint $t) {
            $t->id('id_review');
            $t->unsignedBigInteger('id_pembelian')->unique();
            $t->unsignedBigInteger('id_toko');
            $t->unsignedBigInteger('id_customer');
            $t->unsignedTinyInteger('rating');
            $t->text('komentar')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_voucher', function (Blueprint $t) {
            $t->id('id_voucher');
            $t->string('kode')->unique();
            $t->string('tipe_diskon');
            $t->decimal('nilai_diskon', 12, 2);
            $t->decimal('minimal_transaksi', 12, 2)->default(0);
            $t->integer('kuota_total')->nullable();
            $t->integer('kuota_terpakai')->default(0);
            $t->timestamp('berlaku_dari')->nullable();
            $t->timestamp('berlaku_sampai')->nullable();
            $t->string('scope')->default('global');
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

        DB::table('setting_websites')->insert(['id' => 1, 'site_name' => 'Lapaktifikasi']);
        DB::table('tbl_setting_komisi')->insert(['id' => 1, 'komisi_default' => 10, 'is_maintenance' => false]);

        $this->adminUser = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@test.local',
            'password' => bcrypt('password12345'),
            'role_id' => 1,
        ]);

        $this->sellerUser = User::create([
            'name' => 'Seller Test',
            'email' => 'seller@test.local',
            'password' => bcrypt('password12345'),
            'role_id' => 3,
        ]);

        $this->customerUser = User::create([
            'name' => 'Customer Test',
            'email' => 'customer@test.local',
            'password' => bcrypt('password12345'),
            'role_id' => 2,
        ]);

        $this->customer = CustomerModel::create([
            'user_id' => $this->customerUser->id,
            'nomor_telepon' => '081234567890',
        ]);

        $this->toko = Toko::create([
            'user_id' => $this->sellerUser->id,
            'nama_toko' => 'Toko Test',
            'slug' => 'toko-test',
            'status' => 'aktif',
            'is_banned' => false,
            'saldo' => 200000,
        ]);
        $this->toko->update(['status' => 'aktif']);

        DB::table('tbl_produk')->insert(['id_produk' => 1, 'id_toko' => $this->toko->id_toko, 'nama_produk' => 'Netflix', 'tipe_produk' => 'premium', 'status' => 'aktif']);
        DB::table('tbl_tipe_layanan')->insert(['id_tipe' => 1, 'id_produk' => 1, 'nama_tipe' => 'Sharing', 'status' => 'aktif']);
        DB::table('tbl_varian_layanan')->insert(['id_varian' => 1, 'id_tipe' => 1, 'nama_varian' => '1P1U', 'harga' => 25000, 'durasi_hari' => 30, 'status' => 'aktif']);

        $this->order = Pembelian::create([
            'order_id' => 'ORD-TICKET-001',
            'id_customer' => $this->customer->id,
            'id_varian' => 1,
            'harga_saat_beli' => 25000,
            'status' => PembelianStatus::SUCCESS,
        ]);
    }

    public function test_max_one_active_ticket_per_order_and_allows_new_ticket_after_selesai(): void
    {
        $r1 = $this->actingAs($this->customerUser)->post(route('customer.laporan.store'), [
            'order_id' => $this->order->order_id,
            'judul' => 'Akun kena household',
            'deskripsi' => 'Muncul peringatan household',
        ]);
        $r1->assertRedirect(route('customer.laporan'));
        $this->assertEquals(1, Laporan::count());
        $ticket1 = Laporan::firstOrFail();

        // Buat lagi untuk order yang sama sementara masih pending -> diarahkan ke tiket yang sama, tidak buat tiket baru
        $r2 = $this->actingAs($this->customerUser)->post(route('customer.laporan.store'), [
            'order_id' => $this->order->order_id,
            'judul' => 'Akun kena household lagi',
            'deskripsi' => 'Coba buat tiket kedua',
        ]);
        $r2->assertRedirect(route('laporan.show', $ticket1->id));
        $this->assertEquals(1, Laporan::count());

        // Admin tandai selesai -> customer boleh buka tiket garansi baru jika kendala muncul lagi
        $this->actingAs($this->adminUser)->postJson(route('admin.laporan.status', $ticket1->id), [
            'status' => 'selesai',
        ])->assertOk()->assertJson(['success' => true, 'is_closed' => true]);

        $r3 = $this->actingAs($this->customerUser)->post(route('customer.laporan.store'), [
            'order_id' => $this->order->order_id,
            'judul' => 'Kendala baru setelah 1 minggu',
            'deskripsi' => 'Password berubah',
        ]);
        $r3->assertRedirect(route('customer.laporan'));
        $this->assertEquals(2, Laporan::count());
    }

    public function test_ajax_thread_reply_idempotency_live_polling_and_closed_ticket_graceful_409(): void
    {
        $this->actingAs($this->customerUser)->post(route('customer.laporan.store'), [
            'order_id' => $this->order->order_id,
            'judul' => 'Butuh bantuan',
            'deskripsi' => 'Pesan awal',
        ]);
        $ticket = Laporan::firstOrFail();

        // AJAX kirim balasan dengan idempotency key yang sama 2x -> hanya 1 pesan masuk
        $key = 'reply-idem-99999999';
        $m1 = $this->actingAs($this->customerUser)->postJson(route('laporan.pesan.store', $ticket->id), [
            'pesan' => 'Halo kak tolong cek',
            '_idempotency_key' => $key,
        ]);
        $m2 = $this->actingAs($this->customerUser)->postJson(route('laporan.pesan.store', $ticket->id), [
            'pesan' => 'Halo kak tolong cek',
            '_idempotency_key' => $key,
        ]);

        $m1->assertOk()->assertJson(['success' => true, 'replayed' => false]);
        $m2->assertOk()->assertJson(['success' => true, 'replayed' => true]);
        $this->assertEquals(2, LaporanPesan::where('laporan_id', $ticket->id)->count()); // 1 awal + 1 balasan

        // Polling thread dengan after_id=1 langsung mengembalikan balasan baru
        $poll = $this->actingAs($this->adminUser)->getJson(route('live.laporan.thread', $ticket->id) . '?after_id=1');
        $poll->assertOk()->assertJsonCount(1, 'messages')->assertJson(['is_closed' => false]);

        // Tutup tiket -> customer balas via AJAX menerima 409 ramah (bukan 403 mentah)
        $ticket->update(['status' => 'selesai']);
        $closedReply = $this->actingAs($this->customerUser)->postJson(route('laporan.pesan.store', $ticket->id), [
            'pesan' => 'Masih bisa balas?',
        ]);
        $closedReply->assertStatus(409)->assertJson(['is_closed' => true]);
    }

    public function test_seller_bulk_stock_deduplicates_identical_rows_but_allows_sharing_accounts_with_different_notes_and_is_idempotent(): void
    {
        $bulkPayload = implode("\n", [
            'share@netflix.test|pass123|Profil 1 PIN 1111',
            'share@netflix.test|pass123|Profil 2 PIN 2222', // Email sama, profil beda -> DIIZINKAN (Akun Sharing!)
            'share@netflix.test|pass123|Profil 1 PIN 1111', // Duplikat identik -> DILEWATI!
            'baris_rusak_tanpa_pipe',                      // Format salah -> DILEWATI!
            ' | ',                                         // Kosong -> DILEWATI!
        ]);

        $idemKey = 'bulk-import-key-123456';

        $this->actingAs($this->sellerUser)->post(route('premium.stok.bulk_store'), [
            'id_varian' => 1,
            'bulk_data' => $bulkPayload,
            '_idempotency_key' => $idemKey,
        ])->assertRedirect();

        // Double-click dengan key yang sama -> diabaikan total
        $this->actingAs($this->sellerUser)->post(route('premium.stok.bulk_store'), [
            'id_varian' => 1,
            'bulk_data' => $bulkPayload,
            '_idempotency_key' => $idemKey,
        ])->assertRedirect();

        $this->assertEquals(2, StokAkun::where('id_varian', 1)->count());
    }

    public function test_admin_saldo_withdraw_idempotency_prevents_double_deduction(): void
    {
        $key = 'withdraw-idem-88888888';

        // Double-click withdraw Rp 50.000 dari saldo Rp 200.000 -> hanya terpotong 1x (Rp 150.000)
        $this->actingAs($this->adminUser)->post(route('admin.saldo_toko.withdraw', $this->toko->id_toko), [
            'nominal' => 50000,
            'keterangan' => 'Transfer BCA',
            '_idempotency_key' => $key,
        ])->assertRedirect();

        $this->actingAs($this->adminUser)->post(route('admin.saldo_toko.withdraw', $this->toko->id_toko), [
            'nominal' => 50000,
            'keterangan' => 'Transfer BCA',
            '_idempotency_key' => $key,
        ])->assertRedirect();

        $this->assertEquals(150000.0, (float) $this->toko->fresh()->saldo);
        $this->assertEquals(1, MutasiSaldo::where('id_toko', $this->toko->id_toko)->count());
    }

    public function test_duplicate_review_and_voucher_claim_handled_gracefully_without_500(): void
    {
        $this->actingAs($this->customerUser)->post(route('premium.review.store', $this->order->order_id), [
            'rating' => 5,
            'komentar' => 'Mantap',
        ])->assertRedirect();

        // Submit ke-2 tidak crash 500
        $this->actingAs($this->customerUser)->post(route('premium.review.store', $this->order->order_id), [
            'rating' => 5,
            'komentar' => 'Mantap',
        ])->assertRedirect();
        $this->assertEquals(1, Review::count());

        $voucher = Voucher::create([
            'kode' => 'KLAIM1X',
            'tipe_diskon' => 'nominal',
            'nilai_diskon' => 5000,
            'kuota_total' => 10,
            'kuota_terpakai' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($this->customerUser)->postJson(route('premium.voucher.klaim', $voucher->id_voucher))
            ->assertOk()->assertJson(['status' => true]);

        $this->actingAs($this->customerUser)->postJson(route('premium.voucher.klaim', $voucher->id_voucher))
            ->assertStatus(400)->assertJson(['already_claimed' => true]);

        $this->assertEquals(1, VoucherKlaim::where('id_voucher', $voucher->id_voucher)->count());
    }
}
