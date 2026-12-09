<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ReviewFoto extends Model
{
    protected $table = 'tbl_review_foto';
    protected $fillable = ['ulasan_id', 'path', 'urutan'];
}
