<?php

namespace Tests\Feature;

use App\Models\CashOperation;
use App\Models\Product;
use App\Models\WriteOff;
use Illuminate\Support\Str;

class WriteOffTest extends ShopTestCase
{
    public function test_write_off_decreases_stock_once_and_does_not_touch_money(): void
    {
        $product = $this->createProduct();
        $data = $this->formData([[$product, 3]]);

        foreach ([1, 2] as $attempt) {
            $this->postJson('/api/write-offs', $data)
                ->assertSuccessful()
                ->assertJsonPath('data.reason', 'defect')
                ->assertJsonPath('data.total', 2700);
        }

        $this->assertSame(7, $product->fresh()->stock);
        $this->assertSame(1, WriteOff::count());
        $this->assertSame(0, CashOperation::count());
        $this->getJson('/api/write-offs')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/products/{$product->id}/movements")
            ->assertJsonPath('data.0.type', 'write_off')
            ->assertJsonPath('data.0.quantity', -3)
            ->assertJsonPath('data.0.write_off_id', 1);
    }

    public function test_cannot_write_off_more_than_in_stock(): void
    {
        $case = $this->createProduct();
        $cable = $this->createProduct(['name' => 'Кабель', 'stock' => 1]);

        $this->postJson('/api/write-offs', $this->formData([[$case, 2], [$cable, 2]]))
            ->assertJsonValidationErrors('items');

        // Отменяется всё списание, а не только одна строка.
        $this->assertSame(10, $case->fresh()->stock);
        $this->assertSame(1, $cable->fresh()->stock);
        $this->assertSame(0, WriteOff::count());
    }

    public function test_item_can_be_removed_and_restored(): void
    {
        $case = $this->createProduct();
        $cable = $this->createProduct(['name' => 'Кабель', 'purchase_price' => 500]);
        $writeOff = $this->postJson('/api/write-offs', $this->formData([[$case, 3], [$cable, 2]]))->json('data');
        $itemUrl = "/api/write-offs/{$writeOff['id']}/items/{$writeOff['items'][0]['id']}";

        // Второе нажатие ничего не меняет.
        foreach ([1, 2] as $attempt) {
            $this->deleteJson($itemUrl)
                ->assertOk()
                ->assertJsonPath('data.total', 1000)
                ->assertJsonPath('data.items.0.is_removed', true);
        }

        $this->assertSame(10, $case->fresh()->stock);
        $this->assertSame(8, $cable->fresh()->stock);

        foreach ([1, 2] as $attempt) {
            $this->postJson("{$itemUrl}/restore")->assertOk()->assertJsonPath('data.total', 3700);
        }

        $this->assertSame(7, $case->fresh()->stock);
    }

    public function test_item_cannot_be_restored_when_product_is_sold(): void
    {
        $product = $this->createProduct();
        $writeOff = $this->postJson('/api/write-offs', $this->formData([[$product, 3]]))->json('data');
        $itemUrl = "/api/write-offs/{$writeOff['id']}/items/{$writeOff['items'][0]['id']}";

        $this->deleteJson($itemUrl)->assertOk();
        $this->sell($product->fresh(), 9)->assertCreated();

        $this->postJson("{$itemUrl}/restore")->assertJsonValidationErrors('items');
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_reason_is_required(): void
    {
        $data = $this->formData([[$this->createProduct(), 1]]);

        $this->postJson('/api/write-offs', [...$data, 'reason' => null])->assertJsonValidationErrors('reason');
        $this->postJson('/api/write-offs', [...$data, 'reason' => 'party'])->assertJsonValidationErrors('reason');
    }

    /**
     * @param  array<array{Product, int}>  $lines  Товар и количество
     */
    private function formData(array $lines): array
    {
        return [
            'operation_key' => (string) Str::uuid(),
            'reason' => 'defect',
            'comment' => null,
            'items' => array_map(fn (array $line) => [
                'product_id' => $line[0]->id,
                'quantity' => $line[1],
            ], $lines),
        ];
    }
}
