<?php

namespace App\Http\Resources;

use App\Support\ShopDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DebtResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sale_id' => $this->sale_id,
            'comment' => $this->comment,
            'amount' => $this->amount,
            'paid_amount' => $this->paid_amount,
            'remaining_amount' => $this->amount - $this->paid_amount,
            'created_at' => ShopDate::format($this->created_at),
        ];
    }
}
