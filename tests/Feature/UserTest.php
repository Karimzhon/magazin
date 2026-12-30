<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;

class UserTest extends ShopTestCase
{
    private function formData(array $attributes = []): array
    {
        return [
            'login' => 'aliya',
            'password' => 'seller-password',
            'role' => 'seller',
            'is_active' => true,
            ...$attributes,
        ];
    }

    public function test_superadmin_creates_user_who_can_login(): void
    {
        $this->postJson('/api/users', $this->formData(['login' => 'Aliya']))
            ->assertCreated()
            ->assertJsonPath('data.login', 'aliya')
            ->assertJsonPath('data.role', 'seller')
            ->assertJsonMissingPath('data.password');

        $this->postJson('/api/session', ['login' => 'ALIYA', 'password' => 'seller-password'])
            ->assertOk()
            ->assertJsonPath('data.role', 'seller');
    }

    public function test_other_roles_cannot_manage_users(): void
    {
        foreach ([UserRole::Admin, UserRole::Seller] as $role) {
            $user = $this->createUser("user-{$role->value}", $role);
            $this->switchUser($user);

            $this->getJson('/api/users')->assertForbidden();
            $this->postJson('/api/users', $this->formData())->assertForbidden();
            $this->putJson("/api/users/{$user->id}", $this->formData(['role' => 'admin']))->assertForbidden();
        }

        $this->assertDatabaseMissing(User::class, ['login' => 'aliya']);
    }

    public function test_second_superadmin_cannot_be_created(): void
    {
        $this->postJson('/api/users', $this->formData(['role' => 'superadmin']))
            ->assertJsonValidationErrors('role');
        $this->postJson('/api/users', $this->formData(['role' => null]))
            ->assertJsonValidationErrors('role');
    }

    public function test_superadmin_cannot_lose_own_access(): void
    {
        $admin = User::where('login', 'admin')->first();

        $this->putJson("/api/users/{$admin->id}", $this->formData([
            'login' => 'admin',
            'password' => null,
            'is_active' => false,
        ]))->assertOk();

        $admin->refresh();

        $this->assertTrue($admin->isSuperAdmin());
        $this->assertTrue($admin->is_active);
    }

    public function test_seller_can_only_sell(): void
    {
        $product = $this->createProduct();
        $customer = $this->createCustomer();
        $this->switchUser($this->createUser('seller', UserRole::Seller));

        $this->getJson('/api/products')->assertOk()->assertJsonMissingPath('data.0.purchase_price');
        $this->getJson('/api/customers')->assertOk()->assertJsonMissingPath('remaining_total');
        $this->postJson('/api/customers', ['name' => 'Марат', 'phone' => '87775554433'])->assertCreated();
        $this->sell($product, 1)->assertCreated();

        $closedUrls = [
            'directories/brands',
            'sales',
            'receipts',
            'write-offs',
            'cash-operations',
            'cash-balance',
            "customers/{$customer->id}",
            "products/{$product->id}/movements",
        ];

        foreach ($closedUrls as $url) {
            $this->getJson("/api/{$url}")->assertForbidden();
        }

        $this->postJson('/api/products')->assertForbidden();
        $this->putJson("/api/products/{$product->id}")->assertForbidden();
        $this->deleteJson("/api/products/{$product->id}")->assertForbidden();
        $this->postJson("/api/products/{$product->id}/barcode")->assertForbidden();
        $this->postJson('/api/receipts')->assertForbidden();
        $this->postJson('/api/write-offs')->assertForbidden();
        $this->postJson('/api/cash-operations')->assertForbidden();
        $this->postJson("/api/customers/{$customer->id}/debts")->assertForbidden();
        $this->postJson("/api/customers/{$customer->id}/payments")->assertForbidden();
    }

    public function test_admin_has_all_sections_except_users(): void
    {
        $this->switchUser($this->createUser('manager', UserRole::Admin));

        foreach (['directories/brands', 'products', 'sales', 'receipts', 'cash-operations', 'customers'] as $url) {
            $this->getJson("/api/{$url}")->assertOk();
        }
    }

    public function test_blocked_user_loses_access_at_once(): void
    {
        $seller = $this->createUser('seller', UserRole::Seller);

        $this->putJson("/api/users/{$seller->id}", $this->formData([
            'login' => 'seller',
            'password' => null,
            'is_active' => false,
        ]))->assertOk();

        $this->switchUser($seller->fresh())->getJson('/api/products')->assertUnauthorized();
        $this->getJson('/api/session')->assertJsonPath('data', null);
        $this->postJson('/api/session', ['login' => 'seller', 'password' => 'test-password'])
            ->assertJsonValidationErrors('login');
    }

    public function test_password_is_changed_only_when_filled(): void
    {
        $seller = $this->createUser('seller', UserRole::Seller);
        $url = "/api/users/{$seller->id}";

        $this->putJson($url, $this->formData(['login' => 'seller', 'password' => null]))->assertOk();
        $this->assertTrue(password_verify('test-password', $seller->fresh()->password));

        $this->putJson($url, $this->formData(['login' => 'seller', 'password' => 'short']))
            ->assertJsonValidationErrors('password');
        $this->putJson($url, $this->formData(['login' => 'seller']))->assertOk();
        $this->assertTrue(password_verify('seller-password', $seller->fresh()->password));
    }
}
