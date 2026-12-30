<?php

namespace App\Http\Resources;

use App\Support\ShopDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'created_at' => ShopDate::format($this->created_at),
            'payment_method' => $this->payment_method,
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'total' => $this->total,
            'cash_amount' => $this->cash_amount,
            'transfer_amount' => $this->transfer_amount,
            'debt_amount' => $this->debt_amount,
            'customer' => $this->customer?->only(['id', 'name', 'phone']),
            'items' => $this->items->map->only([
                'id',
                'product_name',
                'quantity',
                'price',
                'total',
            ]),
        ];
    }
}
