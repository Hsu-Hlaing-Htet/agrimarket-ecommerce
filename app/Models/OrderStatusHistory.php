<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class OrderStatusHistory extends Model
{
    public $timestamps = false;
    protected $fillable = ['from_status', 'to_status', 'changed_by', 'created_at'];

    protected function casts(): array { return ['created_at' => 'datetime']; }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'changed_by'); }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Order status history is immutable.'));
        static::deleting(fn () => throw new LogicException('Order status history must be retained.'));
    }
}
