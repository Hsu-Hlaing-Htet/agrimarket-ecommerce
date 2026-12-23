<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryAttempt extends Model
{
    protected $fillable = ['order_id', 'delivery_assignment_id', 'failed_by', 'from_status', 'reason', 'failed_at', 'return_confirmed_by', 'return_confirmed_at', 'resolved_by', 'resolution', 'resolved_at'];

    protected function casts(): array
    {
        return ['failed_at' => 'datetime', 'return_confirmed_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function assignment(): BelongsTo { return $this->belongsTo(DeliveryAssignment::class, 'delivery_assignment_id'); }
    public function failedBy(): BelongsTo { return $this->belongsTo(User::class, 'failed_by'); }
    public function returnConfirmedBy(): BelongsTo { return $this->belongsTo(User::class, 'return_confirmed_by'); }
    public function resolvedBy(): BelongsTo { return $this->belongsTo(User::class, 'resolved_by'); }
}
