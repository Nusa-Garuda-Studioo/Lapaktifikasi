<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ReviewBalasan extends Model
{
    protected $table = 'tbl_review_balasan';
    protected $fillable = ['ulasan_id', 'seller_id', 'balasan'];
}
