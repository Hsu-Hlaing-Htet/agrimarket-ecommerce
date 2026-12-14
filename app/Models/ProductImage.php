<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProductImage extends Model {
    protected $fillable = ['path','is_main','position'];
    public function product() { return $this->belongsTo(Product::class); }
}
