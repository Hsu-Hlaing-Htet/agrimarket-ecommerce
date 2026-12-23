<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryAssignment extends Model
{
    protected $fillable = ['order_id', 'agent_id', 'offered_by_admin_id', 'status', 'offered_at', 'expires_at', 'accepted_at', 'ended_at', 'reason'];

    protected function casts(): array
    {
        return ['offered_at' => 'datetime', 'expires_at' => 'datetime', 'accepted_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function agent(): BelongsTo { return $this->belongsTo(User::class, 'agent_id'); }
    public function offeredByAdmin(): BelongsTo { return $this->belongsTo(User::class, 'offered_by_admin_id'); }
    public function deliveryAttempts(): HasMany { return $this->hasMany(DeliveryAttempt::class); }
}
