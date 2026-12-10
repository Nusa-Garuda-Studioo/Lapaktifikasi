<?php

namespace Tests\Feature;

use App\Enums\PembelianStatus;
use App\Enums\StokStatus;
use App\Models\CustomerModel;
use App\Models\EventItem;
use App\Models\EventPromo;
use App\Models\News;
use App\Models\Pembelian;
use App\Models\Produk;
use App\Models\StokAkun;
use App\Models\Toko;
use App\Models\User;
use App\Services\AppCacheService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RedisCachingAndInvalidationTest extends TestCase
{
    protected Toko $toko;
    protected Produk $produk;
    protected int $varianId;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        AppCacheService::clearRuntimeState();

        $this->cleanUpTables([
            'tbl_event_reminder',
            'tbl_event_item',
            'tbl_event_promo',
            'tbl_berita',
            'tbl_review',
            'tbl_stok_akun',
            'tbl_pembelian',
            'tbl_pembelian_log',
            'tbl_varian_layanan',
            'tbl_tipe_layanan',
            'tbl_produk',
            'tbl_toko',
            'tbl_toko_badges',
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
            $t->text('site_description')->nullable();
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
            $t->decimal('saldo', 12, 2)->default(0);
            $t->decimal('rating_rata_rata', 3, 2)->default(0);
            $t->integer('jumlah_review')->default(0);
            $t->timestamp('telegram_grace_due_at')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_toko_badges', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_toko');
            $t->string('badge_key');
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
            $t->string('email_username')->nullable();
            $t->text('password_encrypted')->nullable();
            $t->string('status')->default('tersedia');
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

        Schema::create('tbl_review', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_toko');
            $t->unsignedBigInteger('id_customer');
            $t->unsignedBigInteger('id_pembelian')->nullable();
            $t->tinyInteger('rating');
            $t->text('komentar')->nullable();
            $t->timestamps();
        });

        Schema::create('tbl_berita', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('admin_id')->nullable();
            $t->string('judul');
            $t->string('slug')->unique();
            $t->string('subjudul')->nullable();
            $t->text('konten')->nullable();
            $t->string('gambar')->nullable();
            $t->string('status')->default('published');
            $t->timestamp('published_at')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });

        Schema::create('tbl_event_promo', function (Blueprint $t) {
            $t->id('id_event');
            $t->string('nama_event');
            $t->string('slug')->unique();
            $t->string('tipe_event')->default('tanggal_kembar');
            $t->string('accent_color')->default('#5417D7');
            $t->timestamp('teaser_mulai_pada')->nullable();
            $t->timestamp('mulai_pada');
            $t->timestamp('selesai_pada');
            $t->boolean('is_active')->default(true);
            $t->integer('priority')->default(20);
            $t->boolean('allow_voucher_stacking')->default(false);
            $t->integer('default_max_per_customer')->default(1);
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
            $t->integer('urutan')->default(0);
            $t->timestamps();
        });

        Schema::create('tbl_event_reminder', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_event');
            $t->unsignedBigInteger('user_id');
            $t->string('channel')->default('both');
            $t->timestamps();
        });

        DB::table('setting_websites')->insert(['site_name' => 'Lapaktifikasi']);
        DB::table('tbl_setting_komisi')->insert(['komisi_default' => 10, 'is_maintenance' => false]);

        $seller = User::create([
            'name' => 'Seller Redis',
            'email' => 'seller@redis.test',
            'password' => bcrypt('password123'),
            'role_id' => 3,
        ]);

        $this->toko = Toko::create([
            'user_id' => $seller->id,
            'nama_toko' => 'Redis Official Store',
            'slug' => 'redis-official-store',
            'status' => 'aktif',
            'is_banned' => false,
            'saldo' => 0,
        ]);
        $this->toko->update(['status' => 'aktif']);

        $this->produk = Produk::create([
            'id_toko' => $this->toko->id_toko,
            'nama_produk' => 'Netflix Ultra HD',
            'tipe_produk' => 'premium',
            'status' => 'aktif',
        ]);

        $tipeId = DB::table('tbl_tipe_layanan')->insertGetId([
            'id_produk' => $this->produk->id_produk,
            'nama_tipe' => 'Private',
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->varianId = DB::table('tbl_varian_layanan')->insertGetId([
            'id_tipe' => $tipeId,
            'nama_varian' => '1 Bulan',
            'harga' => 45000,
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_versioned_cache_remember_and_o1_domain_invalidation(): void
    {
        $cache = app(AppCacheService::class);
        $calls = 0;

        $v1 = $cache->remember(AppCacheService::DOMAIN_CATALOG, 'sample', 180, function () use (&$calls) {
            $calls++;
            return 'payload-' . $calls;
        });
        $v1Again = $cache->remember(AppCacheService::DOMAIN_CATALOG, 'sample', 180, function () use (&$calls) {
            $calls++;
            return 'payload-' . $calls;
        });

        $this->assertSame('payload-1', $v1);
        $this->assertSame('payload-1', $v1Again);
        $this->assertSame(1, $calls, 'Panggilan kedua harus membaca dari cache (hit).');

        $newsVersionBefore = $cache->version(AppCacheService::DOMAIN_NEWS);

        // Bump domain catalog -> O(1) invalidation
        $cache->bump(AppCacheService::DOMAIN_CATALOG);

        $v2 = $cache->remember(AppCacheService::DOMAIN_CATALOG, 'sample', 180, function () use (&$calls) {
            $calls++;
            return 'payload-' . $calls;
        });

        $this->assertSame('payload-2', $v2);
        $this->assertSame(2, $calls);
        $this->assertSame($newsVersionBefore, $cache->version(AppCacheService::DOMAIN_NEWS), 'Domain lain tidak boleh ikut ter-invalidasi.');
    }

    public function test_model_observers_automatically_invalidate_related_cache_domains(): void
    {
        $cache = app(AppCacheService::class);

        $catBefore = $cache->version(AppCacheService::DOMAIN_CATALOG);
        $newsBefore = $cache->version(AppCacheService::DOMAIN_NEWS);
        $sitemapBefore = $cache->version(AppCacheService::DOMAIN_SITEMAP);
        $dashBefore = $cache->version(AppCacheService::DOMAIN_DASHBOARD);

        // 1. Update Produk -> catalog & sitemap naik, news & dashboard tidak tersentuh
        $this->produk->update(['nama_produk' => 'Netflix Ultra HD Updated']);
        $this->assertGreaterThan($catBefore, $cache->version(AppCacheService::DOMAIN_CATALOG));
        $this->assertGreaterThan($sitemapBefore, $cache->version(AppCacheService::DOMAIN_SITEMAP));
        $this->assertSame($newsBefore, $cache->version(AppCacheService::DOMAIN_NEWS));
        $this->assertSame($dashBefore, $cache->version(AppCacheService::DOMAIN_DASHBOARD));

        // 2. Tambah StokAkun -> catalog & events naik
        $catAfterProd = $cache->version(AppCacheService::DOMAIN_CATALOG);
        $eventsBefore = $cache->version(AppCacheService::DOMAIN_EVENTS);

        StokAkun::create([
            'id_varian' => $this->varianId,
            'email_username' => 'akun1@test.com',
            'password_encrypted' => 'rahasia',
            'status' => StokStatus::TERSEDIA,
        ]);

        $this->assertGreaterThan($catAfterProd, $cache->version(AppCacheService::DOMAIN_CATALOG));
        $this->assertGreaterThan($eventsBefore, $cache->version(AppCacheService::DOMAIN_EVENTS));

        // 3. Buat News -> news & sitemap naik
        $sitemapMid = $cache->version(AppCacheService::DOMAIN_SITEMAP);
        News::create([
            'judul' => 'Promo 12.12 Resmi Dibuka',
            'slug' => 'promo-12-12-resmi-dibuka',
            'konten' => 'Isi berita promo',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $this->assertGreaterThan($newsBefore, $cache->version(AppCacheService::DOMAIN_NEWS));
        $this->assertGreaterThan($sitemapMid, $cache->version(AppCacheService::DOMAIN_SITEMAP));

        // 4. Buat Pembelian -> dashboard, catalog & events naik
        $custUser = User::create([
            'name' => 'Buyer',
            'email' => 'buyer@redis.test',
            'password' => bcrypt('password123'),
            'role_id' => 2,
        ]);
        $cust = CustomerModel::create(['user_id' => $custUser->id]);

        Pembelian::create([
            'id_customer' => $cust->id,
            'id_varian' => $this->varianId,
            'harga_saat_beli' => 45000,
            'status' => PembelianStatus::PENDING,
        ]);

        $this->assertGreaterThan($dashBefore, $cache->version(AppCacheService::DOMAIN_DASHBOARD));
    }

    public function test_sitemap_and_news_cache_auto_refresh_on_model_change(): void
    {
        // Sitemap pertama: hanya berisi Netflix Ultra HD
        $firstSitemap = $this->get('/sitemap.xml')->assertStatus(200)->getContent();
        $this->assertStringContainsString('netflix-ultra-hd', $firstSitemap);
        $this->assertStringNotContainsString('spotify-family', $firstSitemap);

        // Tambah produk baru -> CacheInvalidationObserver otomatis invalidasi sitemap
        Produk::create([
            'id_toko' => $this->toko->id_toko,
            'nama_produk' => 'Spotify Family',
            'tipe_produk' => 'premium',
            'status' => 'aktif',
        ]);

        $secondSitemap = $this->get('/sitemap.xml')->assertStatus(200)->getContent();
        $this->assertStringContainsString('spotify-family', $secondSitemap);

        // Berita di-cache oleh NewsService, lalu update judul -> langsung segar tanpa flush manual
        $news = News::create([
            'judul' => 'Berita Awal Redis',
            'slug' => 'berita-awal-redis',
            'konten' => 'Konten awal',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $this->get('/news/berita-awal-redis')->assertStatus(200)->assertSee('Berita Awal Redis');

        $news->update(['judul' => 'Berita Diperbarui Instan']);
        $this->get('/news/berita-awal-redis')->assertStatus(200)->assertSee('Berita Diperbarui Instan');
    }

    public function test_admin_cache_control_endpoints_and_warmup_command(): void
    {
        $customer = User::create([
            'name' => 'Customer Biasa',
            'email' => 'cust@redis.test',
            'password' => bcrypt('password123'),
            'role_id' => 2,
        ]);
        $admin = User::create([
            'name' => 'Admin Redis',
            'email' => 'admin@redis.test',
            'password' => bcrypt('password123'),
            'role_id' => 1,
        ]);

        // Customer dilarang mengakses kontrol cache Admin
        $this->actingAs($customer)
            ->post(route('admin.cache.flush'), ['domain' => 'catalog'])
            ->assertStatus(403);

        $this->actingAs($customer)
            ->post(route('admin.cache.warmup'))
            ->assertStatus(403);

        $cache = app(AppCacheService::class);
        $catBefore = $cache->version(AppCacheService::DOMAIN_CATALOG);

        // Admin flush domain parsial
        $this->actingAs($admin)
            ->post(route('admin.cache.flush'), ['domain' => 'catalog'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertGreaterThan($catBefore, $cache->version(AppCacheService::DOMAIN_CATALOG));

        // Admin flush all public (DB 1 aman tanpa logout DB 2)
        $this->actingAs($admin)
            ->post(route('admin.cache.flush'), ['domain' => 'all'])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Admin warmup cache
        $this->actingAs($admin)
            ->post(route('admin.cache.warmup'))
            ->assertRedirect()
            ->assertSessionHas('success');

        // CLI Artisan warmup command
        $exitCode = Artisan::call('app:cache-warmup', ['--flush' => true]);
        $this->assertSame(0, $exitCode);
    }

    public function test_redis_3db_isolation_config_and_safe_fallback_telemetry(): void
    {
        // Pastikan konfigurasi 3 DB Redis terisolasi dengan timeout aman
        $this->assertSame('0', (string) config('database.redis.default.database'));
        $this->assertSame('1', (string) config('database.redis.cache.database'));
        $this->assertSame('2', (string) config('database.redis.session.database'));
        $this->assertLessThanOrEqual(5.0, (float) config('database.redis.cache.timeout'));
        $this->assertSame('cache', config('cache.stores.redis.connection'));
        $this->assertSame('default', config('cache.stores.redis.lock_connection'));
        $this->assertSame('session', config('cache.stores.redis_session.connection'));

        // Telemetri tidak pernah throw exception meski Redis tidak hidup di env testing
        $telemetry = app(AppCacheService::class)->getRedisTelemetry();
        $this->assertArrayHasKey('connected', $telemetry);
        $this->assertArrayHasKey('db_keys', $telemetry);
        $this->assertArrayHasKey('domain_versions', $telemetry);
        $this->assertCount(count(AppCacheService::ALL_DOMAINS), $telemetry['domain_versions']);
    }
}
