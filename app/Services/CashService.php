<?php

namespace App\Services;

use App\Enums\CashOperationType;
use App\Enums\PaymentMethod;
use App\Models\CashOperation;
use App\Models\Customer;
use App\Models\DebtPayment;
use App\Models\Receipt;
use App\Models\Sale;
use Illuminate\Support\Carbon;

/**
 * Записывает движение денег. Продажа со смешанной оплатой
 * даёт две записи: отдельно наличные, отдельно перевод.
 */
class CashService
{
    public function __construct(
        private readonly OperationGuard $guard,
    ) {
    }

    public function recordSale(Sale $sale): void
    {
        $amounts = [
            PaymentMethod::Cash->value => $sale->cash_amount,
            PaymentMethod::Transfer->value => $sale->transfer_amount,
        ];

        foreach ($amounts as $method => $amount) {
            if ($amount === 0) {
                continue;
            }

            CashOperation::create([
                'sale_id' => $sale->id,
                'type' => CashOperationType::Income,
                'payment_method' => $method,
                'amount' => $amount,
                'reason' => "Продажа №{$sale->id}",
                'operated_at' => $sale->created_at,
            ]);
        }
    }

    public function recordReceipt(Receipt $receipt): void
    {
        // В ДДС одна запись на поступление. Если состав изменился, она пересчитывается.
        if ($receipt->payment_method === PaymentMethod::None || $receipt->total === 0) {
            CashOperation::where('receipt_id', $receipt->id)->delete();

            return;
        }

        CashOperation::updateOrCreate([
            'receipt_id' => $receipt->id,
        ], [
            'type' => CashOperationType::Expense,
            'payment_method' => $receipt->payment_method,
            'amount' => $receipt->total,
            'reason' => "Поступление №{$receipt->id}",
            'operated_at' => $receipt->created_at,
        ]);
    }

    public function recordDebtPayment(DebtPayment $payment, Customer $customer): void
    {
        CashOperation::create([
            'debt_payment_id' => $payment->id,
            'type' => CashOperationType::Income,
            'payment_method' => $payment->payment_method,
            'amount' => $payment->amount,
            'reason' => "Оплата долга: {$customer->name}",
            'operated_at' => $payment->created_at,
        ]);
    }

    public function createManual(array $data): CashOperation
    {
        return $this->guard->run($data, CashOperation::class, function () use ($data) {
            return CashOperation::create([
                'type' => $data['type'],
                'payment_method' => $data['payment_method'],
                'amount' => $data['amount'],
                'reason' => $data['reason'],
                'operated_at' => Carbon::parse($data['date'])->setTimeFrom(now()),
            ]);
        });
    }
}
