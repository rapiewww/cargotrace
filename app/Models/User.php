<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const TRADE_STATUS_STANDARD = 'STANDARD';

    public const TRADE_STATUS_PENDING = 'PENDING_VERIFICATION';

    public const TRADE_STATUS_VERIFIED = 'VERIFIED';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'company_name',
        'tax_id',
        'country_code',
        'business_type',
        'phone',
        'preferred_currency',
        'is_active',
        'trade_account_status',
        'verified_at',
        'verified_by',
        'verification_notes',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
            'is_active' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Whether this account holds verified B2B trade status.
     */
    public function isVerifiedTradeAccount(): bool
    {
        return $this->role !== 'customer'
            || $this->trade_account_status === self::TRADE_STATUS_VERIFIED;
    }

    /**
     * Whether this customer account has submitted KYB documents pending review.
     */
    public function isPendingTradeVerification(): bool
    {
        return $this->trade_account_status === self::TRADE_STATUS_PENDING;
    }

    /**
     * Administrator who verified this trade account.
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Check if user has admin role.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Check if user has operator role.
     */
    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    /**
     * Check if user has customer role.
     */
    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    /**
     * Shipments created for or owned by this customer.
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'customer_id');
    }

    /**
     * Notifications received by this user.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Shipment exceptions reported by this user.
     */
    public function reportedExceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class, 'reported_by');
    }

    /**
     * Shipment exceptions resolved by this user.
     */
    public function resolvedExceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class, 'resolved_by');
    }

    /**
     * Tracking events logged by this user.
     */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class, 'created_by');
    }

    /**
     * Audit logs triggered by this user.
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Freight quotation requests submitted by this customer.
     */
    public function freightQuotes(): HasMany
    {
        return $this->hasMany(FreightQuote::class, 'customer_id');
    }

    /**
     * Commercial invoices billed to this customer.
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'customer_id');
    }
}
