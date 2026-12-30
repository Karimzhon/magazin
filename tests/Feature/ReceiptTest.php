<?php

namespace Tests\Feature;

use App\Models\CashOperation;
use App\Models\Product;
use App\Models\Receipt;
use Illuminate\Support\Str;

class ReceiptTest extends ShopTestCase
{
    public function test_receipt_increases_stock_and_records_expense_once(): void
    {
        $product = $this->createProduct();
        $data = [
            'operation_key' => (string) Str::uuid(),
            'payment_method' => 'cash',
            'comment' => null,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5, 'price' => 1000],
            ],
        ];

        $this->postJson('/api/receipts', $data)->assertSuccessful()->assertJsonPath('data.total', 5000);
        $this->postJson('/api/receipts', $data)->assertSuccessful();

        $product->refresh();

        $this->assertSame(15, $product->stock);
        $this->assertSame(1000, $product->purchase_price);
        $this->assertSame(1, Receipt::count());
        $this->assertSame(-5000, $this->balance());
    }

    public function test_receipt_can_skip_cash_record(): void
    {
        $product = $this->createProduct();

        $this->postJson('/api/receipts', [
            'operation_key' => (string) Str::uuid(),
            'payment_method' => 'none',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5, 'price' => 1000],
            ],
        ])->assertSuccessful();

        $this->assertSame(0, CashOperation::count());
    }

    public function test_item_can_be_removed_and_restored(): void
    {
        $case = $this->createProduct();
        $cable = $this->createProduct(['name' => 'Кабель']);
        $receipt = $this->createReceipt([[$case, 5, 1000], [$cable, 2, 700]]);
        $itemUrl = "/api/receipts/{$receipt['id']}/items/{$receipt['items'][0]['id']}";

        $this->assertSame(-6400, $this->balance());

        // Второе нажатие ничего не меняет.
        foreach ([1, 2] as $attempt) {
            $this->deleteJson($itemUrl)
                ->assertOk()
                ->assertJsonPath('data.total', 1400)
                ->assertJsonPath('data.items.0.is_removed', true)
                ->assertJsonPath('data.items.1.is_removed', false);
        }

        $this->assertSame(10, $case->fresh()->stock);
        $this->assertSame(12, $cable->fresh()->stock);
        $this->assertSame(-1400, $this->balance());

        foreach ([1, 2] as $attempt) {
            $this->postJson("{$itemUrl}/restore")->assertOk()->assertJsonPath('data.total', 6400);
        }

        $this->assertSame(15, $case->fresh()->stock);
        $this->assertSame(-6400, $this->balance());
        $this->assertSame(1, CashOperation::count());
    }

    public function test_receipt_without_items_has_no_expense(): void
    {
        $product = $this->createProduct();
        $receipt = $this->createReceipt([[$product, 5, 1000]]);
        $itemUrl = "/api/receipts/{$receipt['id']}/items/{$receipt['items'][0]['id']}";

        $this->deleteJson($itemUrl)->assertJsonPath('data.total', 0);
        $this->assertSame(0, CashOperation::count());

        $this->postJson("{$itemUrl}/restore")->assertOk();
        $this->assertSame(-5000, $this->balance());
    }

    public function test_sold_item_cannot_be_removed(): void
    {
        $product = $this->createProduct(['stock' => 0]);
        $receipt = $this->createReceipt([[$product, 5, 1000]]);
        $this->sell($product->fresh(), 2)->assertCreated();

        $this->deleteJson("/api/receipts/{$receipt['id']}/items/{$receipt['items'][0]['id']}")
            ->assertJsonValidationErrors('items');

        $this->assertSame(3, $product->fresh()->stock);
        $this->getJson("/api/receipts/{$receipt['id']}")->assertJsonPath('data.total', 5000);
    }

    public function test_item_of_another_receipt_is_not_found(): void
    {
        $product = $this->createProduct();
        $first = $this->createReceipt([[$product, 1, 1000]]);
        $second = $this->createReceipt([[$product, 1, 1000]]);

        $this->deleteJson("/api/receipts/{$first['id']}/items/{$second['items'][0]['id']}")->assertNotFound();
    }

    /**
     * @param  array<array{Product, int, int}>  $lines  Товар, количество и цена
     */
    private function createReceipt(array $lines): array
    {
        return $this->postJson('/api/receipts', [
            'operation_key' => (string) Str::uuid(),
            'payment_method' => 'cash',
            'items' => array_map(fn (array $line) => [
                'product_id' => $line[0]->id,
                'quantity' => $line[1],
                'price' => $line[2],
            ], $lines),
        ])->assertCreated()->json('data');
    }
}
