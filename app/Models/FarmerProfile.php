<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class FarmerProfile extends Model
{
    protected $guarded = ['id', 'user_id'];
    protected function casts(): array { return ['main_products' => 'array', 'farm_size_acres' => 'decimal:4']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
