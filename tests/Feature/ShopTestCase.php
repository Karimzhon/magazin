<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

abstract class ShopTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->createUser());
    }

    protected function createUser(string $login = 'admin', UserRole $role = UserRole::SuperAdmin): User
    {
        return User::create([
            'login' => $login,
            'password' => 'test-password',
            'role' => $role,
        ]);
    }

    /**
     * Меняет пользователя посреди теста, как после выхода и нового входа.
     */
    protected function switchUser(User $user): static
    {
        $this->flushSession();

        return $this->actingAs($user);
    }

    protected function createProduct(array $attributes = []): Product
    {
        $response = $this->postJson('/api/products', [
            'operation_key' => (string) Str::uuid(),
            'name' => 'Чехол iPhone 15',
            'condition' => 'new',
            'barcode' => null,
            'purchase_price' => 900,
            'sale_price' => 2500,
            'stock' => 10,
            'min_stock' => 3,
            ...$attributes,
        ]);

        $response->assertSuccessful();

        return Product::findOrFail($response->json('data.id'));
    }

    protected function createCustomer(): Customer
    {
        return Customer::create([
            'name' => 'Айгуль',
            'phone' => '77011234567',
        ]);
    }

    protected function saleData(Product $product, int $quantity, array $attributes = []): array
    {
        return [
            'operation_key' => (string) Str::uuid(),
            'customer_id' => null,
            'payment_method' => 'cash',
            'discount' => 0,
            'cash_amount' => $product->sale_price * $quantity,
            'transfer_amount' => 0,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price' => $product->sale_price,
                ],
            ],
            ...$attributes,
        ];
    }

    protected function sell(Product $product, int $quantity, array $attributes = []): TestResponse
    {
        return $this->postJson('/api/sales', $this->saleData($product, $quantity, $attributes));
    }

    protected function balance(): int
    {
        $summary = $this->getJson('/api/cash-operations')->json('summary');

        return $summary['balance_cash'] + $summary['balance_transfer'];
    }
}
