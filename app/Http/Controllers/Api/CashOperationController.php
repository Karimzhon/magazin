<?php

namespace App\Http\Controllers\Api;

use App\Enums\CashOperationType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\CashOperationRequest;
use App\Http\Requests\ListRequest;
use App\Http\Resources\CashOperationResource;
use App\Models\CashOperation;
use App\Services\CashService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CashOperationController extends Controller
{
    public function index(ListRequest $request): AnonymousResourceCollection
    {
        $query = CashOperation::query();
        $request->applyPeriod($query, 'operated_at');

        $operations = (clone $query)
            ->latest('operated_at')
            ->latest('id')
            ->paginate(50);

        return CashOperationResource::collection($operations)->additional([
            'summary' => [
                'income' => $this->sum($query, CashOperationType::Income),
                'expense' => $this->sum($query, CashOperationType::Expense),
                'balance_cash' => $this->balance(PaymentMethod::Cash),
                'balance_transfer' => $this->balance(PaymentMethod::Transfer),
            ],
        ]);
    }

    /**
     * Сколько денег сейчас. Показывается в верхней панели.
     */
    public function showBalance(): JsonResponse
    {
        return response()->json([
            'data' => [
                'cash' => $this->balance(PaymentMethod::Cash),
                'transfer' => $this->balance(PaymentMethod::Transfer),
            ],
        ]);
    }

    public function store(CashOperationRequest $request, CashService $cash): CashOperationResource
    {
        $operation = $cash->createManual($request->validated());

        return new CashOperationResource($operation);
    }

    /**
     * Текущий остаток денег считается за всё время, без учёта фильтра.
     */
    private function balance(PaymentMethod $method): int
    {
        $query = CashOperation::where('payment_method', $method);

        return $this->sum($query, CashOperationType::Income) - $this->sum($query, CashOperationType::Expense);
    }

    private function sum(Builder $query, CashOperationType $type): int
    {
        return (int) (clone $query)
            ->where('type', $type)
            ->sum('amount');
    }
}
