<?php

namespace App\Http\Resources;

use App\Support\ShopDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'sale_id' => $this->sale_id,
            'receipt_id' => $this->receipt_id,
            'write_off_id' => $this->write_off_id,
            'quantity' => $this->quantity,
            'stock_after' => $this->stock_after,
            'created_at' => ShopDate::format($this->created_at),
        ];
    }
}
