<?php

namespace App\Models;

use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'product_id',
        'sale_id',
        'receipt_id',
        'write_off_id',
        'type',
        'quantity',
        'stock_after',
    ];

    protected $casts = [
        'type' => MovementType::class,
        'quantity' => 'integer',
        'stock_after' => 'integer',
    ];
}
