<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerFeedback extends Model
{
    protected $table = 'customer_feedback';
    protected $fillable = ['rating', 'message', 'public_consent'];
    public const STATUSES = ['PENDING', 'APPROVED', 'REJECTED', 'HIDDEN'];

    protected function casts(): array
    {
        return ['user_id' => 'integer', 'moderated_by' => 'integer', 'rating' => 'integer', 'public_consent' => 'boolean', 'moderated_at' => 'datetime'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function moderator(): BelongsTo { return $this->belongsTo(User::class, 'moderated_by'); }

    public function scopePubliclyVisible($query)
    {
        return $query->where('status', 'APPROVED')->where('public_consent', true)
            ->whereHas('customer', fn ($user) => $user->where('role', User::ROLE_CUSTOMER))
            ->when(!app()->environment('local'), fn ($feedback) => $feedback->whereNull('demo_key'));
    }

    public function scopeHiddenFromPublic($query)
    {
        return $query->whereNotIn('customer_feedback.id', self::publiclyVisible()->select('customer_feedback.id'));
    }

    public function isVisible(): bool
    {
        return $this->status === 'APPROVED' && $this->public_consent
            && (app()->environment('local') || $this->demo_key === null)
            && (! $this->relationLoaded('customer') || $this->customer?->role === User::ROLE_CUSTOMER);
    }

    public function revision(): string
    {
        return hash('sha256', json_encode([$this->user_id, $this->rating, $this->message,
            $this->public_consent, $this->status, $this->moderated_by,
            $this->moderated_at?->toISOString(), $this->updated_at?->toISOString()]));
    }
}
