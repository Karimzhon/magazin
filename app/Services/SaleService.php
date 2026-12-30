<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Debt;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(
        private readonly OperationGuard $guard,
        private readonly StockService $stock,
        private readonly CashService $cash,
    ) {
    }

    /**
     * Чек, остатки, деньги и долг записываются одной транзакцией:
     * либо сохраняется всё, либо ничего.
     */
    public function create(array $data): Sale
    {
        return $this->guard->run($data, Sale::class, function () use ($data) {
            $products = $this->stock->lockProducts(array_column($data['items'], 'product_id'));

            $this->checkPrices($data['items'], $products);

            $amounts = $this->calculateAmounts($data);

            $sale = Sale::create([
                'customer_id' => $data['customer_id'] ?? null,
                'payment_method' => $data['payment_method'],
                ...$amounts,
            ]);

            foreach ($data['items'] as $item) {
                $this->addItem($sale, $products[$item['product_id']], $item['quantity']);
            }

            $this->cash->recordSale($sale);
            $this->createDebt($sale);

            return $sale;
        });
    }

    /**
     * Продавец должен видеть на экране ту же цену, что записана в базе.
     *
     * @param  Collection<int, Product>  $products
     */
    private function checkPrices(array $items, Collection $products): void
    {
        foreach ($items as $item) {
            $product = $products[$item['product_id']];

            if ($product->sale_price !== $item['price']) {
                throw ValidationException::withMessages([
                    'items' => "Цена товара «{$product->name}» изменилась. Проверьте чек и оформите ещё раз.",
                ]);
            }
        }
    }

    private function calculateAmounts(array $data): array
    {
        $subtotal = 0;

        foreach ($data['items'] as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }

        $discount = $data['discount'];

        if ($discount > $subtotal) {
            throw ValidationException::withMessages([
                'discount' => 'Скидка не может быть больше суммы чека.',
            ]);
        }

        $total = $subtotal - $discount;
        $cash = $data['cash_amount'];
        $transfer = $data['transfer_amount'];
        $debt = $total - $cash - $transfer;

        $this->checkPayment(PaymentMethod::from($data['payment_method']), $cash, $transfer, $debt);

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'cash_amount' => $cash,
            'transfer_amount' => $transfer,
            'debt_amount' => $debt,
        ];
    }

    private function checkPayment(PaymentMethod $method, int $cash, int $transfer, int $debt): void
    {
        $isCorrect = match ($method) {
            PaymentMethod::Cash => $debt === 0 && $transfer === 0,
            PaymentMethod::Transfer => $debt === 0 && $cash === 0,
            PaymentMethod::Mixed => $debt === 0 && $cash > 0 && $transfer > 0,
            PaymentMethod::Debt => $debt > 0,
            PaymentMethod::None => false,
        };

        if (! $isCorrect) {
            throw ValidationException::withMessages([
                'payment_method' => 'Сумма оплаты не совпадает с суммой чека.',
            ]);
        }
    }

    private function addItem(Sale $sale, Product $product, int $quantity): void
    {
        $sale->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => $quantity,
            'price' => $product->sale_price,
            'purchase_price' => $product->purchase_price,
            'total' => $product->sale_price * $quantity,
        ]);

        $this->stock->decreaseBySale($product, $quantity, $sale);
    }

    private function createDebt(Sale $sale): void
    {
        if ($sale->debt_amount === 0) {
            return;
        }

        Debt::create([
            'customer_id' => $sale->customer_id,
            'sale_id' => $sale->id,
            'amount' => $sale->debt_amount,
        ]);
    }
}
