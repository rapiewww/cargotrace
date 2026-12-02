<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Invoice extends Model
{
    use HasFactory;

    public const STATUS_ISSUED = 'ISSUED';

    public const STATUS_PAID = 'PAID';

    public const STATUS_CANCELLED = 'CANCELLED';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'invoice_number',
        'receipt_number',
        'customer_id',
        'freight_quote_id',
        'shipment_id',
        'issued_by',
        'currency_code',
        'incoterms',
        'subtotal_amount',
        'tax_amount',
        'total_amount',
        'usd_equivalent_amount',
        'idr_equivalent_amount',
        'exchange_rate_snapshot',
        'line_items',
        'status',
        'due_date',
        'paid_at',
        'paid_gateway',
        'paid_reference',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'usd_equivalent_amount' => 'decimal:2',
            'idr_equivalent_amount' => 'decimal:2',
            'exchange_rate_snapshot' => 'array',
            'line_items' => 'array',
            'due_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function freightQuote(): BelongsTo
    {
        return $this->belongsTo(FreightQuote::class);
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class)->orderByDesc('created_at');
    }

    public function successfulTransaction(): HasOne
    {
        return $this->hasOne(PaymentTransaction::class)->where('status', PaymentTransaction::STATUS_SUCCEEDED);
    }
}
