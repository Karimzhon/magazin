<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WriteOffItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'product_name',
        'quantity',
        'price',
        'total',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price' => 'integer',
        'total' => 'integer',
        'removed_at' => 'datetime',
    ];
}
