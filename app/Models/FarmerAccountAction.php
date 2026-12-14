<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class FarmerAccountAction extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected function casts(): array { return ['created_at' => 'datetime']; }
    public function admin(): BelongsTo { return $this->belongsTo(User::class, 'admin_id'); }
    public function farmer(): BelongsTo { return $this->belongsTo(User::class, 'farmer_id'); }
}
