<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReceiptService
{
    // Если базу в этот момент занимает продажа, попытка повторится.
    private const ATTEMPTS = 5;

    public function __construct(
        private readonly OperationGuard $guard,
        private readonly StockService $stock,
        private readonly CashService $cash,
    ) {
    }

    public function create(array $data): Receipt
    {
        return $this->guard->run($data, Receipt::class, function () use ($data) {
            $products = $this->stock->lockProducts(array_column($data['items'], 'product_id'));

            $receipt = Receipt::create([
                'payment_method' => $data['payment_method'],
                'comment' => $data['comment'] ?? null,
                'total' => $this->calculateTotal($data['items']),
            ]);

            foreach ($data['items'] as $item) {
                $product = $products[$item['product_id']];

                $receipt->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'total' => $item['price'] * $item['quantity'],
                ]);

                // В карточке товара остаётся последняя закупочная цена.
                $product->purchase_price = $item['price'];

                $this->stock->increaseByReceipt($product, $item['quantity'], $receipt);
            }

            $this->cash->recordReceipt($receipt);

            return $receipt;
        });
    }

    /**
     * Убирает позицию из сохранённого поступления или возвращает её.
     * Вместе с ней меняются остаток, сумма поступления и расход в ДДС.
     */
    public function setItemRemoved(ReceiptItem $item, bool $isRemoved): Receipt
    {
        return DB::transaction(function () use ($item, $isRemoved) {
            $receipt = Receipt::lockForUpdate()->findOrFail($item->receipt_id);
            $product = Product::withTrashed()->lockForUpdate()->findOrFail($item->product_id);

            $item->refresh();

            // Кнопку нажали дважды: второй раз менять нечего.
            if (($item->removed_at !== null) === $isRemoved) {
                return $receipt;
            }

            if ($isRemoved) {
                $this->checkCanRemove($product, $item);
                $this->stock->removeReceiptItem($product, $item);
            } else {
                $this->stock->restoreReceiptItem($product, $item);
            }

            $item->removed_at = $isRemoved ? now() : null;
            $item->save();

            $receipt->total = (int) $receipt->items()->whereNull('removed_at')->sum('total');
            $receipt->save();

            $this->cash->recordReceipt($receipt);

            return $receipt;
        }, self::ATTEMPTS);
    }

    private function checkCanRemove(Product $product, ReceiptItem $item): void
    {
        if ($product->stock >= $item->quantity) {
            return;
        }

        throw ValidationException::withMessages([
            'items' => "Убрать нельзя: часть товара «{$product->name}» уже продана. На складе {$product->stock} шт., а в поступлении {$item->quantity} шт.",
        ]);
    }

    private function calculateTotal(array $items): int
    {
        $total = 0;

        foreach ($items as $item) {
            $total += $item['price'] * $item['quantity'];
        }

        return $total;
    }
}
