<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Receipt extends Model
{
    protected $fillable = [
        'payment_method',
        'total',
        'comment',
    ];

    protected $casts = [
        'payment_method' => PaymentMethod::class,
        'total' => 'integer',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(ReceiptItem::class);
    }
}
