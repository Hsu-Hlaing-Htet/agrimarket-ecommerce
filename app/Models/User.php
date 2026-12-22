<?php

namespace App\Models;

use App\Notifications\CustomerFarmerVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_CUSTOMER = 'CUSTOMER';

    public const ROLE_FARMER = 'FARMER';

    public const ROLE_ADMIN = 'ADMIN';

    public const ROLE_DELIVERY_AGENT = 'DELIVERY_AGENT';

    public const MANAGEABLE_ROLES = [
        self::ROLE_CUSTOMER,
        self::ROLE_FARMER,
        self::ROLE_DELIVERY_AGENT,
    ];

    public const STATUS_ACTIVE = 'ACTIVE';

    public const STATUS_SUSPENDED = 'SUSPENDED';

    public const STATUS_BANNED = 'BANNED';

    public function farmerProfile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(FarmerProfile::class);
    }

    public function orderStatusChanges(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'changed_by');
    }

    public function cartItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CartItem::class, 'customer_id');
    }

    public function favourites(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Favourite::class, 'customer_id');
    }

    public function customerFeedback(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CustomerFeedback::class, 'user_id');
    }

    public function deliveryAssignments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DeliveryAssignment::class, 'agent_id');
    }

    public function kycSubmissions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(KycSubmission::class, 'farmer_id');
    }

    public function latestKycSubmission(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(KycSubmission::class, 'farmer_id')->latestOfMany();
    }

    public function farmerAccountActions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FarmerAccountAction::class, 'farmer_id');
    }

    public function canSell(): bool
    {
        return $this->hasRole(self::ROLE_FARMER)
            && $this->isActive()
            && $this->hasVerifiedEmail()
            && $this->selling_enabled
            && $this->latestKycSubmission()->where('status', 'APPROVED')->exists();
    }

    public function sendEmailVerificationNotification(): void
    {
        if ($this->hasRole(self::ROLE_CUSTOMER) || $this->hasRole(self::ROLE_FARMER)) {
            $this->notify(new CustomerFarmerVerifyEmail);

            return;
        }

        parent::sendEmailVerificationNotification();
    }

    protected $fillable = [
        'first_name',
        'last_name',
        'gender',
        'email',
        'phone',
        'address',
        'township',
        'state_region',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'date_of_birth',
        'nrc',
        'nrc_fingerprint',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'date_of_birth' => 'date:Y-m-d',
            'nrc' => 'encrypted',
            'selling_enabled' => 'boolean',
            'is_online' => 'boolean',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name.' '.($this->last_name ?? ''));
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        $path = $this->profile_photo_path;

        return $path && \Illuminate\Support\Facades\Storage::disk('public')->exists($path)
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($path)
            : null;
    }

    // Keep a session generation across Laravel's normal remember-cookie rotations.
    public function accessGeneration(): string
    {
        return substr((string) $this->getRememberToken(), 0, 3) === 'v1:'
            ? substr($this->getRememberToken(), 0, 27) : '';
    }

    public function setRememberToken($value): void
    {
        $this->remember_token = $this->accessGeneration().$value;
    }

    public function revokeAccess(): void
    {
        $this->remember_token = 'v1:'.bin2hex(random_bytes(12)).\Illuminate\Support\Str::random(60);
    }

    public function isActive(): bool
    {
        return $this->account_status === self::STATUS_ACTIVE;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}
