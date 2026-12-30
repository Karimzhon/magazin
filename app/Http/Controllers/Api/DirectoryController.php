<?php

namespace App\Http\Controllers\Api;

use App\Enums\Directory;
use App\Http\Controllers\Controller;
use App\Http\Requests\DirectoryRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * Бренды и категории устроены одинаково, поэтому контроллер один.
 */
class DirectoryController extends Controller
{
    public function index(Directory $directory): JsonResponse
    {
        $items = $directory->query()
            ->withCount('products')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $items->map($this->toArray(...)),
        ]);
    }

    public function store(DirectoryRequest $request, Directory $directory): JsonResponse
    {
        $item = $directory->query()->create($request->validated());

        return response()->json([
            'data' => $this->toArray($item),
        ], Response::HTTP_CREATED);
    }

    public function update(DirectoryRequest $request, Directory $directory, int $id): JsonResponse
    {
        $item = $directory->query()->withCount('products')->findOrFail($id);
        $item->update($request->validated());

        return response()->json([
            'data' => $this->toArray($item),
        ]);
    }

    public function destroy(Directory $directory, int $id): Response
    {
        $item = $directory->query()->withCount('products')->findOrFail($id);

        if ($item->products_count > 0) {
            throw ValidationException::withMessages([
                'name' => "«{$item->name}» указано у товаров: {$item->products_count}. Сначала поменяйте его в товарах.",
            ]);
        }

        // Удалённые товары остаются в истории, но справочник им уже не нужен.
        $item->products()->onlyTrashed()->update([
            $item->products()->getForeignKeyName() => null,
        ]);

        $item->delete();

        return response()->noContent();
    }

    private function toArray(Model $item): array
    {
        return [
            'id' => $item->id,
            'name' => $item->name,
            'products_count' => $item->products_count ?? 0,
        ];
    }
}
