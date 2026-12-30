<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Debt;
use App\Models\DebtPayment;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class DebtService
{
    public function __construct(
        private readonly OperationGuard $guard,
        private readonly CashService $cash,
    ) {
    }

    /**
     * Долг без продажи: например, перенос из старой тетради.
     */
    public function addDebt(Customer $customer, array $data): Debt
    {
        $data['customer_id'] = $customer->id;

        return $this->guard->run($data, Debt::class, function () use ($data) {
            return Debt::create([
                'customer_id' => $data['customer_id'],
                'amount' => $data['amount'],
                'comment' => $data['comment'] ?? null,
            ]);
        });
    }

    /**
     * Показывает, сколько оплачено по каждому долгу.
     * Деньги клиента сначала закрывают самые старые долги.
     *
     * @return Collection<int, Debt>
     */
    public function withPaidAmounts(Customer $customer): Collection
    {
        $debts = $customer->debts()->orderBy('id')->get();
        $undistributed = (int) $customer->payments()->sum('amount');

        foreach ($debts as $debt) {
            $debt->paid_amount = min($debt->amount, $undistributed);
            $undistributed -= $debt->paid_amount;
        }

        return $debts->reverse()->values();
    }

    public function acceptPayment(Customer $customer, array $data): DebtPayment
    {
        $data['customer_id'] = $customer->id;

        return $this->guard->run($data, DebtPayment::class, function () use ($data) {
            $customer = Customer::lockForUpdate()->findOrFail($data['customer_id']);
            $remainingDebt = $customer->remainingDebt();

            if ($data['amount'] > $remainingDebt) {
                $formattedDebt = number_format($remainingDebt, 0, '', ' ');

                throw ValidationException::withMessages([
                    'amount' => "Оплата больше долга. Осталось оплатить: {$formattedDebt} ₸.",
                ]);
            }

            $payment = DebtPayment::create([
                'customer_id' => $customer->id,
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'],
            ]);

            $this->cash->recordDebtPayment($payment, $customer);

            return $payment;
        });
    }
}
