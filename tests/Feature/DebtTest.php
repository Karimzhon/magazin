<?php

namespace Tests\Feature;

use App\Models\DebtPayment;
use Illuminate\Support\Str;

class DebtTest extends ShopTestCase
{
    public function test_partial_payment_decreases_debt_and_records_money_once(): void
    {
        $customer = $this->createCustomer();
        $payment = [
            'operation_key' => (string) Str::uuid(),
            'amount' => 3000,
            'payment_method' => 'transfer',
        ];

        $this->postJson("/api/customers/{$customer->id}/debts", [
            'operation_key' => (string) Str::uuid(),
            'amount' => 10000,
            'comment' => 'Из тетради',
        ])->assertSuccessful();

        $this->postJson("/api/customers/{$customer->id}/payments", $payment)->assertSuccessful();
        $this->postJson("/api/customers/{$customer->id}/payments", $payment)->assertSuccessful();

        $this->assertSame(1, DebtPayment::count());
        $this->assertSame(3000, $this->balance());
        $this->getJson("/api/customers/{$customer->id}")
            ->assertJsonPath('data.debt_total', 10000)
            ->assertJsonPath('data.paid_total', 3000)
            ->assertJsonPath('data.remaining_debt', 7000);
    }

    public function test_payment_closes_oldest_debts_first(): void
    {
        $customer = $this->createCustomer();

        foreach ([1000, 5000] as $amount) {
            $this->postJson("/api/customers/{$customer->id}/debts", [
                'operation_key' => (string) Str::uuid(),
                'amount' => $amount,
            ])->assertSuccessful();
        }

        $this->postJson("/api/customers/{$customer->id}/payments", [
            'operation_key' => (string) Str::uuid(),
            'amount' => 3000,
            'payment_method' => 'cash',
        ])->assertSuccessful();

        // Новые долги идут первыми.
        $this->getJson("/api/customers/{$customer->id}")
            ->assertJsonPath('debts.0.remaining_amount', 3000)
            ->assertJsonPath('debts.1.remaining_amount', 0);
    }

    public function test_cannot_pay_more_than_debt(): void
    {
        $customer = $this->createCustomer();

        $this->postJson("/api/customers/{$customer->id}/payments", [
            'operation_key' => (string) Str::uuid(),
            'amount' => 1,
            'payment_method' => 'cash',
        ])->assertJsonValidationErrors('amount');

        $this->assertSame(0, $this->balance());
    }

    public function test_customer_is_found_by_any_phone_format(): void
    {
        $this->createCustomer();

        foreach (['8 701 123 45 67', '+7 (701) 123-45-67', '701123', '4567', 'айгуль'] as $text) {
            $this->getJson('/api/customers?search='.urlencode($text))->assertJsonCount(1, 'data');
        }

        $this->postJson('/api/customers', [
            'name' => 'Другая',
            'phone' => '8 (701) 123-45-67',
        ])->assertJsonValidationErrors('phone');
    }

    public function test_debtors_filter(): void
    {
        $this->createCustomer();

        $this->getJson('/api/customers')->assertJsonCount(1, 'data');
        $this->getJson('/api/customers?only_debtors=1')->assertJsonCount(0, 'data');
    }
}
