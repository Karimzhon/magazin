<?php

namespace App\Models;

use App\Enums\CashOperationType;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;

class CashOperation extends Model
{
    protected $fillable = [
        'sale_id',
        'receipt_id',
        'debt_payment_id',
        'type',
        'payment_method',
        'amount',
        'reason',
        'operated_at',
    ];

    protected $casts = [
        'type' => CashOperationType::class,
        'payment_method' => PaymentMethod::class,
        'amount' => 'integer',
        'operated_at' => 'datetime',
    ];
}
