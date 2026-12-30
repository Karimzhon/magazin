<?php

namespace App\Models;

use App\Support\SearchText;
use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'product_name',
        'quantity',
        'price',
        'purchase_price',
        'total',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price' => 'integer',
        'purchase_price' => 'integer',
        'total' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (SaleItem $item) {
            $item->search_name = SearchText::normalize($item->product_name);
        });
    }
}
