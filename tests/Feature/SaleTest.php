<?php

namespace Tests\Feature;

use App\Models\CashOperation;
use App\Models\Debt;
use App\Models\Sale;
use App\Models\StockMovement;

class SaleTest extends ShopTestCase
{
    public function test_sale_decreases_stock_and_records_money(): void
    {
        $product = $this->createProduct();

        $this->sell($product, 3)
            ->assertSuccessful()
            ->assertJsonPath('data.total', 7500);

        $this->assertSame(7, $product->fresh()->stock);
        $this->assertSame(7500, $this->balance());
        $this->assertDatabaseHas(StockMovement::class, [
            'product_id' => $product->id,
            'type' => 'sale',
            'quantity' => -3,
            'stock_after' => 7,
        ]);
    }

    public function test_repeated_request_does_not_sell_twice(): void
    {
        $product = $this->createProduct();
        $data = $this->saleData($product, 2);

        $first = $this->postJson('/api/sales', $data)->assertSuccessful();
        $second = $this->postJson('/api/sales', $data)->assertSuccessful();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Sale::count());
        $this->assertSame(8, $product->fresh()->stock);
        $this->assertSame(5000, $this->balance());
    }

    public function test_same_key_with_another_content_is_rejected(): void
    {
        $product = $this->createProduct();
        $data = $this->saleData($product, 2);

        $this->postJson('/api/sales', $data)->assertSuccessful();
        $this->sell($product, 1, ['operation_key' => $data['operation_key']])
            ->assertJsonValidationErrors('operation_key');

        $this->assertSame(1, Sale::count());
    }

    public function test_cannot_sell_more_than_in_stock(): void
    {
        $product = $this->createProduct(['stock' => 2]);

        $this->sell($product, 3)->assertJsonValidationErrors('items');

        $this->assertSame(2, $product->fresh()->stock);
        $this->assertSame(0, Sale::count());
        $this->assertSame(0, CashOperation::count());
    }

    public function test_failed_sale_changes_nothing_even_if_first_item_is_fine(): void
    {
        $available = $this->createProduct();
        $missing = $this->createProduct(['name' => 'Кабель', 'stock' => 0]);
        $data = $this->saleData($available, 1, ['cash_amount' => 5000]);
        $data['items'][] = [
            'product_id' => $missing->id,
            'quantity' => 1,
            'price' => 2500,
        ];

        $this->postJson('/api/sales', $data)->assertJsonValidationErrors('items');

        $this->assertSame(10, $available->fresh()->stock);
        $this->assertSame(0, Sale::count());

        // После ошибки тот же чек можно исправить и провести с тем же номером.
        array_pop($data['items']);
        $data['cash_amount'] = 2500;
        $this->postJson('/api/sales', $data)->assertSuccessful();
    }

    public function test_mixed_payment_with_discount(): void
    {
        $product = $this->createProduct();

        $this->sell($product, 2, [
            'payment_method' => 'mixed',
            'discount' => 500,
            'cash_amount' => 1500,
            'transfer_amount' => 3000,
        ])->assertSuccessful()->assertJsonPath('data.total', 4500);

        $this->getJson('/api/cash-operations')
            ->assertJsonPath('summary.balance_cash', 1500)
            ->assertJsonPath('summary.balance_transfer', 3000);
    }

    public function test_payment_must_match_total(): void
    {
        $product = $this->createProduct();

        $this->sell($product, 1, ['cash_amount' => 2000])->assertJsonValidationErrors('payment_method');
        $this->sell($product, 1, ['cash_amount' => 3000])->assertJsonValidationErrors('payment_method');
        $this->sell($product, 1, ['discount' => 2501])->assertJsonValidationErrors('discount');
    }

    public function test_changed_price_stops_sale(): void
    {
        $product = $this->createProduct();
        $data = $this->saleData($product, 1);

        $product->update(['sale_price' => 3000]);

        $this->postJson('/api/sales', $data)->assertJsonValidationErrors('items');
    }

    public function test_debt_sale_creates_customer_debt(): void
    {
        $product = $this->createProduct();
        $customer = $this->createCustomer();

        $this->sell($product, 2, [
            'customer_id' => $customer->id,
            'payment_method' => 'debt',
            'cash_amount' => 1000,
        ])->assertSuccessful()->assertJsonPath('data.debt_amount', 4000);

        $this->assertSame(1000, $this->balance());
        $this->assertSame(4000, $customer->remainingDebt());
        $this->assertSame(1, Debt::count());
    }

    public function test_debt_sale_requires_customer(): void
    {
        $product = $this->createProduct();

        $this->sell($product, 1, [
            'payment_method' => 'debt',
            'cash_amount' => 0,
        ])->assertJsonValidationErrors('customer_id');
    }

    public function test_history_is_filtered_by_date_and_text(): void
    {
        $product = $this->createProduct();

        $this->travelTo('2026-03-01 23:30:00', fn () => $this->sell($product, 1));
        $this->travelTo('2026-03-02 00:10:00', fn () => $this->sell($product, 2));

        $this->getJson('/api/sales?from=2026-03-01&to=2026-03-01')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('total', 2500)
            ->assertJsonPath('data.0.created_at', '2026-03-01T23:30:00');

        $this->getJson('/api/sales?search='.urlencode('ЧЕХОЛ'))->assertJsonCount(2, 'data');
        $this->getJson('/api/sales?search='.urlencode('кабель'))->assertJsonCount(0, 'data');
    }
}
