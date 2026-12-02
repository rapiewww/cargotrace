<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'company_name' => $this->company_name,
            'tax_id' => $this->tax_id,
            'country_code' => $this->country_code,
            'business_type' => $this->business_type,
            'phone' => $this->phone,
            'preferred_currency' => $this->preferred_currency,
            'is_active' => (bool) $this->is_active,
            'trade_account_status' => $this->trade_account_status ?? 'STANDARD',
            'is_verified_trade_account' => $this->isVerifiedTradeAccount(),
            'verified_at' => $this->verified_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
