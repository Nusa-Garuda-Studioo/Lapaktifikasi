<?php
// Local reproductions only: synthetic records, SQLite :memory:, no external calls.
ob_start(); require __DIR__.'/inspect.php'; ob_end_clean();
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Bus;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Pembelian;
use App\Models\StokAkun;
use App\Enums\PembelianStatus;
use App\Enums\StokStatus;

if (config('database.default')!=='sqlite' || config('database.connections.sqlite.database')!==':memory:') throw new RuntimeException('Isolated database required');
Schema::disableForeignKeyConstraints();
Schema::create('users', function(Blueprint $t) { $t->id(); $t->string('name')->nullable(); $t->string('email'); $t->string('password')->nullable(); $t->integer('role_id'); $t->boolean('must_change_password')->default(false); $t->timestamps(); });
Schema::create('tbl_customer', function(Blueprint $t) { $t->id(); $t->integer('user_id'); $t->string('nomor_telepon')->nullable(); $t->string('kode_referral')->nullable(); });
Schema::create('tbl_toko', function(Blueprint $t) { $t->id('id_toko'); $t->integer('user_id'); $t->string('nama_toko'); $t->string('status')->default('aktif'); $t->boolean('is_banned')->default(false); $t->integer('saldo')->default(0); $t->string('telegram_chat_id')->nullable(); $t->timestamps(); });
(require $root.'/database/migrations/2026_07_10_000001_create_tbl_produk.php')->up();
Schema::table('tbl_produk', function(Blueprint $t) { $t->integer('id_toko')->nullable(); $t->string('tipe_produk')->default('premium'); });
(require $root.'/database/migrations/2026_07_10_000002_create_tbl_tipe_layanan.php')->up();
(require $root.'/database/migrations/2026_07_10_000003_create_tbl_varian_layanan.php')->up();
Schema::table('tbl_varian_layanan', fn(Blueprint $t)=>$t->string('file_path')->nullable());
(require $root.'/database/migrations/2026_07_10_000004_create_tbl_stok_akun.php')->up();
(require $root.'/database/migrations/2026_07_10_000005_create_tbl_pembelian.php')->up();
Schema::table('tbl_pembelian', function(Blueprint $t) { $t->integer('id_voucher_dipakai')->nullable(); $t->decimal('nominal_diskon')->default(0); $t->string('payment_gateway')->nullable(); $t->string('gateway_reference')->nullable(); });
(require $root.'/database/migrations/2026_07_10_000007_create_tbl_pembayaran.php')->up();
Schema::table('tbl_pembayaran', fn(Blueprint $t)=>$t->string('payment_gateway')->nullable());
(require $root.'/database/migrations/2026_07_20_183349_01_create_vouchers_table.php')->up();
(require $root.'/database/migrations/2026_07_20_183349_02_create_voucher_klaims_table.php')->up();
Mail::fake(); Bus::fake();
$out=[];
function probe(string $name, callable $fn): void { global $out; try { $out[$name]=$fn(); } catch(Throwable $e) { $out[$name]=['exception'=>get_class($e),'message'=>$e->getMessage()]; } }
function req(User $user,array $data=[]): Request { $r=Request::create('/','POST',$data); $r->setUserResolver(fn()=>$user); return $r; }
$seller=User::create(['email'=>'seller@example.test','name'=>'Seller','role_id'=>3]);
$buyer=User::create(['email'=>'buyer@example.test','name'=>'Buyer','role_id'=>2]);
$otherBuyer=User::create(['email'=>'other@example.test','name'=>'Other','role_id'=>2]);
Auth::setUser($buyer);
DB::table('tbl_customer')->insert([['id'=>1,'user_id'=>$buyer->id,'nomor_telepon'=>'081234567890'],['id'=>2,'user_id'=>$otherBuyer->id,'nomor_telepon'=>'081234567891']]);
DB::table('tbl_toko')->insert(['id_toko'=>1,'user_id'=>$seller->id,'nama_toko'=>'Synthetic Store','status'=>'nonaktif','is_banned'=>true,'saldo'=>123456,'telegram_chat_id'=>'987654321']);
DB::table('tbl_produk')->insert(['id_produk'=>1,'nama_produk'=>'Synthetic Digital','tipe_produk'=>'digital','id_toko'=>1,'status'=>'nonaktif']);
DB::table('tbl_tipe_layanan')->insert(['id_tipe'=>1,'id_produk'=>1,'nama_tipe'=>'Synthetic','status'=>'nonaktif']);
DB::table('tbl_varian_layanan')->insert(['id_varian'=>1,'id_tipe'=>1,'nama_varian'=>'Synthetic','durasi_hari'=>0,'harga'=>100000,'status'=>'nonaktif']);
probe('checkout_inactive_product_banned_store', function() use($buyer) { $r=app(App\Http\Controllers\Api\CheckoutController::class)->checkout(req($buyer,['id_varian'=>1])); return ['http'=>$r->getStatusCode(),'order_status'=>$r->getData(true)['data']['status']??null]; });
DB::table('tbl_produk')->where('id_produk',1)->update(['status'=>'aktif']);
probe('catalog_numeric_product_id',fn()=>app(App\Http\Controllers\Api\CatalogController::class)->getProductDetail('1')->getStatusCode());
probe('product_schema_vs_api_queries',fn()=>['columns'=>Schema::getColumnListing('tbl_produk'),'api_lookup_sql'=>App\Models\Produk::where('id',1)->toSql(),'api_list_sql'=>App\Models\Produk::orderBy('id','desc')->toSql()]);
probe('seller_product_list',fn()=>app(App\Http\Controllers\Api\SellerProductController::class)->index(req($seller))->getStatusCode());
probe('seller_type_create',fn()=>app(App\Http\Controllers\Api\SellerInventoryController::class)->storeTipe(req($seller,['id_produk'=>1,'nama_tipe'=>'New','status'=>'aktif']))->getStatusCode());
probe('api_digital_product_created_as_premium',function() use($seller) { $r=app(App\Http\Controllers\Api\SellerProductController::class)->store(req($seller,['nama_produk'=>'Synthetic API Digital','tipe_produk'=>'digital','status'=>'aktif'])); $id=$r->getData(true)['data']['id_produk']??null; return ['http'=>$r->getStatusCode(),'requested_type'=>'digital','stored_type'=>DB::table('tbl_produk')->where('id_produk',$id)->value('tipe_produk')]; });
DB::table('tbl_voucher')->insert(['id_voucher'=>1,'kode'=>'AUDIT50','tipe_diskon'=>'persen','nilai_diskon'=>50,'scope'=>'toko_spesifik','id_toko'=>1,'is_active'=>true]);
probe('seller_changes_voucher_scope', function() use($seller) { $r=app(App\Http\Controllers\Api\SellerVoucherController::class)->update(req($seller,['kode'=>'AUDIT50','nama_voucher'=>'Synthetic','tipe_diskon'=>'persen','nilai_diskon'=>50,'minimal_transaksi'=>0,'scope'=>'global','id_toko'=>null,'kuota_terpakai'=>-100]),1); return ['http'=>$r->getStatusCode(),'stored'=>DB::table('tbl_voucher')->select('scope','id_toko','kuota_terpakai')->first()]; });
probe('web_percentage_voucher_calculation',function() { $v=App\Models\Voucher::find(1); $price=100000; $actual=$v->tipe_diskon==='persentase' ? $price*$v->nilai_diskon/100 : $v->nilai_diskon; return ['type'=>$v->tipe_diskon,'expected_discount'=>50000,'actual_discount'=>$actual]; });
probe('voucher_quota_not_reserved',function() use($buyer) { DB::table('tbl_voucher')->where('id_voucher',1)->update(['kuota_total'=>1,'kuota_terpakai'=>0]); $controller=app(App\Http\Controllers\Api\CheckoutController::class); $a=$controller->checkout(req($buyer,['id_varian'=>1,'kode_voucher'=>'AUDIT50'])); $b=$controller->checkout(req($buyer,['id_varian'=>1,'kode_voucher'=>'AUDIT50'])); return ['quota'=>1,'checkout_http'=>[$a->getStatusCode(),$b->getStatusCode()],'discounted_pending_orders'=>DB::table('tbl_pembelian')->where('id_voucher_dipakai',1)->count(),'recorded_usage'=>DB::table('tbl_voucher')->where('id_voucher',1)->value('kuota_terpakai')]; });
probe('web_checkout_discount_and_quantity',function() use($buyer) { $before=DB::table('tbl_pembelian')->count(); $r=app(App\Http\Controllers\ProductController::class)->proses_checkout_premium(req($buyer,['id_varian'=>1,'kode_voucher'=>'AUDIT50','qty'=>3])); return ['http'=>$r->getStatusCode(),'requested_qty'=>3,'new_orders'=>DB::table('tbl_pembelian')->count()-$before,'last_order'=>DB::table('tbl_pembelian')->orderByDesc('id_pembelian')->first(['harga_saat_beli','nominal_diskon'])]; });
probe('must_change_password_mass_assignment',function() { $u=(new User)->forceFill(['must_change_password'=>true]); $u->fill(['must_change_password'=>false]); return ['after_fill'=>$u->must_change_password,'fillable'=>$u->isFillable('must_change_password')]; });
probe('news_html_sanitizer',fn()=>array_map(fn($x)=>['input'=>$x,'output'=>App\Models\News::cleanHtml($x)],['<a href=javascript:alert(1)>click</a>','<a href="java&#x73;cript:alert(1)">click</a>','<img src=x onerror=alert(1)>']));
probe('public_store_serialization',fn()=>App\Models\Toko::find(1)->toArray());
probe('profile_api_name_update',function() use($buyer) { $copy=User::find($buyer->id); $copy->role_id=1; app(App\Http\Controllers\Api\ProfileController::class)->updateProfile(req($copy,['name'=>'Changed'])); return ['expected'=>'Changed','actual'=>User::find($buyer->id)->name]; });
probe('stored_xss_inline_event',function() { $value="');alert(1);//"; $html=app('blade.compiler')->render('<button onclick="show(\'{{ $value }}\')">Detail</button>',['value'=>$value]); return ['html'=>$html,'browser_decoded_attribute'=>html_entity_decode($html,ENT_QUOTES)]; });
// Disable observers only for payment state reproductions: this isolates allocation
// from unrelated balance/tier tables and prevents external notification effects.
DB::table('tbl_produk')->where('id_produk',1)->update(['tipe_produk'=>'premium']);
Pembelian::unsetEventDispatcher();
$stock=StokAkun::create(['id_varian'=>1,'email_username'=>'other@example.test','password_encrypted'=>'SYNTHETIC_OTHER_BUYER_SECRET','status'=>StokStatus::TERJUAL,'id_pembelian'=>101]);
DB::table('tbl_pembelian')->insert(['id_pembelian'=>100,'order_id'=>'AUDIT-LATE','id_customer'=>1,'id_varian'=>1,'id_stok'=>$stock->id_stok,'harga_saat_beli'=>100000,'status'=>'expired']);
DB::table('tbl_pembelian')->insert(['id_pembelian'=>101,'order_id'=>'AUDIT-OTHER','id_customer'=>2,'id_varian'=>1,'id_stok'=>$stock->id_stok,'harga_saat_beli'=>100000,'status'=>'success']);
probe('late_payment_exposes_reallocated_stock',function() use($buyer) { $order=Pembelian::find(100); app(App\Services\PaymentProcessingService::class)->markAsSuccess($order,['payment_gateway'=>'audit','gross_amount'=>100000]); $r=app(App\Http\Controllers\Api\CustomerPremiumController::class)->getKredensial(req($buyer),'AUDIT-LATE'); return ['order_status'=>Pembelian::find(100)->status->value,'stock_owner'=>StokAkun::find($order->id_stok)->id_pembelian,'credentials_response'=>$r->getData(true)]; });
probe('stale_failed_callback_releases_other_order_stock',function() use($stock) { $s=StokAkun::find($stock->id_stok); $s->update(['status'=>StokStatus::RESERVED,'id_pembelian'=>101]); app(App\Services\PaymentProcessingService::class)->markAsFailed(Pembelian::find(100),'expire'); return ['old_order_status'=>Pembelian::find(100)->status->value,'other_orders_stock'=>StokAkun::find($stock->id_stok)->only(['status','id_pembelian'])]; });
probe('midtrans_runtime_mode',function() { new App\Services\Gateways\MidtransGateway; return ['is_production'=>Midtrans\Config::$isProduction]; });
probe('successful_order_can_be_downgraded',function() { app(App\Services\PaymentProcessingService::class)->markAsFailed(Pembelian::find(101),'expire'); return ['was'=>'success','now'=>Pembelian::find(101)->status->value]; });
probe('webpush_internal_https_url_validation',fn()=>['https_loopback_accepted'=>validator(['endpoint'=>'https://127.0.0.1/internal'],['endpoint'=>'required|url:https'])->passes()]);
(require $root.'/database/migrations/2026_08_16_103001_create_tripay_webhook_logs_table.php')->up();
probe('tripay_valid_callback_with_customer_fee',function() {
    config(['tripay.private_key'=>'SYNTHETIC_AUDIT_KEY']);
    $body=json_encode(['reference'=>'AUDIT-REFERENCE','merchant_ref'=>'AUDIT-LATE','status'=>'PAID','total_amount'=>102000,'fee_customer'=>2000,'fee_merchant'=>0]);
    $r=Request::create('/api/callback/tripay','POST',[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_X_CALLBACK_SIGNATURE'=>hash_hmac('sha256',$body,'SYNTHETIC_AUDIT_KEY'),'HTTP_X_CALLBACK_EVENT'=>'payment_status'],$body);
    $processor=Mockery::mock(App\Services\PaymentProcessingService::class); $processor->shouldNotReceive('markAsSuccess');
    $response=(new App\Http\Controllers\TriPayController($processor))->callback($r);
    return ['order_price'=>100000,'customer_fee'=>2000,'total_paid'=>102000,'http'=>$response->getStatusCode(),'body'=>$response->getData(true)];
});
(require $root.'/database/migrations/2026_07_16_203617_create_midtrans_webhook_logs_table.php')->up();
probe('midtrans_empty_key_forged_callback',function() {
    config(['midtrans.server_key'=>'']);
    $gateway=Mockery::mock(); $gateway->shouldReceive('verifyStatus')->andThrow(new RuntimeException('Synthetic provider failure; no outbound request'));
    $factory=Mockery::mock('alias:App\\Services\\Gateways\\PaymentGatewayFactory'); $factory->shouldReceive('make')->with('midtrans')->andReturn($gateway);
    $marked=false;
    $processor=Mockery::mock(App\Services\PaymentProcessingService::class);
    $processor->shouldReceive('markAsSuccess')->once()->andReturnUsing(function() use(&$marked) {$marked=true;});
    $payload=['order_id'=>'AUDIT-LATE','status_code'=>'200','gross_amount'=>'100000','transaction_status'=>'settlement','payment_type'=>'qris'];
    $payload['signature_key']=hash('sha512',$payload['order_id'].$payload['status_code'].$payload['gross_amount']);
    $r=(new App\Http\Controllers\MidtransController($processor))->callback(Request::create('/api/callback','POST',$payload));
    return ['http'=>$r->getStatusCode(),'mark_success_called'=>$marked];
});
echo json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),"\n";
