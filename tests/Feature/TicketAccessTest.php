<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use App\Services\Laporan\TicketAccess;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TicketAccessTest extends TestCase
{
    public function test_access_requires_verified_order_and_store_ownership(): void
    {
        Schema::create('tbl_customer', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('user_id'); });
        Schema::create('tbl_toko', function (Blueprint $t) { $t->id('id_toko'); $t->unsignedBigInteger('user_id'); });
        Schema::create('tbl_produk', function (Blueprint $t) { $t->id('id_produk'); $t->unsignedBigInteger('id_toko'); });
        Schema::create('tbl_tipe_layanan', function (Blueprint $t) { $t->id('id_tipe'); $t->unsignedBigInteger('id_produk'); });
        Schema::create('tbl_varian_layanan', function (Blueprint $t) { $t->id('id_varian'); $t->unsignedBigInteger('id_tipe'); });
        Schema::create('tbl_pembelian', function (Blueprint $t) { $t->id('id_pembelian'); $t->unsignedBigInteger('id_customer'); $t->unsignedBigInteger('id_varian'); });
        Schema::create('tbl_laporan', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('id_pembelian')->nullable(); $t->unsignedBigInteger('assigned_to')->nullable(); $t->string('judul'); $t->string('status'); });
        DB::table('tbl_customer')->insert(['id' => 1, 'user_id' => 10]);
        DB::table('tbl_toko')->insert(['id_toko' => 1, 'user_id' => 20]);
        DB::table('tbl_produk')->insert(['id_produk' => 1, 'id_toko' => 1]);
        DB::table('tbl_tipe_layanan')->insert(['id_tipe' => 1, 'id_produk' => 1]);
        DB::table('tbl_varian_layanan')->insert(['id_varian' => 1, 'id_tipe' => 1]);
        DB::table('tbl_pembelian')->insert(['id_pembelian' => 1, 'id_customer' => 1, 'id_varian' => 1]);
        DB::table('tbl_laporan')->insert(['id' => 1, 'user_id' => 10, 'id_pembelian' => 1, 'assigned_to' => 30, 'judul' => 'order orang lain', 'status' => 'pending']);
        DB::table('tbl_laporan')->insert(['id' => 2, 'user_id' => 10, 'id_pembelian' => null, 'assigned_to' => 20, 'judul' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'status' => 'pending']);
        $seller = new User(); $seller->forceFill(['id' => 20, 'role_id' => 3]);
        $other = new User(); $other->forceFill(['id' => 30, 'role_id' => 3]);
        $customer = new User(); $customer->forceFill(['id' => 10, 'role_id' => 2]);
        $access = app(TicketAccess::class);
        $ticket = Laporan::findOrFail(1);
        $this->assertTrue($access->canView($seller, $ticket));
        $this->assertTrue($access->canView($customer, $ticket));
        $this->assertFalse($access->canView($other, $ticket));
        $this->assertFalse($access->canView($seller, Laporan::findOrFail(2)));
        $this->assertFalse($access->canView($customer, Laporan::findOrFail(2)));
        $this->assertTrue($access->canChangeStatus($seller, $ticket, 'proses'));
        $this->assertFalse($access->canChangeStatus($seller, $ticket, 'selesai'));
    }
}
