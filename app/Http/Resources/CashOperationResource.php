<?php

namespace App\Http\Resources;

use App\Support\ShopDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CashOperationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'payment_method' => $this->payment_method,
            'amount' => $this->amount,
            'reason' => $this->reason,
            'operated_at' => ShopDate::format($this->operated_at),
        ];
    }
}
