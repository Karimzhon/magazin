<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'category_id' => $this->category_id,
            'category' => $this->category?->name,
            'brand_id' => $this->brand_id,
            'brand' => $this->brand?->name,
            'memory' => $this->memory,
            'condition' => $this->condition,
            'photo_url' => $this->photo ? "/api/photos/{$this->photo}" : null,
            'barcode' => $this->barcode,
            // Продавец не видит, за сколько куплен товар.
            'purchase_price' => $this->when($request->user()->role !== UserRole::Seller, $this->purchase_price),
            'sale_price' => $this->sale_price,
            'stock' => $this->stock,
            'min_stock' => $this->min_stock,
            'is_low_stock' => $this->stock <= $this->min_stock,
            'related' => ProductResource::collection($this->whenLoaded('relatedProducts')),
        ];
    }
}
