<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class EventPromo extends Model
{
    use HasFactory;

    protected $table = 'tbl_event_promo';
    protected $primaryKey = 'id_event';

    public const TIPE_LABELS = [
        'tanggal_kembar' => 'Tanggal Kembar',
        'payday' => 'Payday Sale',
        'ramadan' => 'Promo Musiman',
        'flash_sale' => 'Flash Sale',
        'custom' => 'Event Khusus',
    ];

    protected $fillable = [
        'nama_event',
        'slug',
        'tipe_event',
        'tagline',
        'deskripsi',
        'banner_image',
        'accent_color',
        'teaser_mulai_pada',
        'mulai_pada',
        'selesai_pada',
        'is_active',
        'war_mode_enabled',
        'war_window_before_minutes',
        'war_window_after_minutes',
        'war_payment_ttl_minutes',
        'priority',
        'allow_voucher_stacking',
        'default_max_per_customer',
        'auto_broadcast_sent_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'teaser_mulai_pada' => 'datetime',
            'mulai_pada' => 'datetime',
            'selesai_pada' => 'datetime',
            'auto_broadcast_sent_at' => 'datetime',
            'is_active' => 'boolean',
            'war_mode_enabled' => 'boolean',
            'war_window_before_minutes' => 'integer',
            'war_window_after_minutes' => 'integer',
            'war_payment_ttl_minutes' => 'integer',
            'allow_voucher_stacking' => 'boolean',
            'priority' => 'integer',
            'default_max_per_customer' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function () {
            self::clearCaches();
        });

        static::deleted(function () {
            self::clearCaches();
        });
    }

    public static function clearCaches(): void
    {
        Cache::forget('event_promo_featured_banner');
        Cache::forget('event_promo_active_variant_map');
        Cache::forget('api_events_public_list');
        Cache::forget('war_mode_active_flag');
        Cache::forget('war_prestart_locked_variants');
    }

    /**
     * Cek apakah event ini sedang berada pada mode War (manual toggle atau jendela otomatis H-10m s/d H+20m).
     */
    public function isInWarWindow(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ((bool) ($this->attributes['war_mode_enabled'] ?? false)) {
            return true;
        }

        if (!$this->mulai_pada) {
            return false;
        }

        $before = max(0, (int) ($this->attributes['war_window_before_minutes'] ?? 10));
        $after = max(0, (int) ($this->attributes['war_window_after_minutes'] ?? 20));
        $now = now();

        $windowStart = $this->mulai_pada->copy()->subMinutes($before);
        $windowEnd = $this->mulai_pada->copy()->addMinutes($after);
        if ($this->selesai_pada && $windowEnd->gt($this->selesai_pada)) {
            $windowEnd = $this->selesai_pada->copy();
        }

        return $now->between($windowStart, $windowEnd);
    }

    public function effectiveWarPaymentTtl(): int
    {
        $ttl = (int) ($this->attributes['war_payment_ttl_minutes'] ?? 5);
        return max(1, min(60, $ttl > 0 ? $ttl : 5));
    }

    public static function generateUniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $base = Str::slug($nama) ?: 'event-promo';
        $slug = $base;
        $counter = 2;

        while (
            static::where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id_event', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Fase event berdasarkan waktu saat ini:
     * 'inactive' | 'scheduled' | 'upcoming_teaser' | 'live' | 'ended'
     */
    public function phase(): string
    {
        if (!$this->is_active) {
            return 'inactive';
        }

        $now = now();

        if ($this->selesai_pada && $now->gt($this->selesai_pada)) {
            return 'ended';
        }

        if ($this->mulai_pada && $now->gte($this->mulai_pada)) {
            return 'live';
        }

        if ($this->teaser_mulai_pada && $now->gte($this->teaser_mulai_pada)) {
            return 'upcoming_teaser';
        }

        return 'scheduled';
    }

    public function isLive(): bool
    {
        return $this->phase() === 'live';
    }

    public function isTeaser(): bool
    {
        return $this->phase() === 'upcoming_teaser';
    }

    public function isAcceptingSellerSubmissions(): bool
    {
        return $this->is_active && $this->selesai_pada && now()->lt($this->selesai_pada);
    }

    public function tipeLabel(): string
    {
        return self::TIPE_LABELS[$this->tipe_event] ?? 'Event Khusus';
    }

    public function scopeLive(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where('mulai_pada', '<=', $now)
            ->where('selesai_pada', '>=', $now);
    }

    public function scopeVisiblePublic(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where('selesai_pada', '>=', $now)
            ->where(function (Builder $q) use ($now) {
                $q->where('mulai_pada', '<=', $now)
                    ->orWhere(function (Builder $tq) use ($now) {
                        $tq->whereNotNull('teaser_mulai_pada')
                            ->where('teaser_mulai_pada', '<=', $now);
                    });
            });
    }

    public function items(): HasMany
    {
        return $this->hasMany(EventItem::class, 'id_event', 'id_event');
    }

    public function approvedItems(): HasMany
    {
        return $this->hasMany(EventItem::class, 'id_event', 'id_event')
            ->where('status', 'approved')
            ->orderBy('urutan', 'asc')
            ->orderBy('id_event_item', 'asc');
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class, 'id_event', 'id_event');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(EventReminder::class, 'id_event', 'id_event');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
