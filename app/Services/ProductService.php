<?php

namespace App\Services;

use App\Models\Product;
use App\Support\Ean13;
use Illuminate\Support\Facades\DB;

class ProductService
{
    // Если базу в этот момент занимает продажа, попытка повторится.
    private const ATTEMPTS = 5;

    private const BARCODE_STEP = 1_000_000_000;

    public function __construct(
        private readonly OperationGuard $guard,
        private readonly StockService $stock,
    ) {
    }

    public function create(array $data): Product
    {
        return $this->guard->run($data, Product::class, function () use ($data) {
            $product = Product::create($this->attributes($data));

            $this->stock->setInitial($product, $data['stock']);
            $this->syncRelated($product, $data['related_ids'] ?? []);

            return $product;
        });
    }

    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            $product->update($this->attributes($data));

            $this->syncRelated($product, $data['related_ids'] ?? []);

            return $product;
        }, self::ATTEMPTS);
    }

    public function delete(Product $product): void
    {
        DB::transaction(function () use ($product) {
            // Штрихкод освобождается, чтобы его можно было дать новому товару.
            $product->update(['barcode' => null]);
            $this->syncRelated($product, []);
            $product->delete();
        }, self::ATTEMPTS);
    }

    /**
     * Штрихкод для этикетки, если заводского нет.
     */
    public function createBarcode(Product $product): Product
    {
        return DB::transaction(function () use ($product) {
            $product = Product::lockForUpdate()->findOrFail($product->id);

            if ($product->barcode === null) {
                $product->update(['barcode' => $this->findFreeBarcode($product->id)]);
            }

            return $product;
        }, self::ATTEMPTS);
    }

    /**
     * Коды на двойку отведены самим магазинам, с заводскими они не совпадут.
     * Но такой код могли вписать вручную, тогда берётся следующий свободный.
     */
    private function findFreeBarcode(int $number): string
    {
        do {
            $barcode = Ean13::fromNumber($number);
            $number += self::BARCODE_STEP;
        } while (Product::where('barcode', $barcode)->exists());

        return $barcode;
    }

    /**
     * Связь всегда двусторонняя, поэтому меняются обе её записи.
     */
    private function syncRelated(Product $product, array $relatedIds): void
    {
        DB::table('related_products')
            ->where('product_id', $product->id)
            ->orWhere('related_id', $product->id)
            ->delete();

        foreach ($relatedIds as $relatedId) {
            DB::table('related_products')->insert([
                ['product_id' => $product->id, 'related_id' => $relatedId],
                ['product_id' => $relatedId, 'related_id' => $product->id],
            ]);
        }
    }

    private function attributes(array $data): array
    {
        return [
            'name' => $data['name'],
            'category_id' => $data['category_id'] ?? null,
            'brand_id' => $data['brand_id'] ?? null,
            'memory' => $data['memory'] ?? null,
            'condition' => $data['condition'],
            'barcode' => $data['barcode'] ?? null,
            'purchase_price' => $data['purchase_price'],
            'sale_price' => $data['sale_price'],
            'min_stock' => $data['min_stock'],
        ];
    }
}
