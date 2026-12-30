<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

class ProductDetailsTest extends ShopTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    public function test_product_has_brand_memory_and_condition(): void
    {
        $brandId = $this->postJson('/api/directories/brands', ['name' => 'Apple'])->json('data.id');

        $this->createProduct([
            'name' => 'iPhone 13',
            'brand_id' => $brandId,
            'memory' => '128 ГБ',
            'condition' => 'used',
        ]);
        $this->createProduct();

        $this->getJson("/api/products?brand_id={$brandId}")
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.brand', 'Apple')
            ->assertJsonPath('data.0.memory', '128 ГБ')
            ->assertJsonPath('data.0.condition', 'used');

        $this->getJson('/api/products?search='.urlencode('iphone 128'))->assertJsonCount(1, 'data');
    }

    public function test_products_are_related_in_both_directions(): void
    {
        $phone = $this->createProduct(['name' => 'iPhone 13']);
        $case = $this->createProduct(['related_ids' => [$phone->id]]);

        $this->assertRelated($phone, [$case->id]);
        $this->assertRelated($case, [$phone->id]);

        $form = [
            'name' => 'iPhone 13',
            'condition' => 'new',
            'purchase_price' => 900,
            'sale_price' => 2500,
            'min_stock' => 3,
        ];

        $this->putJson("/api/products/{$phone->id}", [...$form, 'related_ids' => [$phone->id]])
            ->assertJsonValidationErrors('related_ids.0');
        $this->putJson("/api/products/{$phone->id}", [...$form, 'related_ids' => []])->assertOk();

        $this->assertRelated($case, []);
    }

    public function test_photo_can_be_added_replaced_and_deleted(): void
    {
        Storage::fake('photos');
        $product = $this->createProduct();

        $url = $this->uploadPhoto($product)->assertOk()->json('data.photo_url');
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->uploadPhoto($product)->assertOk();
        $this->assertCount(1, Storage::disk('photos')->allFiles());
        $this->get($url)->assertNotFound();

        $this->deleteJson("/api/products/{$product->id}/photo")->assertJsonPath('data.photo_url', null);
        $this->assertCount(0, Storage::disk('photos')->allFiles());
    }

    public function test_photo_must_be_real_image(): void
    {
        Storage::fake('photos');
        $product = $this->createProduct();

        // Настоящий файл, а не fake(): тот верит расширению и не смотрит внутрь.
        $path = tempnam(sys_get_temp_dir(), 'photo');
        file_put_contents($path, '<?php echo 1;');
        $file = new UploadedFile($path, 'photo.jpg', 'image/jpeg', test: true);

        $this->post("/api/products/{$product->id}/photo", ['photo' => $file], ['Accept' => 'application/json'])
            ->assertJsonValidationErrors('photo');
        $this->assertCount(0, Storage::disk('photos')->allFiles());
    }

    public function test_only_available_products_are_shown_for_sale(): void
    {
        $this->createProduct();
        $this->createProduct(['name' => 'Кабель', 'stock' => 0]);
        $this->switchUser($this->createUser('seller', UserRole::Seller));

        $this->getJson('/api/products?in_stock=1')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Чехол iPhone 15');
    }

    private function uploadPhoto(Product $product): TestResponse
    {
        $file = UploadedFile::fake()->createWithContent('photo.png', base64_decode(self::PNG));

        return $this->post("/api/products/{$product->id}/photo", ['photo' => $file], ['Accept' => 'application/json']);
    }

    private function assertRelated(Product $product, array $relatedIds): void
    {
        $this->assertSame($relatedIds, $product->relatedProducts()->pluck('products.id')->all());
    }
}
