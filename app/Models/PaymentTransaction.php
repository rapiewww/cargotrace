<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    use HasFactory;

    public const GATEWAY_STRIPE = 'STRIPE';

    public const GATEWAY_MIDTRANS = 'MIDTRANS';

    public const MODE_LIVE_SANDBOX_API = 'LIVE_SANDBOX_API';

    public const MODE_LOCAL_SANDBOX = 'LOCAL_SANDBOX';

    public const STATUS_PENDING = 'PENDING';

    public const STATUS_SUCCEEDED = 'SUCCEEDED';

    public const STATUS_FAILED = 'FAILED';

    public const STATUS_EXPIRED = 'EXPIRED';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'invoice_id',
        'customer_id',
        'transaction_reference',
        'gateway',
        'gateway_mode',
        'gateway_session_id',
        'gateway_transaction_id',
        'idempotency_key',
        'payment_method_type',
        'settlement_currency',
        'settlement_amount',
        'fx_rate_used',
        'checkout_url',
        'status',
        'signature_verified',
        'gateway_payload',
        'paid_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settlement_amount' => 'decimal:2',
            'fx_rate_used' => 'decimal:6',
            'signature_verified' => 'boolean',
            'gateway_payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }
}
