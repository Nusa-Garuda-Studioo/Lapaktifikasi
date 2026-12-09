<?php

namespace Tests\Feature;

use App\Models\Produk;
use App\Models\Toko;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SeoPublicPagesTest extends TestCase
{
    public function test_legacy_catalog_url_redirects_permanently_and_keeps_query(): void
    {
        $this->get('/premium/katalog?kategori=digital')
            ->assertStatus(301)
            ->assertRedirect(route('premium.katalog', ['kategori' => 'digital']));
    }

    public function test_structured_data_is_valid_json_with_schema_context(): void
    {
        // Regresi: "{{ '@context' }}" dikompilasi Blade menjadi direktif PHP.
        $html = $this->get('/syarat-ketentuan')->assertOk()->getContent();

        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $blocks);
        $this->assertNotEmpty($blocks[1]);
        foreach ($blocks[1] as $json) {
            $this->assertSame('https://schema.org', json_decode($json, true)['@context'] ?? null, $json);
        }
    }

    public function test_product_has_one_canonical_url(): void
    {
        $toko = new Toko();
        $toko->forceFill(['id_toko' => 3, 'slug' => 'toko-a', 'nama_toko' => 'Toko A']);

        $produk = new Produk();
        $produk->forceFill(['id_produk' => 7, 'id_toko' => 3, 'nama_produk' => 'Source Code Kasir (Laravel)']);
        $produk->setRelation('toko', $toko);

        $this->assertSame(url('/toko/toko-a/produk/source-code-kasir-laravel-7'), $produk->url_publik);
    }

    public function test_public_scope_hides_inactive_products_and_banned_stores(): void
    {
        $this->cleanUpTables(['tbl_produk', 'tbl_toko']);
        Schema::create('tbl_toko', function (Blueprint $table) {
            $table->id('id_toko');
            $table->boolean('is_banned')->default(false);
        });
        Schema::create('tbl_produk', function (Blueprint $table) {
            $table->id('id_produk');
            $table->unsignedBigInteger('id_toko');
            $table->string('status');
        });
        \DB::table('tbl_toko')->insert([['id_toko' => 1, 'is_banned' => false], ['id_toko' => 2, 'is_banned' => true]]);
        \DB::table('tbl_produk')->insert([
            ['id_produk' => 1, 'id_toko' => 1, 'status' => 'aktif'],
            ['id_produk' => 2, 'id_toko' => 1, 'status' => 'nonaktif'],
            ['id_produk' => 3, 'id_toko' => 2, 'status' => 'aktif'],
        ]);

        $this->assertSame([1], Produk::publik()->pluck('id_produk')->all());
    }
}
