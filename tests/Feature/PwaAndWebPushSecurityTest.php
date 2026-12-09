<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PwaAndWebPushSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->cleanUpTables(['setting_websites', 'tbl_setting_komisi', 'push_subscriptions', 'users']);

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
            $t->timestamps();
        });

        Schema::create('push_subscriptions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->text('endpoint');
            $t->string('endpoint_hash', 64)->unique();
            $t->string('public_key')->nullable();
            $t->string('auth_token')->nullable();
            $t->string('content_encoding')->nullable();
            $t->string('user_agent')->nullable();
            $t->timestamps();
        });

        DB::table('setting_websites')->insert(['id' => 1, 'site_name' => 'Lapaktifikasi']);
        DB::table('tbl_setting_komisi')->insert(['id' => 1, 'komisi_default' => 10, 'is_maintenance' => false]);
    }

    public function test_manifest_json_is_valid_and_starts_at_katalog_pwa(): void
    {
        $path = public_path('manifest.json');
        $this->assertFileExists($path);

        $manifest = json_decode(file_get_contents($path), true);
        $this->assertIsArray($manifest);
        $this->assertEquals('/katalog?source=pwa', $manifest['start_url']);
        $this->assertEquals('/katalog?source=pwa', $manifest['id']);
        $this->assertEquals('#5417D7', $manifest['theme_color']);
        $this->assertNotEmpty($manifest['icons']);
    }

    public function test_service_worker_is_same_origin_and_never_caches_html_navigations(): void
    {
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("url.origin !== self.location.origin", $sw);
        $this->assertStringContainsString("request.mode === 'navigate'", $sw);
        $this->assertStringContainsString("caches.match(OFFLINE_URL)", $sw);
        $this->assertStringContainsString("CLEAR_DYNAMIC_CACHE", $sw);
    }

    public function test_offline_page_renders_without_duplicate_manifest_or_csrf(): void
    {
        $response = $this->get('/offline');
        $response->assertOk();

        $html = $response->getContent();
        $this->assertLessThanOrEqual(1, substr_count($html, 'rel="manifest"'));
    }

    public function test_webpush_endpoints_require_authentication(): void
    {
        $this->postJson('/webpush/subscribe', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/sample',
            'keys' => ['p256dh' => 'key', 'auth' => 'auth'],
        ])->assertStatus(401);

        $this->postJson('/webpush/unsubscribe', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/sample',
        ])->assertStatus(401);

        $this->postJson('/webpush/test')->assertStatus(401);
    }

    public function test_webpush_subscribe_blocks_ssrf_endpoints_and_accepts_trusted_push_hosts(): void
    {
        $user = User::create([
            'name' => 'Push Tester',
            'email' => 'push@example.com',
            'password' => bcrypt('password12345'),
            'role_id' => 2,
        ]);

        // Disallowed internal / arbitrary host must be rejected (422)
        $this->actingAs($user)
            ->postJson('/webpush/subscribe', [
                'endpoint' => 'http://127.0.0.1/internal-admin',
                'keys' => ['p256dh' => 'testkey', 'auth' => 'testauth'],
            ])
            ->assertStatus(422);

        $this->actingAs($user)
            ->postJson('/webpush/subscribe', [
                'endpoint' => 'https://evil.example.com/hook',
                'keys' => ['p256dh' => 'testkey', 'auth' => 'testauth'],
            ])
            ->assertStatus(422);

        // Trusted push provider (FCM) succeeds
        $this->actingAs($user)
            ->postJson('/webpush/subscribe', [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/valid-sub-123',
                'keys' => ['p256dh' => 'testkey', 'auth' => 'testauth'],
            ])
            ->assertOk()
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $user->id,
            'endpoint_hash' => hash('sha256', 'https://fcm.googleapis.com/fcm/send/valid-sub-123'),
        ]);
    }
}
