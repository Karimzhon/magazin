<?php

namespace App\Http\Resources;

use App\Support\ShopDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DebtPaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount' => $this->amount,
            'payment_method' => $this->payment_method,
            'created_at' => ShopDate::format($this->created_at),
        ];
    }
}
