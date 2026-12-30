<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListRequest;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $products,
    ) {
    }

    public function index(ListRequest $request): AnonymousResourceCollection
    {
        $products = Product::query()
            ->with(['category', 'brand', 'relatedProducts'])
            ->search($request->search())
            ->when($request->boolean('low_stock'), fn ($query) => $query->lowStock())
            ->when($request->boolean('in_stock'), fn ($query) => $query->where('stock', '>', 0))
            ->when($request->integer('category_id'), fn ($query, $id) => $query->where('category_id', $id))
            ->when($request->integer('brand_id'), fn ($query, $id) => $query->where('brand_id', $id))
            ->orderBy('search_name')
            ->orderBy('id')
            ->paginate(50);

        return ProductResource::collection($products)->additional([
            'low_stock_count' => Product::lowStock()->count(),
        ]);
    }

    public function show(Product $product): ProductResource
    {
        return new ProductResource($product);
    }

    public function findByBarcode(string $barcode): ProductResource
    {
        $product = Product::query()
            ->with(['category', 'brand', 'relatedProducts'])
            ->where('barcode', $barcode)
            ->firstOrFail();

        return new ProductResource($product);
    }

    public function store(ProductRequest $request): ProductResource
    {
        $product = $this->products->create($request->validated());

        return new ProductResource($product);
    }

    public function update(ProductRequest $request, Product $product): ProductResource
    {
        $product = $this->products->update($product, $request->validated());

        return new ProductResource($product);
    }

    public function destroy(Product $product): Response
    {
        $this->products->delete($product);

        return response()->noContent();
    }

    public function createBarcode(Product $product): ProductResource
    {
        $product = $this->products->createBarcode($product);

        return new ProductResource($product);
    }

    public function movements(Product $product): AnonymousResourceCollection
    {
        $movements = $product->movements()
            ->latest('id')
            ->paginate(50);

        return StockMovementResource::collection($movements);
    }
}
