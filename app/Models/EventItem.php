<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventItem extends Model
{
    use HasFactory;

    protected $table = 'tbl_event_item';
    protected $primaryKey = 'id_event_item';

    protected $fillable = [
        'id_event',
        'id_varian',
        'id_toko',
        'harga_normal_snapshot',
        'harga_promo',
        'kuota_promo',
        'kuota_direservasi',
        'kuota_terpakai',
        'max_per_customer',
        'status',
        'submitted_by',
        'rejection_reason',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'harga_normal_snapshot' => 'decimal:2',
            'harga_promo' => 'decimal:2',
            'kuota_promo' => 'integer',
            'kuota_direservasi' => 'integer',
            'kuota_terpakai' => 'integer',
            'max_per_customer' => 'integer',
            'urutan' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function () {
            EventPromo::clearCaches();
        });

        static::deleted(function () {
            EventPromo::clearCaches();
        });
    }

    public function remainingQuota(): int
    {
        $used = (int) $this->kuota_terpakai + (int) $this->kuota_direservasi;
        return max(0, (int) $this->kuota_promo - $used);
    }

    public function hasRemainingQuota(): bool
    {
        return $this->remainingQuota() > 0;
    }

    public function discountAmount(): float
    {
        return max(0.0, (float) $this->harga_normal_snapshot - (float) $this->harga_promo);
    }

    public function discountPercent(): int
    {
        $normal = (float) $this->harga_normal_snapshot;
        if ($normal <= 0) {
            return 0;
        }

        return (int) round(($this->discountAmount() / $normal) * 100);
    }

    public function soldProgressPercent(): int
    {
        if ((int) $this->kuota_promo <= 0) {
            return 100;
        }

        $claimed = min((int) $this->kuota_promo, (int) $this->kuota_terpakai + (int) $this->kuota_direservasi);
        return (int) round(($claimed / (int) $this->kuota_promo) * 100);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(EventPromo::class, 'id_event', 'id_event');
    }

    public function varianLayanan(): BelongsTo
    {
        return $this->belongsTo(VarianLayanan::class, 'id_varian', 'id_varian');
    }

    public function toko(): BelongsTo
    {
        return $this->belongsTo(Toko::class, 'id_toko', 'id_toko');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by', 'id');
    }

    public function pembelian(): HasMany
    {
        return $this->hasMany(Pembelian::class, 'id_event_item', 'id_event_item');
    }
}
