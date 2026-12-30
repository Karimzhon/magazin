<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListRequest;
use App\Http\Requests\SaleRequest;
use App\Http\Resources\SaleResource;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SaleController extends Controller
{
    public function index(ListRequest $request): AnonymousResourceCollection
    {
        $query = Sale::query()->search($request->search());
        $request->applyPeriod($query, 'created_at');

        $total = (int) $query->sum('total');

        $sales = $query
            ->with(['items', 'customer'])
            ->latest('id')
            ->paginate(50);

        return SaleResource::collection($sales)->additional([
            'total' => $total,
        ]);
    }

    public function store(SaleRequest $request, SaleService $sales): SaleResource
    {
        $sale = $sales->create($request->validated());

        return new SaleResource($sale);
    }

    public function show(Sale $sale): SaleResource
    {
        return new SaleResource($sale);
    }
}
