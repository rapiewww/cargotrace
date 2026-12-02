<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FreightQuote extends Model
{
    use HasFactory;

    public const STATUS_SUBMITTED = 'SUBMITTED';

    public const STATUS_APPROVED = 'APPROVED';

    public const STATUS_REJECTED = 'REJECTED';

    public const STATUS_CONVERTED = 'CONVERTED';

    public const STATUS_CANCELLED = 'CANCELLED';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'quote_number',
        'customer_id',
        'origin_location_id',
        'destination_location_id',
        'carrier_id',
        'shipment_id',
        'transport_mode',
        'cargo_type',
        'commodity_description',
        'hs_code',
        'packaging',
        'quantity',
        'is_hazardous',
        'total_weight_kg',
        'total_volume_cbm',
        'declared_value',
        'currency_code',
        'desired_departure_date',
        'estimated_transit_days',
        'distance_km',
        'base_freight_amount',
        'insurance_amount',
        'customs_handling_amount',
        'hazmat_surcharge_amount',
        'discount_amount',
        'total_amount',
        'tariff_breakdown',
        'incoterms',
        'status',
        'customer_notes',
        'operator_notes',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
        'valid_until',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_hazardous' => 'boolean',
            'quantity' => 'integer',
            'estimated_transit_days' => 'integer',
            'total_weight_kg' => 'decimal:2',
            'total_volume_cbm' => 'decimal:2',
            'declared_value' => 'decimal:2',
            'distance_km' => 'decimal:2',
            'base_freight_amount' => 'decimal:2',
            'insurance_amount' => 'decimal:2',
            'customs_handling_amount' => 'decimal:2',
            'hazmat_surcharge_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'tariff_breakdown' => 'array',
            'desired_departure_date' => 'date',
            'reviewed_at' => 'datetime',
            'valid_until' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function originLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'freight_quote_id');
    }
}
