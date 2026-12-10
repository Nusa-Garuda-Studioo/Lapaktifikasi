<?php

namespace App\Models;

use App\Enums\PembelianStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Pembelian extends Model
{
    use HasFactory;

    public static $sumberPerubahan = null;

    protected $table = 'tbl_pembelian';
    protected $primaryKey = 'id_pembelian';

    protected $fillable = [
        'order_id',
        'id_customer',
        'id_varian',
        'id_stok',
        'harga_saat_beli',
        'id_voucher_dipakai',
        'id_event_item',
        'harga_normal_sebelum_promo',
        'potongan_event',
        'nominal_diskon',
        'payment_gateway',
        'gateway_reference',
        'status',
        'reserved_until',
        'saldo_dikreditkan_at',
        'stok_terpenuhi_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PembelianStatus::class,
            'reserved_until' => 'datetime',
            'saldo_dikreditkan_at' => 'datetime',
            'stok_terpenuhi_at' => 'datetime',
        ];
    }

    protected static function booted()
    {
        static::creating(function ($pembelian) {
            if (empty($pembelian->order_id)) {
                $pembelian->order_id = (string) Str::ulid();
            }
        });
    }

    public function customer()
    {
        return $this->belongsTo(CustomerModel::class, 'id_customer', 'id');
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class, 'id_voucher_dipakai', 'id_voucher');
    }

    public function eventItem()
    {
        return $this->belongsTo(EventItem::class, 'id_event_item', 'id_event_item');
    }

    public function varianLayanan()
    {
        return $this->belongsTo(VarianLayanan::class, 'id_varian', 'id_varian');
    }

    public function stokAkun()
    {
        return $this->belongsTo(StokAkun::class, 'id_stok', 'id_stok');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'id_pembelian', 'id_pembelian');
    }

    public function logs()
    {
        return $this->hasMany(PembelianLog::class, 'id_pembelian', 'id_pembelian');
    }

    public function review()
    {
        return $this->hasOne(Review::class, 'id_pembelian', 'id_pembelian');
    }

    public function paymentAttempts()
    {
        return $this->hasMany(PembelianPaymentAttempt::class, 'id_pembelian', 'id_pembelian');
    }

    public function laporan()
    {
        return $this->hasMany(Laporan::class, 'id_pembelian', 'id_pembelian');
    }

    /**
     * Cari transaksi berdasarkan order_id aktif ATAU riwayat order_id lama sebelum ganti metode.
     */
    public static function findByOrderIdOrAttempt(string $orderId): ?self
    {
        $pembelian = static::where('order_id', $orderId)->first();
        if ($pembelian) {
            return $pembelian;
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('tbl_pembelian_payment_attempts')) {
            $attempt = PembelianPaymentAttempt::where('order_id', $orderId)->first();
            if ($attempt) {
                return static::where('id_pembelian', $attempt->id_pembelian)->first();
            }
        }

        return null;
    }

    public function isDigitalProduct(): bool
    {
        return $this->varianLayanan?->tipeLayanan?->produk?->tipe_produk === 'digital';
    }

    public function isAwaitingStockFulfillment(): bool
    {
        return $this->status === PembelianStatus::SUCCESS
            && !$this->isDigitalProduct()
            && $this->id_stok === null;
    }
}
