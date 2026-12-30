<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $fillable = [
        'customer_id',
        'payment_method',
        'subtotal',
        'discount',
        'total',
        'cash_amount',
        'transfer_amount',
        'debt_amount',
    ];

    protected $casts = [
        'payment_method' => PaymentMethod::class,
        'subtotal' => 'integer',
        'discount' => 'integer',
        'total' => 'integer',
        'cash_amount' => 'integer',
        'transfer_amount' => 'integer',
        'debt_amount' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * Ищет по номеру продажи, клиенту и названию товара.
     */
    public function scopeSearch(Builder $query, ?string $text): void
    {
        if (blank($text)) {
            return;
        }

        $query->where(function (Builder $query) use ($text) {
            $query
                ->whereHas('customer', fn (Builder $query) => $query->search($text))
                ->orWhereHas('items', fn (Builder $query) => SearchText::whereWords($query, 'search_name', $text));

            $number = ltrim(trim($text), '№# ');

            if (ctype_digit($number) && strlen($number) < 10) {
                $query->orWhere('id', (int) $number);
            }
        });
    }
}
