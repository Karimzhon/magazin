<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Models\Product;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\WriteOff;
use App\Models\WriteOffItem;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Единственное место, где меняется остаток товара.
 * Каждое изменение сразу попадает в историю движения.
 */
class StockService
{
    /**
     * Блокирует товары до конца транзакции, чтобы две продажи
     * не списали один и тот же остаток.
     *
     * @return Collection<int, Product>
     */
    public function lockProducts(array $productIds): Collection
    {
        $products = Product::query()
            ->whereIn('id', $productIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($products->count() !== count(array_unique($productIds))) {
            throw ValidationException::withMessages([
                'items' => 'Один из товаров удалён. Уберите его и попробуйте снова.',
            ]);
        }

        return $products;
    }

    public function decreaseBySale(Product $product, int $quantity, Sale $sale): void
    {
        $this->change($product, -$quantity, MovementType::Sale, [
            'sale_id' => $sale->id,
        ]);
    }

    public function increaseByReceipt(Product $product, int $quantity, Receipt $receipt): void
    {
        $this->change($product, $quantity, MovementType::Receipt, [
            'receipt_id' => $receipt->id,
        ]);
    }

    public function removeReceiptItem(Product $product, ReceiptItem $item): void
    {
        $this->change($product, -$item->quantity, MovementType::ReceiptItemRemoved, [
            'receipt_id' => $item->receipt_id,
        ]);
    }

    public function restoreReceiptItem(Product $product, ReceiptItem $item): void
    {
        $this->change($product, $item->quantity, MovementType::ReceiptItemRestored, [
            'receipt_id' => $item->receipt_id,
        ]);
    }

    public function decreaseByWriteOff(Product $product, int $quantity, WriteOff $writeOff): void
    {
        $this->change($product, -$quantity, MovementType::WriteOff, [
            'write_off_id' => $writeOff->id,
        ]);
    }

    public function removeWriteOffItem(Product $product, WriteOffItem $item): void
    {
        $this->change($product, $item->quantity, MovementType::WriteOffItemRemoved, [
            'write_off_id' => $item->write_off_id,
        ]);
    }

    public function restoreWriteOffItem(Product $product, WriteOffItem $item): void
    {
        $this->change($product, -$item->quantity, MovementType::WriteOffItemRestored, [
            'write_off_id' => $item->write_off_id,
        ]);
    }

    /**
     * Начальный остаток нового товара. Дальше его меняют только
     * продажи, поступления и списания.
     */
    public function setInitial(Product $product, int $stock): void
    {
        if ($stock > 0) {
            $this->change($product, $stock, MovementType::Initial);
        }
    }

    private function change(Product $product, int $quantity, MovementType $type, array $source = []): void
    {
        $newStock = $product->stock + $quantity;

        if ($newStock < 0) {
            throw ValidationException::withMessages([
                'items' => "Не хватает товара «{$product->name}». На складе: {$product->stock} шт.",
            ]);
        }

        $product->stock = $newStock;
        $product->save();

        StockMovement::create([
            'product_id' => $product->id,
            'type' => $type,
            'quantity' => $quantity,
            'stock_after' => $newStock,
            ...$source,
        ]);
    }
}
