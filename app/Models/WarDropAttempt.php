<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarDropAttempt extends Model
{
    protected $table = 'tbl_war_drop_attempts';

    public $timestamps = false;

    protected $fillable = [
        'id_event_item',
        'user_id',
        'id_pembelian',
        'status',
        'elapsed_ms',
        'ip_address',
        'user_agent_hash',
        'drop_token_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'id_event_item' => 'integer',
            'user_id' => 'integer',
            'id_pembelian' => 'integer',
            'elapsed_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function eventItem(): BelongsTo
    {
        return $this->belongsTo(EventItem::class, 'id_event_item', 'id_event_item');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(Pembelian::class, 'id_pembelian', 'id_pembelian');
    }
}
