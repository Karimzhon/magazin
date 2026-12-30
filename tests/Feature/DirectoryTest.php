<?php

namespace Tests\Feature;

class DirectoryTest extends ShopTestCase
{
    public function test_brand_can_be_created_renamed_and_deleted(): void
    {
        $id = $this->postJson('/api/directories/brands', ['name' => 'Apple'])
            ->assertCreated()
            ->json('data.id');

        $this->putJson("/api/directories/brands/{$id}", ['name' => 'Samsung'])->assertOk();
        $this->getJson('/api/directories/brands')->assertJsonPath('data.0.name', 'Samsung');
        $this->getJson('/api/directories/categories')->assertJsonCount(0, 'data');

        $this->deleteJson("/api/directories/brands/{$id}")->assertNoContent();
        $this->getJson('/api/directories/brands')->assertJsonCount(0, 'data');
    }

    public function test_same_name_in_another_case_is_rejected(): void
    {
        $id = $this->postJson('/api/directories/categories', ['name' => 'Чехлы'])->json('data.id');

        $this->postJson('/api/directories/categories', ['name' => 'чехлы '])->assertJsonValidationErrors('name');
        $this->putJson("/api/directories/categories/{$id}", ['name' => 'ЧЕХЛЫ'])->assertOk();
    }

    public function test_used_brand_cannot_be_deleted(): void
    {
        $id = $this->postJson('/api/directories/brands', ['name' => 'Apple'])->json('data.id');
        $product = $this->createProduct(['brand_id' => $id]);

        $this->deleteJson("/api/directories/brands/{$id}")->assertJsonValidationErrors('name');

        $this->deleteJson("/api/products/{$product->id}")->assertNoContent();
        $this->deleteJson("/api/directories/brands/{$id}")->assertNoContent();
    }

    public function test_unknown_directory_is_not_found(): void
    {
        $this->getJson('/api/directories/users')->assertNotFound();
    }
}
