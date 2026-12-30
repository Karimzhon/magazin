<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;

class SessionTest extends ShopTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Auth::logout();
    }

    public function test_data_is_closed_without_login(): void
    {
        $urls = ['products', 'directories/brands', 'sales', 'receipts', 'cash-operations', 'customers', 'customers/1'];

        foreach ($urls as $url) {
            $this->getJson("/api/{$url}")->assertUnauthorized();
        }

        foreach (['products', 'sales', 'receipts', 'cash-operations', 'customers', 'customers/1/debts'] as $url) {
            $this->postJson("/api/{$url}")->assertUnauthorized();
        }

        $this->getJson('/api/session')->assertOk()->assertJsonPath('data', null);
    }

    public function test_login_and_logout(): void
    {
        $this->login('test-password')->assertOk()->assertJsonPath('data.login', 'admin');
        $this->getJson('/api/products')->assertOk();

        $this->deleteJson('/api/session')->assertOk();
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected_and_attempts_are_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->login('wrong')->assertJsonPath('errors.login.0', 'Неверный логин или пароль.');
        }

        // Теперь не помогает и верный пароль: нужно подождать.
        $this->login('test-password')->assertJsonValidationErrors('login');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->login('test-password')->assertOk();
    }

    public function test_admin_is_created_only_once(): void
    {
        User::query()->delete();
        config(['auth.admin' => ['login' => 'admin', 'password' => 'first-password']]);

        $this->artisan('admin:create')->assertSuccessful();
        config(['auth.admin.password' => 'second-password']);
        $this->artisan('admin:create')->assertSuccessful();

        $this->assertSame(1, User::count());
        $this->login('first-password')->assertOk();
    }

    public function test_admin_password_can_be_changed(): void
    {
        $this->artisan('admin:password')
            ->expectsQuestion('Новый пароль для «admin»', 'new-password')
            ->expectsQuestion('Повторите пароль', 'new-password')
            ->assertSuccessful();

        $this->login('new-password')->assertOk();
    }

    private function login(string $password): TestResponse
    {
        return $this->postJson('/api/session', [
            'login' => 'admin',
            'password' => $password,
        ]);
    }
}
