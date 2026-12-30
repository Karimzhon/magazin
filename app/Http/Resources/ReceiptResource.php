<?php

namespace App\Http\Resources;

use App\Models\ReceiptItem;
use App\Support\ShopDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReceiptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'created_at' => ShopDate::format($this->created_at),
            'payment_method' => $this->payment_method,
            'total' => $this->total,
            'comment' => $this->comment,
            'items' => $this->items->map(fn (ReceiptItem $item) => [
                'id' => $item->id,
                'product_name' => $item->product_name,
                'quantity' => $item->quantity,
                'price' => $item->price,
                'total' => $item->total,
                'is_removed' => $item->removed_at !== null,
            ]),
        ];
    }
}
