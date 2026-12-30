<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PhotoRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductPhotoService;
use Symfony\Component\HttpFoundation\Response;

class ProductPhotoController extends Controller
{
    public function __construct(
        private readonly ProductPhotoService $photos,
    ) {
    }

    public function show(string $photo): Response
    {
        abort_unless($this->photos->disk()->exists($photo), Response::HTTP_NOT_FOUND);

        return $this->photos->disk()->response($photo, headers: [
            'Cache-Control' => 'private, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(PhotoRequest $request, Product $product): ProductResource
    {
        $this->photos->save($product, $request->file('photo'));

        return new ProductResource($product);
    }

    public function destroy(Product $product): ProductResource
    {
        $this->photos->delete($product);

        return new ProductResource($product);
    }
}
