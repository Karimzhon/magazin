<?php

namespace Tests\Feature;

use App\Models\StockMovement;

class ProductTest extends ShopTestCase
{
    private function formData(array $attributes = []): array
    {
        return [
            'name' => 'Чехол iPhone 15',
            'condition' => 'new',
            'barcode' => null,
            'purchase_price' => 900,
            'sale_price' => 2500,
            'stock' => 10,
            'min_stock' => 3,
            ...$attributes,
        ];
    }

    public function test_search_ignores_case_and_word_order(): void
    {
        $this->createProduct(['name' => 'Чехол силиконовый iPhone 15', 'barcode' => '4870001']);
        $this->createProduct(['name' => 'Кабель Lightning']);

        foreach (['ЧЕХОЛ', 'iphone чехол', '48700', '  чехол   15 '] as $text) {
            $this->getJson('/api/products?search='.urlencode($text))
                ->assertSuccessful()
                ->assertJsonCount(1, 'data');
        }

        $this->getJson('/api/products?search='.urlencode('%'))->assertJsonCount(0, 'data');
        $this->getJson('/api/products/barcode/4870001')->assertSuccessful();
        $this->getJson('/api/products/barcode/111')->assertNotFound();
    }

    public function test_shop_barcode_is_created_once_and_never_repeats(): void
    {
        $product = $this->createProduct(['name' => 'Чехол без кода', 'barcode' => null]);
        $url = "/api/products/{$product->id}/barcode";

        $barcode = $this->postJson($url)->assertOk()->json('data.barcode');

        $this->assertMatchesRegularExpression('/^2\d{12}$/', $barcode);
        $this->postJson($url)->assertOk()->assertJsonPath('data.barcode', $barcode);
        $this->getJson("/api/products/barcode/{$barcode}")->assertJsonPath('data.id', $product->id);

        // Этот же код уже вписали другому товару вручную.
        $product->fresh()->update(['barcode' => null]);
        $this->createProduct(['name' => 'Чужой код', 'barcode' => $barcode]);

        $this->assertNotSame($barcode, $this->postJson($url)->assertOk()->json('data.barcode'));
    }

    public function test_barcode_is_unique_and_free_after_delete(): void
    {
        $product = $this->createProduct(['barcode' => '4870001']);
        $newProduct = [...$this->formData(), 'barcode' => '4870001', 'operation_key' => fake()->uuid()];

        $this->postJson('/api/products', $newProduct)->assertJsonValidationErrors('barcode');
        $this->deleteJson("/api/products/{$product->id}")->assertNoContent();
        $this->postJson('/api/products', $newProduct)->assertSuccessful();
        $this->postJson('/api/products', $newProduct)->assertSuccessful();

        $this->getJson('/api/products')->assertJsonCount(1, 'data');
    }

    public function test_editing_product_never_changes_stock(): void
    {
        $product = $this->createProduct();
        $this->sell($product, 4)->assertSuccessful();

        // Число из старой формы сервер не принимает.
        $this->putJson("/api/products/{$product->id}", $this->formData(['name' => 'Новое имя', 'stock' => 50]))
            ->assertSuccessful()
            ->assertJsonPath('data.name', 'Новое имя')
            ->assertJsonPath('data.stock', 6);

        $this->assertSame(['initial', 'sale'], StockMovement::orderBy('id')->pluck('type')->map->value->all());
    }

    public function test_low_stock_filter(): void
    {
        $this->createProduct(['stock' => 3]);
        $this->createProduct(['name' => 'Кабель', 'stock' => 4]);

        $this->getJson('/api/products?low_stock=1')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('low_stock_count', 1);
    }
}
