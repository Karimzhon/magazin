<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Фотографии товаров. Файлы лежат рядом с базой, в базе хранится имя файла.
 */
class ProductPhotoService
{
    public function disk(): Filesystem
    {
        return Storage::disk('photos');
    }

    public function save(Product $product, UploadedFile $file): void
    {
        $oldPhoto = $product->photo;

        // Имя случайное, поэтому новое фото не перепутается со старым из памяти браузера.
        $product->photo = $file->store('', 'photos');
        $product->save();

        $this->deleteFile($oldPhoto);
    }

    public function delete(Product $product): void
    {
        $oldPhoto = $product->photo;

        $product->photo = null;
        $product->save();

        $this->deleteFile($oldPhoto);
    }

    private function deleteFile(?string $photo): void
    {
        if ($photo) {
            $this->disk()->delete($photo);
        }
    }
}
