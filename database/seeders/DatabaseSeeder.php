<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Services\CashService;
use App\Services\DebtService;
use App\Services\ProductService;
use App\Services\ReceiptService;
use App\Services\SaleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Примеры для знакомства с системой. В рабочей базе не нужны.
 */
class DatabaseSeeder extends Seeder
{
    private const PRODUCTS = [
        ['Чехол силиконовый iPhone 15', 'Чехлы', '4870001000011', 900, 2500],
        ['Чехол силиконовый Samsung A55', 'Чехлы', '4870001000028', 800, 2200],
        ['Чехол-книжка Redmi Note 13', 'Чехлы', '4870001000035', 1200, 3500],
        ['Защитное стекло iPhone 15', 'Стёкла', '4870001000042', 300, 1500],
        ['Защитное стекло Samsung A55', 'Стёкла', '4870001000059', 300, 1500],
        ['Кабель USB-C — USB-C, 1 м', 'Кабели', '4870001000066', 700, 2000],
        ['Кабель Lightning, 1 м', 'Кабели', '4870001000073', 900, 2500],
        ['Зарядка 20 Вт USB-C', 'Зарядки', '4870001000080', 2500, 5900],
        ['Автозарядка 2 USB', 'Зарядки', null, 1100, 2900],
        ['Наушники TWS белые', 'Наушники', '4870001000097', 4200, 9900],
        ['Наушники проводные 3,5 мм', 'Наушники', '4870001000103', 600, 1800],
        ['Держатель в машину', 'Держатели', '4870001000110', 1300, 3500],
        ['Повербанк 10 000 мАч', 'Повербанки', '4870001000127', 4800, 9900],
        ['Карта памяти 64 ГБ', 'Память', '4870001000134', 1900, 4500],
    ];

    public function __construct(
        private readonly ProductService $products,
        private readonly ReceiptService $receipts,
        private readonly SaleService $sales,
        private readonly DebtService $debts,
        private readonly CashService $cash,
    ) {
    }

    public function run(): void
    {
        $this->createProducts();

        $this->cash->createManual([
            ...$this->operationKey(),
            'type' => 'income',
            'payment_method' => 'cash',
            'amount' => 300000,
            'reason' => 'Внесли в кассу',
            'date' => now()->toDateString(),
        ]);

        $this->createReceipt();

        $customer = Customer::create([
            'name' => 'Айгуль',
            'phone' => '77011234567',
        ]);

        $this->createSale([[0, 1], [3, 1]], 'cash');
        $this->createSale([[7, 1], [5, 2]], 'transfer');
        $this->createSale([[9, 1]], 'debt', $customer);

        $this->debts->acceptPayment($customer, [
            ...$this->operationKey(),
            'amount' => 4000,
            'payment_method' => 'transfer',
        ]);
    }

    private function createProducts(): void
    {
        foreach (self::PRODUCTS as [$name, $category, $barcode, $purchasePrice, $salePrice]) {
            $this->products->create([
                ...$this->operationKey(),
                'name' => $name,
                'category_id' => Category::firstOrCreate(['name' => $category])->id,
                'condition' => 'new',
                'barcode' => $barcode,
                'purchase_price' => $purchasePrice,
                'sale_price' => $salePrice,
                'stock' => 0,
                'min_stock' => 3,
            ]);
        }
    }

    private function createReceipt(): void
    {
        $quantities = [12, 8, 3, 25, 20, 15, 10, 6, 0, 4, 9, 2, 5, 7];
        $items = [];

        foreach (Product::orderBy('id')->get() as $index => $product) {
            if ($quantities[$index] === 0) {
                continue;
            }

            $items[] = [
                'product_id' => $product->id,
                'quantity' => $quantities[$index],
                'price' => $product->purchase_price,
            ];
        }

        $this->receipts->create([
            ...$this->operationKey(),
            'payment_method' => 'cash',
            'comment' => 'Первая закупка',
            'items' => $items,
        ]);
    }

    /**
     * @param  array<array{int, int}>  $lines  Номер товара из списка и количество
     */
    private function createSale(array $lines, string $method, ?Customer $customer = null): void
    {
        $products = Product::orderBy('id')->get();
        $items = [];
        $total = 0;

        foreach ($lines as [$index, $quantity]) {
            $product = $products[$index];
            $total += $product->sale_price * $quantity;

            $items[] = [
                'product_id' => $product->id,
                'quantity' => $quantity,
                'price' => $product->sale_price,
            ];
        }

        $this->sales->create([
            ...$this->operationKey(),
            'customer_id' => $customer?->id,
            'payment_method' => $method,
            'discount' => 0,
            'cash_amount' => $method === 'cash' ? $total : 0,
            'transfer_amount' => $method === 'transfer' ? $total : 0,
            'items' => $items,
        ]);
    }

    private function operationKey(): array
    {
        return ['operation_key' => (string) Str::uuid()];
    }
}
