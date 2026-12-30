<?php

namespace Tests\Feature;

use Illuminate\Support\Str;

class CashOperationTest extends ShopTestCase
{
    public function test_manual_operations_change_balance(): void
    {
        $this->addOperation('income', 10000, today()->toDateString());
        $this->addOperation('expense', 4000, today()->subMonth()->toDateString());

        $this->assertSame(6000, $this->balance());

        // Фильтр меняет доходы и расходы за период, но не текущий остаток.
        $today = today()->toDateString();

        $this->getJson("/api/cash-operations?from={$today}&to={$today}")
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('summary.income', 10000)
            ->assertJsonPath('summary.expense', 0)
            ->assertJsonPath('summary.balance_cash', 6000);
    }

    /**
     * В кассе 1000. Продали на 300, потом в долг на 500, из них 300 оплатили сразу.
     */
    public function test_debt_sale_adds_only_paid_part_to_cash(): void
    {
        $this->addOperation('income', 1000, today()->toDateString());
        $cable = $this->createProduct(['name' => 'Кабель', 'sale_price' => 300]);
        $case = $this->createProduct(['sale_price' => 500]);
        $customer = $this->createCustomer();

        $this->sell($cable, 1)->assertCreated();
        $this->assertSame(1300, $this->balance());

        $this->sell($case, 1, [
            'customer_id' => $customer->id,
            'payment_method' => 'debt',
            'cash_amount' => 300,
        ])->assertCreated();
        $this->assertSame(1600, $this->balance());
        $this->assertSame(200, $customer->remainingDebt());

        $this->postJson("/api/customers/{$customer->id}/payments", [
            'operation_key' => (string) Str::uuid(),
            'amount' => 200,
            'payment_method' => 'transfer',
        ])->assertCreated();
        $this->assertSame(1800, $this->balance());
        $this->assertSame(0, $customer->remainingDebt());
    }

    public function test_date_cannot_be_in_future(): void
    {
        $this->postJson('/api/cash-operations', [
            ...$this->operation('income', 100),
            'date' => today()->addDay()->toDateString(),
        ])->assertJsonValidationErrors('date');
    }

    private function addOperation(string $type, int $amount, string $date): void
    {
        $this->postJson('/api/cash-operations', [
            ...$this->operation($type, $amount),
            'date' => $date,
        ])->assertSuccessful();
    }

    private function operation(string $type, int $amount): array
    {
        return [
            'operation_key' => (string) Str::uuid(),
            'type' => $type,
            'payment_method' => 'cash',
            'amount' => $amount,
            'reason' => 'Проверка',
        ];
    }
}
