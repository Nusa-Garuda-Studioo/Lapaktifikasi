<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanBalasan extends Model
{
    protected $table = 'tbl_laporan_balasan';
    protected $fillable = ['laporan_id', 'pengirim_id', 'pengirim_role', 'pesan', 'lampiran'];

    public function pengirim()
    {
        return $this->belongsTo(User::class, 'pengirim_id');
    }
}
