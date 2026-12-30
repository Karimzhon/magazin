<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Debt extends Model
{
    protected $fillable = [
        'customer_id',
        'sale_id',
        'amount',
        'comment',
    ];

    // Заполняет DebtService::withPaidAmounts, в базе этой колонки нет.
    public int $paid_amount = 0;

    protected $casts = [
        'amount' => 'integer',
    ];
}
