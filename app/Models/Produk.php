<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Produk extends Model
{
    use HasFactory;

    protected $table = 'tbl_produk';
    protected $primaryKey = 'id_produk';

    protected $fillable = [
        'nama_produk',
        'tipe_produk',
        'deskripsi',
        'gambar',
        'status',
        'id_toko',
    ];

    /** Produk yang boleh tampil di halaman publik: aktif dan tokonya aktif serta tidak dibanned. */
    public function scopePublik($query)
    {
        return $query->whereIn('status', ['aktif', 'active'])
            ->whereHas('toko', fn ($toko) => $toko->where('status', 'aktif')->where('is_banned', false));
    }

    /** Satu-satunya URL kanonik produk (kartu, sitemap, schema, redirect). */
    public function getUrlPublikAttribute(): string
    {
        $toko = $this->toko;
        $storeSlug = $toko?->slug ?: \Illuminate\Support\Str::slug($toko->nama_toko ?? 'toko') . '-' . ($this->id_toko ?? 1);

        return route('toko.produk.detail', [
            'store_slug' => $storeSlug,
            'product_slug' => ltrim(\Illuminate\Support\Str::slug($this->nama_produk) . '-' . $this->id_produk, '-'),
        ]);
    }

    public function tipeLayanan()
    {
        return $this->hasMany(TipeLayanan::class, 'id_produk', 'id_produk');
    }

    public function toko(): BelongsTo
    {
        return $this->belongsTo(Toko::class, 'id_toko', 'id_toko');
    }
}
