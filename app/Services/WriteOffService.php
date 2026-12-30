<?php

namespace App\Services;

use App\Models\Product;
use App\Models\WriteOff;
use App\Models\WriteOffItem;
use Illuminate\Support\Facades\DB;

/**
 * Списание уменьшает только остаток. В ДДС его нет:
 * деньги за товар уже записаны расходом при поступлении.
 */
class WriteOffService
{
    // Если базу в этот момент занимает продажа, попытка повторится.
    private const ATTEMPTS = 5;

    public function __construct(
        private readonly OperationGuard $guard,
        private readonly StockService $stock,
    ) {
    }

    public function create(array $data): WriteOff
    {
        return $this->guard->run($data, WriteOff::class, function () use ($data) {
            $products = $this->stock->lockProducts(array_column($data['items'], 'product_id'));

            $writeOff = WriteOff::create([
                'reason' => $data['reason'],
                'comment' => $data['comment'] ?? null,
                'total' => 0,
            ]);

            foreach ($data['items'] as $item) {
                $product = $products[$item['product_id']];

                $writeOff->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $item['quantity'],
                    'price' => $product->purchase_price,
                    'total' => $product->purchase_price * $item['quantity'],
                ]);

                $this->stock->decreaseByWriteOff($product, $item['quantity'], $writeOff);
            }

            $this->updateTotal($writeOff);

            return $writeOff;
        });
    }

    /**
     * Убирает позицию из списания, и товар возвращается на склад.
     * Восстановленная позиция списывается снова.
     */
    public function setItemRemoved(WriteOffItem $item, bool $isRemoved): WriteOff
    {
        return DB::transaction(function () use ($item, $isRemoved) {
            $writeOff = WriteOff::lockForUpdate()->findOrFail($item->write_off_id);
            $product = Product::withTrashed()->lockForUpdate()->findOrFail($item->product_id);

            $item->refresh();

            // Кнопку нажали дважды: второй раз менять нечего.
            if (($item->removed_at !== null) === $isRemoved) {
                return $writeOff;
            }

            if ($isRemoved) {
                $this->stock->removeWriteOffItem($product, $item);
            } else {
                $this->stock->restoreWriteOffItem($product, $item);
            }

            $item->removed_at = $isRemoved ? now() : null;
            $item->save();

            $this->updateTotal($writeOff);

            return $writeOff;
        }, self::ATTEMPTS);
    }

    private function updateTotal(WriteOff $writeOff): void
    {
        $writeOff->total = (int) $writeOff->items()->whereNull('removed_at')->sum('total');
        $writeOff->save();
    }
}
