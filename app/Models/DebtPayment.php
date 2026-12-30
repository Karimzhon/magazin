<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;

class DebtPayment extends Model
{
    protected $fillable = [
        'customer_id',
        'amount',
        'payment_method',
    ];

    protected $casts = [
        'amount' => 'integer',
        'payment_method' => PaymentMethod::class,
    ];
}
