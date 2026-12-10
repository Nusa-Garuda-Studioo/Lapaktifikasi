<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembelianPaymentAttempt extends Model
{
    protected $table = 'tbl_pembelian_payment_attempts';

    protected $fillable = [
        'id_pembelian',
        'order_id',
        'payment_gateway',
        'gateway_reference',
        'status',
    ];

    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(Pembelian::class, 'id_pembelian', 'id_pembelian');
    }
}
