<?php

namespace App\Http\Resources;

use App\Models\WriteOffItem;
use App\Support\ShopDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WriteOffResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'created_at' => ShopDate::format($this->created_at),
            'reason' => $this->reason,
            'comment' => $this->comment,
            'total' => $this->total,
            'items' => $this->items->map(fn (WriteOffItem $item) => [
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
