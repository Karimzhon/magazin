<?php

namespace App\Models;

use App\Support\Phone;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'phone',
    ];

    protected static function booted(): void
    {
        static::saving(function (Customer $customer) {
            $customer->search_name = SearchText::normalize($customer->name);
        });
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function debts(): HasMany
    {
        return $this->hasMany(Debt::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DebtPayment::class);
    }

    public function scopeSearch(Builder $query, ?string $text): void
    {
        if (blank($text)) {
            return;
        }

        $digits = Phone::searchDigits($text);

        $query->where(function (Builder $query) use ($text, $digits) {
            $query->where(fn (Builder $query) => SearchText::whereWords($query, 'search_name', $text));

            if ($digits !== '') {
                $query->orWhere('phone', 'like', "%{$digits}%");
            }
        });
    }

    /**
     * Долг не хранится отдельным числом, а всегда считается из истории,
     * поэтому не может разойтись с покупками и оплатами.
     */
    public function scopeWithBalance(Builder $query): void
    {
        $query
            ->withSum('debts', 'amount')
            ->withSum('payments', 'amount');
    }

    public function scopeOnlyDebtors(Builder $query): void
    {
        $query->whereRaw('
            (select coalesce(sum(amount), 0) from debts where customer_id = customers.id)
            >
            (select coalesce(sum(amount), 0) from debt_payments where customer_id = customers.id)
        ');
    }

    public function remainingDebt(): int
    {
        return (int) $this->debts()->sum('amount') - (int) $this->payments()->sum('amount');
    }
}
