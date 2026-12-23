<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const STATUS_PENDING = 'PENDING';
    public const STAGES = ['PENDING', 'CONFIRMED', 'PACKING', 'READY_FOR_PICKUP', 'ASSIGNED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
    public const STATUSES = [...self::STAGES, 'REJECTED', 'CANCELLED', 'DELIVERY_FAILED'];

    public function statusHistories(): HasMany { return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at')->orderBy('id'); }

    protected $fillable = ['customer_id', 'farmer_id', 'checkout_token', 'status', 'payment_method', 'subtotal_mmk', 'delivery_fee_mmk', 'total_mmk', 'customer_name', 'customer_phone', 'delivery_address', 'delivery_township', 'farmer_name', 'farmer_phone', 'pickup_address', 'pickup_township'];

    protected function casts(): array
    {
        return ['stock_deducted_at' => 'datetime'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(User::class, 'customer_id'); }
    public function farmer(): BelongsTo { return $this->belongsTo(User::class, 'farmer_id'); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function payment(): HasOne { return $this->hasOne(Payment::class); }
    public function deliveryAssignments(): HasMany { return $this->hasMany(DeliveryAssignment::class)->orderByDesc('id'); }
    public function deliveryAttempts(): HasMany { return $this->hasMany(DeliveryAttempt::class)->orderByDesc('id'); }
    public function currentDeliveryAssignment(): HasOne { return $this->hasOne(DeliveryAssignment::class)->whereIn('status', ['PENDING', 'ACCEPTED']); }
}
